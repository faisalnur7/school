<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $status = in_array($request->input('status'), ['active', 'inactive', 'disposed'], true) ? $request->input('status') : 'all';
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;

        $filtered = Asset::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%");
            }))
            ->when($categoryId, fn ($q) => $q->where('asset_category_id', $categoryId));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active")
            ->selectRaw("SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive")
            ->selectRaw("SUM(CASE WHEN status = 'disposed' THEN 1 ELSE 0 END) as disposed")
            ->selectRaw('COALESCE(SUM(quantity), 0) as units')
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'active' => (int) $counts->active,
            'inactive' => (int) $counts->inactive,
            'disposed' => (int) $counts->disposed,
        ];
        $totalUnits = (int) $counts->units;
        $issuedUnits = (int) \App\Models\AssetIssue::where('status', 'issued')
            ->whereIn('asset_id', (clone $filtered)->select('id'))
            ->sum('quantity');

        $assets = $filtered
            ->with('category')
            ->withCount(['purchaseItems', 'issues'])
            ->withSum('purchaseItems as bought_total', 'total_price')
            ->withSum(['issues as issued_units' => fn ($q) => $q->where('status', 'issued')], 'quantity')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $categories = AssetCategory::orderBy('name')->get();
        $hasFilters = $search !== '' || $categoryId;

        return view('pages.assets.assets.index', compact(
            'assets', 'categories', 'tabCounts', 'totalUnits', 'issuedUnits', 'status', 'search', 'hasFilters'
        ));
    }

    public function create()
    {
        $categories = AssetCategory::where('is_active', true)->orderBy('name')->get();
        return view('pages.assets.assets.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'asset_category_id' => 'required|exists:asset_categories,id',
            'name'              => 'required|string|max:255',
            'description'       => 'nullable|string',
            'status'            => 'required|in:active,inactive,disposed',
        ]);

        Asset::create($request->only('asset_category_id', 'name', 'description', 'status'));

        return redirect()->route('assets.index')->with('success', 'Asset created successfully.');
    }

    public function edit(Asset $asset)
    {
        // Keep the asset's own category in the list even if it has since been made inactive.
        $categories = AssetCategory::where('is_active', true)
            ->orWhere('id', $asset->asset_category_id)
            ->orderBy('name')
            ->get();
        $asset->loadCount('issues')->loadSum(['issues as issued_units' => fn ($q) => $q->where('status', 'issued')], 'quantity');

        return view('pages.assets.assets.edit', compact('asset', 'categories'));
    }

    public function update(Request $request, Asset $asset)
    {
        $request->validate([
            'asset_category_id' => 'required|exists:asset_categories,id',
            'name'              => 'required|string|max:255',
            'description'       => 'nullable|string',
            'status'            => 'required|in:active,inactive,disposed',
        ]);

        $asset->update($request->only('asset_category_id', 'name', 'description', 'status'));

        return redirect()->route('assets.index')->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset)
    {
        // Deleting cascades to purchase lines and issue records, which would break purchase totals and history.
        if ($asset->purchaseItems()->exists() || $asset->issues()->exists()) {
            return redirect()->route('assets.index')->with('error', 'This asset has purchases or issue records, so it cannot be deleted. Mark it as disposed instead.');
        }

        $asset->delete();
        return redirect()->route('assets.index')->with('success', 'Asset deleted.');
    }
}
