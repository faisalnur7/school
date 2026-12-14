<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\SchoolClass;
use Illuminate\Http\Request;

class StockController extends Controller
{
    private function authorizePermission(string $permission): void
    {
        abort_if(!auth()->user()?->hasPermission($permission), 403);
    }

    public function stockReport(Request $request)
    {
        $this->authorizePermission('view_inventory_reports');

        $search = trim((string) $request->input('q', ''));
        $status = in_array($request->input('status'), ['low', 'out'], true) ? $request->input('status') : 'all';

        $filtered = InventoryItem::query()
            ->where('stock_type', '!=', 'made_to_order')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->input('category_id')))
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->input('school_class_id')))
            ->when($request->filled('group_id'), fn ($q) => $q->where('group_id', $request->input('group_id')));

        // Same low-stock rule as the Low stock report and the Products page.
        $lowCondition = 'is_active = 1 AND current_stock < minimum_stock_alert';

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN {$lowCondition} THEN 1 ELSE 0 END) as low")
            ->selectRaw('SUM(CASE WHEN current_stock = 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('COALESCE(SUM(current_stock), 0) as units')
            ->selectRaw('COALESCE(SUM(current_stock * COALESCE(average_cost, purchase_price)), 0) as total_value')
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'low' => (int) $counts->low,
            'out' => (int) $counts->out_of_stock,
        ];
        $totalUnits = (int) $counts->units;
        $totalInventoryValue = (float) $counts->total_value;

        $items = $filtered
            ->with(['category', 'schoolClass', 'group'])
            ->when($status === 'low', fn ($q) => $q->whereRaw($lowCondition))
            ->when($status === 'out', fn ($q) => $q->where('current_stock', 0))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $categories = InventoryCategory::orderBy('name')->get();
        $classes = SchoolClass::get();
        $groups = Group::orderBy('name_en')->get();
        $hasFilters = $search !== '' || $request->filled('category_id') || $request->filled('school_class_id') || $request->filled('group_id');

        return view('pages.inventory.reports.stock', compact(
            'items',
            'totalInventoryValue',
            'totalUnits',
            'tabCounts',
            'status',
            'search',
            'hasFilters',
            'categories',
            'classes',
            'groups'
        ));
    }

    public function lowStock(Request $request)
    {
        $this->authorizePermission('view_inventory_reports');

        $search = trim((string) $request->input('q', ''));

        $query = InventoryItem::with(['category', 'schoolClass', 'group'])
            ->where('is_active', true)
            ->where('stock_type', '!=', 'made_to_order')
            ->whereColumn('current_stock', '<', 'minimum_stock_alert')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->input('category_id')));

        $counts = (clone $query)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN current_stock = 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('COALESCE(SUM(minimum_stock_alert - current_stock), 0) as units_short')
            ->first();

        $summary = [
            'total' => (int) $counts->total,
            'out' => (int) $counts->out_of_stock,
            'short' => (int) $counts->units_short,
        ];

        $items = $query
            ->orderBy('current_stock')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $categories = InventoryCategory::orderBy('name')->get();
        $hasFilters = $search !== '' || $request->filled('category_id');
        $canPurchase = (bool) auth()->user()?->hasPermission('manage_inventory_purchases');

        return view('pages.inventory.reports.low-stock', compact('items', 'summary', 'categories', 'search', 'hasFilters', 'canPurchase'));
    }
}
