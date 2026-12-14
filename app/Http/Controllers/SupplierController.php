<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    private function authorizePermission(string $permission): void
    {
        abort_if(!auth()->user()?->hasPermission($permission), 403);
    }

    public function index(Request $request)
    {
        $this->authorizePermission('manage_inventory_suppliers');

        $search = trim((string) $request->input('q', ''));
        $status = in_array($request->input('status'), ['active', 'inactive', 'due'], true) ? $request->input('status') : 'all';

        $filtered = Supplier::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%");
            }));

        $hasDue = fn ($q) => $q->whereHas('purchaseOrders', fn ($p) => $p->where('due_amount', '>', 0));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as active')
            ->first();
        $tabCounts = [
            'all' => (int) $counts->total,
            'active' => (int) $counts->active,
            'inactive' => (int) $counts->total - (int) $counts->active,
            'due' => $hasDue(clone $filtered)->count(),
        ];

        $supplierIds = (clone $filtered)->select('id');
        $totalDue = (float) PurchaseOrder::whereIn('supplier_id', $supplierIds)->sum('due_amount');

        $suppliers = $filtered
            ->withCount('purchaseOrders')
            ->withSum('purchaseOrders as purchased_total', 'total_amount')
            ->withSum('purchaseOrders as due_total', 'due_amount')
            ->when($status === 'active', fn ($q) => $q->where('status', true))
            ->when($status === 'inactive', fn ($q) => $q->where('status', false))
            ->when($status === 'due', $hasDue)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('pages.inventory.suppliers.index', compact('suppliers', 'tabCounts', 'status', 'search', 'totalDue'));
    }

    public function create()
    {
        $this->authorizePermission('manage_inventory_suppliers');
        return view('pages.inventory.suppliers.create');
    }

    public function store(Request $request)
    {
        $this->authorizePermission('manage_inventory_suppliers');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'boolean'],
        ]);

        $validated['status'] = (bool)($validated['status'] ?? true);
        Supplier::create($validated);

        return redirect()->route('inventory.suppliers.index')->with('success', 'Supplier created successfully');
    }

    public function edit($id)
    {
        $this->authorizePermission('manage_inventory_suppliers');

        $supplier = Supplier::findOrFail($id);
        return view('pages.inventory.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizePermission('manage_inventory_suppliers');

        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'boolean'],
        ]);

        $validated['status'] = (bool)($validated['status'] ?? false);
        $supplier->update($validated);

        return redirect()->route('inventory.suppliers.index')->with('success', 'Supplier updated successfully');
    }

    public function destroy($id)
    {
        $this->authorizePermission('manage_inventory_suppliers');

        $supplier = Supplier::withCount('purchaseOrders')->findOrFail($id);
        if ($supplier->purchase_orders_count > 0) {
            return redirect()->route('inventory.suppliers.index')->with('error', 'Cannot delete a supplier with purchases');
        }

        $supplier->delete();
        return redirect()->route('inventory.suppliers.index')->with('success', 'Supplier deleted successfully');
    }
}
