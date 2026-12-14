<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetIssue;
use App\Models\AssetCategory;
use App\Models\Department;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AssetIssueController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $status = in_array($request->input('status'), ['issued', 'returned', 'lost'], true) ? $request->input('status') : 'all';

        $filtered = AssetIssue::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('issued_to', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($a) => $a->where('name', 'like', "%{$search}%"));
            }))
            ->when($request->filled('asset_id'), fn ($q) => $q->where('asset_id', (int) $request->input('asset_id')))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', (int) $request->input('department_id')));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'issued' THEN 1 ELSE 0 END) as issued")
            ->selectRaw("SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned")
            ->selectRaw("SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'issued' THEN quantity ELSE 0 END), 0) as units_out")
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'issued' => (int) $counts->issued,
            'returned' => (int) $counts->returned,
            'lost' => (int) $counts->lost,
        ];
        $unitsOut = (int) $counts->units_out;

        $issues = $filtered
            ->with(['asset.category', 'recorder', 'department'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $assets = Asset::orderBy('name')->get(['id', 'name']);
        $departments = Department::orderBy('name')->get();
        $hasFilters = $search !== '' || $request->filled('asset_id') || $request->filled('department_id');

        return view('pages.asset-issues.index', compact(
            'issues', 'assets', 'departments', 'tabCounts', 'unitsOut', 'status', 'search', 'hasFilters'
        ));
    }

    public function create()
    {
        $departments = Department::orderBy('name')->get();
        // Only assets with units free can be issued.
        $assets = Asset::with(['issues', 'category'])->where('status', 'active')->orderBy('name')->get()
            ->filter(fn ($asset) => $asset->available_stock > 0)
            ->values();

        return view('pages.asset-issues.create', compact('assets','departments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'asset_id'       => ['required', \Illuminate\Validation\Rule::exists('assets', 'id')->where('status', 'active')],
            'issued_to'      => 'required|string|max:255',
            'issued_to_type' => 'nullable|string|max:100',
            'department_id'  => 'required|exists:departments,id',
            'quantity'       => 'required|integer|min:1',
            'issue_date'     => 'required|date_format:d/m/Y',
            'notes'          => 'nullable|string',
        ]);

        $asset = Asset::findOrFail($request->asset_id);

        if ($request->quantity > $asset->available_stock) {
            return back()->withErrors(['quantity' => 'Not enough stock. Available: ' . $asset->available_stock])->withInput();
        }

        AssetIssue::create([
            'asset_id'       => $request->asset_id,
            'issued_to'      => $request->issued_to,
            'department_id'  => $request->department_id,
            'issued_to_type' => $request->issued_to_type,
            'quantity'       => $request->quantity,
            'issue_date'     => Carbon::createFromFormat('d/m/Y', $request->issue_date)->format('Y-m-d'),
            'status'         => 'issued',
            'notes'          => $request->notes,
            'recorded_by'    => auth()->id(),
        ]);

        return redirect()->route('asset-issues.index')->with('success', 'Asset issued successfully.');
    }

    public function returnAsset(Request $request, AssetIssue $assetIssue)
    {
        $request->validate([
            'return_date' => 'required|date_format:d/m/Y',
        ]);

        $assetIssue->update([
            'return_date' => Carbon::createFromFormat('d/m/Y', $request->return_date)->format('Y-m-d'),
            'status'      => 'returned',
        ]);

        return back()->with('success', 'Asset return recorded.');
    }

    public function destroy(AssetIssue $assetIssue)
    {
        $assetIssue->delete();
        return back()->with('success', 'Record deleted.');
    }

    public function stock(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $status = in_array($request->input('status'), ['available', 'none'], true) ? $request->input('status') : 'all';

        $issuedSub = "(SELECT COALESCE(SUM(ai.quantity), 0) FROM asset_issues ai WHERE ai.asset_id = assets.id AND ai.status = 'issued')";

        $filtered = Asset::query()
            ->where('status', 'active')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($request->filled('asset_category_id'), fn ($q) => $q->where('asset_category_id', (int) $request->input('asset_category_id')));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN quantity - {$issuedSub} > 0 THEN 1 ELSE 0 END) as available")
            ->selectRaw('COALESCE(SUM(quantity), 0) as owned')
            ->selectRaw("COALESCE(SUM({$issuedSub}), 0) as issued")
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'available' => (int) $counts->available,
            'none' => (int) $counts->total - (int) $counts->available,
        ];
        $units = [
            'owned' => (int) $counts->owned,
            'issued' => (int) $counts->issued,
            'available' => (int) $counts->owned - (int) $counts->issued,
        ];

        $assets = $filtered
            ->with('category')
            ->withSum(['issues as issued_units' => fn ($q) => $q->where('status', 'issued')], 'quantity')
            ->withSum('purchaseItems as bought_total', 'total_price')
            ->when($status === 'available', fn ($q) => $q->whereRaw("quantity - {$issuedSub} > 0"))
            ->when($status === 'none', fn ($q) => $q->whereRaw("quantity - {$issuedSub} <= 0"))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $assetCategories = AssetCategory::orderBy('name')->get();
        $hasFilters = $search !== '' || $request->filled('asset_category_id');

        return view('pages.asset-issues.stock', compact('assets', 'assetCategories', 'tabCounts', 'units', 'status', 'search', 'hasFilters'));
    }
}
