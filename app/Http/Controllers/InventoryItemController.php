<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryItemController extends Controller
{
    private function authorizePermission(string $permission): void
    {
        abort_if(!auth()->user()?->hasPermission($permission), 403);
    }

    public function index(Request $request)
    {
        $this->authorizePermission('manage_inventory_products');

        $status = in_array($request->input('status'), ['low', 'made_to_order', 'inactive'], true)
            ? $request->input('status')
            : 'all';
        $search = trim((string) $request->input('q', ''));

        $filtered = InventoryItem::query()
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->input('category_id')))
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->input('school_class_id')))
            ->when($request->filled('group_id'), fn ($q) => $q->where('group_id', $request->input('group_id')))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"));

        // Low stock matches the Low stock report: active, stocked, below its alert level.
        $lowCondition = "is_active = 1 AND stock_type <> 'made_to_order' AND current_stock < minimum_stock_alert";

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN {$lowCondition} THEN 1 ELSE 0 END) as low")
            ->selectRaw("SUM(CASE WHEN stock_type = 'made_to_order' THEN 1 ELSE 0 END) as made_to_order")
            ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive')
            ->selectRaw("SUM(CASE WHEN stock_type <> 'made_to_order' THEN current_stock * COALESCE(average_cost, purchase_price, 0) ELSE 0 END) as stock_value")
            ->first();

        $tabCounts = [
            'all' => (int) $counts->total,
            'low' => (int) $counts->low,
            'made_to_order' => (int) $counts->made_to_order,
            'inactive' => (int) $counts->inactive,
        ];
        $stockValue = (float) $counts->stock_value;

        $items = $filtered
            ->with(['category', 'schoolClass', 'group'])
            ->when($status === 'low', fn ($q) => $q->whereRaw($lowCondition))
            ->when($status === 'made_to_order', fn ($q) => $q->where('stock_type', 'made_to_order'))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $categories = InventoryCategory::orderBy('name')->get();
        $classes = SchoolClass::get();
        $groups = Group::orderBy('name_en')->get();
        $hasFilters = $search !== '' || $request->filled('category_id') || $request->filled('school_class_id') || $request->filled('group_id');

        return view('pages.inventory.products.index', compact(
            'items', 'categories', 'classes', 'groups', 'status', 'tabCounts', 'stockValue', 'search', 'hasFilters'
        ));
    }

    public function create()
    {
        $this->authorizePermission('manage_inventory_products');

        $categories = InventoryCategory::orderBy('name')->get();
        $classes = SchoolClass::get();
        $groups = Group::orderBy('name_en')->get();

        return view('pages.inventory.products.create', compact('categories', 'classes', 'groups'));
    }

    public function store(Request $request)
    {
        $this->authorizePermission('manage_inventory_products');

        $validated = $request->validate([
            'category_id' => ['required', 'exists:inventory_categories,id'],
            'item_type' => ['required', 'in:common,classwise'],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'is_flexible_price' => ['nullable', 'boolean'],
            'stock_type' => ['required', 'in:stocked,made_to_order'],
            'minimum_stock_alert' => ['nullable', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'group_id' => ['nullable', 'exists:groups,id'],
        ]);

        if ($validated['item_type'] === 'common') {
            $validated['school_class_id'] = null;
            $validated['group_id'] = null;
            $nameUniqueRule = Rule::unique('inventory_items', 'name')->where(fn ($q) => $q->where('category_id', $validated['category_id']));
        } else {
            $nameUniqueRule = Rule::unique('inventory_items', 'name')->where(function ($query) use ($validated) {
                return $query
                    ->where('category_id', $validated['category_id'])
                    ->where('school_class_id', $validated['school_class_id'] ?? null)
                    ->where('group_id', $validated['group_id'] ?? null);
            });
        }

        $request->validate([
            'name' => ['required', $nameUniqueRule],
        ]);

        $validated['purchase_price'] = $validated['purchase_price'] ?? 0;
        $validated['selling_price'] = $validated['selling_price'] ?? 0;
        $validated['is_flexible_price'] = (bool) ($validated['is_flexible_price'] ?? false);
        $validated['stock_type'] = $validated['stock_type'] ?? 'stocked';
        $validated['minimum_stock_alert'] = $validated['minimum_stock_alert'] ?? 0;
        $validated['is_active'] = (bool)($validated['is_active'] ?? true);
        $validated['current_stock'] = 0;

        InventoryItem::create($validated);

        return redirect()->route('inventory.products.index')->with('success', 'Product created successfully');
    }

    public function edit($id)
    {
        $this->authorizePermission('manage_inventory_products');

        $item = InventoryItem::findOrFail($id);
        $categories = InventoryCategory::orderBy('name')->get();
        $classes = SchoolClass::get();
        $groups = Group::orderBy('name_en')->get();

        return view('pages.inventory.products.edit', compact('item', 'categories', 'classes', 'groups'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizePermission('manage_inventory_products');

        $item = InventoryItem::findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:inventory_categories,id'],
            'item_type' => ['required', 'in:common,classwise'],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'is_flexible_price' => ['nullable', 'boolean'],
            'stock_type' => ['required', 'in:stocked,made_to_order'],
            'minimum_stock_alert' => ['nullable', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'group_id' => ['nullable', 'exists:groups,id'],
        ]);

        if ($validated['item_type'] === 'common') {
            $validated['school_class_id'] = null;
            $validated['group_id'] = null;
            $nameUniqueRule = Rule::unique('inventory_items', 'name')->ignore($item->id)->where(fn ($q) => $q->where('category_id', $validated['category_id']));
        } else {
            $nameUniqueRule = Rule::unique('inventory_items', 'name')->ignore($item->id)->where(function ($query) use ($validated) {
                return $query
                    ->where('category_id', $validated['category_id'])
                    ->where('school_class_id', $validated['school_class_id'] ?? null)
                    ->where('group_id', $validated['group_id'] ?? null);
            });
        }

        $request->validate([
            'name' => ['required', $nameUniqueRule],
        ]);

        $validated['purchase_price'] = $validated['purchase_price'] ?? $item->purchase_price;
        $validated['selling_price'] = $validated['selling_price'] ?? $item->selling_price;
        $validated['is_flexible_price'] = (bool) ($validated['is_flexible_price'] ?? false);
        $validated['stock_type'] = $validated['stock_type'] ?? $item->stock_type ?? 'stocked';
        $validated['minimum_stock_alert'] = $validated['minimum_stock_alert'] ?? $item->minimum_stock_alert;
        $validated['is_active'] = (bool)($validated['is_active'] ?? false);

        $item->update($validated);

        return redirect()->route('inventory.products.index')->with('success', 'Product updated successfully');
    }

    public function destroy($id)
    {
        $this->authorizePermission('manage_inventory_products');

        $item = InventoryItem::withCount('purchaseItems')->findOrFail($id);

        if ((int)$item->current_stock > 0 || $item->purchase_items_count > 0) {
            return redirect()->route('inventory.products.index')->with('error', 'Cannot delete a product with stock or purchase history');
        }

        $item->delete();
        return redirect()->route('inventory.products.index')->with('success', 'Product deleted successfully');
    }
}
