<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventorySale;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function hub()
    {
        abort_if(!auth()->user()?->hasAnyPermission([
            'view_inventory',
            'manage_inventory_categories',
            'manage_inventory_products',
            'manage_inventory_suppliers',
            'manage_inventory_purchases',
            'view_inventory_reports',
        ]), 403);

        $cards = [
            ['icon' => 'fa-tags',          'title' => __('Categories'),        'subtitle' => __('Manage inventory categories'), 'route' => 'inventory.categories.index', 'permission' => 'view_card_inventory_categories', 'from' => '#4f46e5', 'to' => '#7c3aed'],
            ['icon' => 'fa-boxes',         'title' => __('Products'),          'subtitle' => __('Manage products & stock'),     'route' => 'inventory.products.index', 'permission' => 'view_card_inventory_products', 'from' => '#0891b2', 'to' => '#0e7490'],
            ['icon' => 'fa-truck',         'title' => __('Suppliers'),         'subtitle' => __('Manage suppliers'),            'route' => 'inventory.suppliers.index', 'permission' => 'view_card_inventory_suppliers', 'from' => '#059669', 'to' => '#047857'],
            ['icon' => 'fa-shopping-cart', 'title' => __('Purchases'),         'subtitle' => __('Record new purchases'),        'route' => 'inventory.purchases.index', 'permission' => 'view_card_inventory_purchases', 'from' => '#d97706', 'to' => '#b45309'],
            ['icon' => 'fa-clipboard-list', 'title' => __('Opening Stock'),     'subtitle' => __('Enter opening quantities and average cost'), 'route' => 'inventory.opening-stock.create', 'permission' => 'manage_inventory_products', 'from' => '#2563eb', 'to' => '#1d4ed8'],
            ['icon' => 'fa-receipt',       'title' => __('Sales Hub'),         'subtitle' => __('Track inventory sales by purchase source'), 'route' => 'inventory.sales.hub', 'permission' => 'view_inventory', 'from' => '#0f766e', 'to' => '#115e59'],
            ['icon' => 'fa-chart-bar',     'title' => __('Stock Report'),      'subtitle' => __('View stock summary'),          'route' => 'inventory.reports.stock', 'permission' => 'view_card_inventory_stock_report', 'from' => '#dc2626', 'to' => '#b91c1c'],
            ['icon' => 'fa-exclamation',   'title' => __('Low Stock Products'),'subtitle' => __('Items below minimum stock'),   'route' => 'inventory.reports.lowStock', 'permission' => 'view_card_inventory_low_stock', 'from' => '#7c3aed', 'to' => '#6d28d9'],
        ];
        $cards = array_values(array_filter($cards, function ($card) {
            if (($card['permission'] ?? null) === 'view_inventory') {
                return auth()->user()?->hasAnyPermission(['view_inventory', 'manage_inventory_purchases', 'view_inventory_reports']);
            }

            return auth()->user()?->hasPermission($card['permission']);
        }));

        return view('pages.inventory.hub', compact('cards'));
    }

    public function salesHub(Request $request)
    {
        abort_if(!auth()->user()?->hasAnyPermission([
            'view_inventory',
            'manage_inventory_purchases',
            'view_inventory_reports',
        ]), 403);

        $search = trim((string) $request->input('q', ''));
        $status = in_array($request->input('status'), ['due', 'paid'], true) ? $request->input('status') : 'all';
        $from = $this->parseFilterDate($request->input('from'));
        $to = $this->parseFilterDate($request->input('to'));

        $selectedPurchase = null;
        $purchaseItemIds = collect();
        if ($request->filled('purchase_id')) {
            $selectedPurchase = PurchaseOrder::with(['supplier', 'items.inventoryItem'])->find((int) $request->purchase_id);
            $purchaseItemIds = $selectedPurchase
                ? $selectedPurchase->items->pluck('inventory_item_id')->filter()->unique()->values()
                : collect([0]);
        }

        $filtered = InventorySale::query()
            ->when($search !== '', fn ($query) => $query->where(function ($sub) use ($search) {
                $sub->whereHas('payment', fn ($p) => $p->where('receipt_no', 'like', "%{$search}%"))
                    ->orWhereHas('student', fn ($s) => $s->where('full_name_en', 'like', "%{$search}%"))
                    ->orWhereHas('items.inventoryItem', fn ($i) => $i->where('name', 'like', "%{$search}%"));
            }))
            ->when($from, fn ($query) => $query->whereHas('payment', fn ($p) => $p->whereDate('payment_date', '>=', $from)))
            ->when($to, fn ($query) => $query->whereHas('payment', fn ($p) => $p->whereDate('payment_date', '<=', $to)))
            ->when($request->filled('inventory_item_id'), fn ($query) => $query->whereHas('items', fn ($i) => $i->where('inventory_item_id', (int) $request->inventory_item_id)))
            ->when($purchaseItemIds->isNotEmpty(), fn ($query) => $query->whereHas('items', fn ($i) => $i->whereIn('inventory_item_id', $purchaseItemIds)));

        // A sale's paid amount is the sum of its items' paid amounts (subtotal when not recorded), as in InventorySale::getPaidAmountAttribute().
        $paidSub = '(SELECT COALESCE(SUM(COALESCE(isi.paid_amount, isi.subtotal)), 0) FROM inventory_sale_items isi WHERE isi.inventory_sale_id = inventory_sales.id)';
        $dueCondition = "inventory_sales.total_amount > {$paidSub} + 0.005";

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN {$dueCondition} THEN 1 ELSE 0 END) as due_count")
            ->selectRaw('COALESCE(SUM(inventory_sales.total_amount), 0) as total_amount')
            ->selectRaw("COALESCE(SUM(CASE WHEN {$dueCondition} THEN inventory_sales.total_amount - {$paidSub} ELSE 0 END), 0) as due_amount")
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'due' => (int) $counts->due_count,
            'paid' => (int) $counts->total - (int) $counts->due_count,
        ];
        $totals = [
            'total' => (float) $counts->total_amount,
            'due' => (float) $counts->due_amount,
        ];

        $sales = $filtered
            ->with(['student', 'payment', 'createdBy', 'items.inventoryItem'])
            ->when($status === 'due', fn ($query) => $query->whereRaw($dueCondition))
            ->when($status === 'paid', fn ($query) => $query->whereRaw("NOT ({$dueCondition})"))
            ->orderByDesc(Payment::select('payment_date')->whereColumn('payments.id', 'inventory_sales.payment_id'))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $purchases = PurchaseOrder::with('supplier')
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->get(['id', 'supplier_id', 'reference_no', 'purchase_date']);

        $allItems = InventoryItem::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $hasFilters = $search !== '' || $from || $to || $request->filled('inventory_item_id') || $request->filled('purchase_id');
        $canViewStudents = (bool) auth()->user()?->hasAnyPermission(['view_students', 'view_card_add_student']);

        return view('pages.inventory.sales.hub', compact(
            'sales',
            'purchases',
            'selectedPurchase',
            'allItems',
            'tabCounts',
            'totals',
            'status',
            'search',
            'hasFilters',
            'canViewStudents',
        ));
    }

    /** Accepts the datepicker's dd/mm/yyyy and the older Y-m-d links. */
    private function parseFilterDate($value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            try {
                $date = \Carbon\Carbon::createFromFormat($format, trim($value));
                if ($date && $date->format($format) === trim($value)) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable) {
                // try the next format
            }
        }

        return null;
    }
}
