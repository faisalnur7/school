<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventorySale;
use App\Models\InventorySaleItem;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Student;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Suppliers, Purchases, Sales, Stock report, Low stock and Opening stock pages. */
class InventoryListPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Supplier $acme;
    private Supplier $bolt;
    private InventoryItem $workbook;
    private InventoryItem $atlas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($this->user);

        $books = InventoryCategory::create(['name' => 'Books', 'is_active' => true]);
        $base = ['category_id' => $books->id, 'purchase_price' => 10, 'average_cost' => 10, 'selling_price' => 15, 'unit' => 'pcs', 'stock_type' => 'stocked', 'is_active' => true];
        $this->workbook = InventoryItem::create(['name' => 'Workbook', 'current_stock' => 20, 'minimum_stock_alert' => 5] + $base);
        $this->atlas = InventoryItem::create(['name' => 'Atlas', 'current_stock' => 0, 'minimum_stock_alert' => 4] + $base);
        InventoryItem::create(['name' => 'Ruler', 'current_stock' => 3, 'minimum_stock_alert' => 5] + $base);
        InventoryItem::create(['name' => 'Tie', 'current_stock' => 0, 'minimum_stock_alert' => 5, 'stock_type' => 'made_to_order'] + $base);

        $this->acme = Supplier::create(['name' => 'Acme Books', 'company_name' => 'Acme Ltd', 'phone' => '01700000000', 'status' => true]);
        $this->bolt = Supplier::create(['name' => 'Bolt Traders', 'status' => false]);

        PurchaseOrder::create(['supplier_id' => $this->acme->id, 'purchase_date' => '2026-11-01', 'reference_no' => 'PO-1', 'total_amount' => 1000, 'paid_amount' => 1000, 'due_amount' => 0, 'status' => 'paid']);
        PurchaseOrder::create(['supplier_id' => $this->acme->id, 'purchase_date' => '2026-12-01', 'reference_no' => 'PO-2', 'total_amount' => 500, 'paid_amount' => 200, 'due_amount' => 300, 'status' => 'partial']);
        PurchaseOrder::create(['supplier_id' => $this->bolt->id, 'purchase_date' => '2026-12-05', 'reference_no' => 'PO-3', 'total_amount' => 250, 'paid_amount' => 0, 'due_amount' => 250, 'status' => 'unpaid']);
    }

    public function test_suppliers_show_purchase_totals_and_due(): void
    {
        $response = $this->get(route('inventory.suppliers.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 2, 'active' => 1, 'inactive' => 1, 'due' => 2]);
        $response->assertViewHas('totalDue', 550.0);

        $acme = $response->viewData('suppliers')->firstWhere('name', 'Acme Books');
        $this->assertSame(2, $acme->purchase_orders_count);
        $this->assertEquals(1500, (float) $acme->purchased_total);
        $this->assertEquals(300, (float) $acme->due_total);

        $this->get(route('inventory.suppliers.index', ['status' => 'inactive']))
            ->assertSee('Bolt Traders')
            ->assertDontSee('Acme Books');
    }

    public function test_purchases_tabs_totals_and_supplier_filter(): void
    {
        $response = $this->get(route('inventory.purchases.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 3, 'unpaid' => 1, 'partial' => 1, 'paid' => 1]);
        $response->assertViewHas('totals', ['total' => 1750.0, 'paid' => 1200.0, 'due' => 550.0]);

        $response = $this->get(route('inventory.purchases.index', ['supplier_id' => $this->acme->id, 'status' => 'partial']));
        $response->assertViewHas('tabCounts', ['all' => 2, 'unpaid' => 0, 'partial' => 1, 'paid' => 1]);
        $response->assertSee('PO-2');
        $response->assertDontSee('PO-1');
        $response->assertDontSee('PO-3');
    }

    public function test_purchases_date_filter_uses_day_month_year_and_ignores_bad_input(): void
    {
        $this->get(route('inventory.purchases.index', ['from' => '01/12/2026']))
            ->assertOk()
            ->assertViewHas('tabCounts', ['all' => 2, 'unpaid' => 1, 'partial' => 1, 'paid' => 0]);

        $this->get(route('inventory.purchases.index', ['from' => 'not-a-date']))
            ->assertOk()
            ->assertViewHas('tabCounts', ['all' => 3, 'unpaid' => 1, 'partial' => 1, 'paid' => 1]);
    }

    public function test_purchase_search_does_not_escape_the_supplier_filter(): void
    {
        // The old query used an ungrouped orWhereHas, which would have ignored other conditions.
        $this->get(route('inventory.purchases.index', ['q' => 'Bolt', 'supplier_id' => $this->acme->id]))
            ->assertOk()
            ->assertViewHas('tabCounts', ['all' => 0, 'unpaid' => 0, 'partial' => 0, 'paid' => 0]);
    }

    public function test_new_purchase_form_preselects_supplier_from_query(): void
    {
        $this->get(route('inventory.purchases.create', ['supplier_id' => $this->acme->id]))
            ->assertOk()
            ->assertSee('value="' . $this->acme->id . '" selected', false);
    }

    public function test_stock_report_tabs_and_totals(): void
    {
        $response = $this->get(route('inventory.reports.stock'));

        $response->assertOk();
        // Made-to-order items are left out.
        $response->assertViewHas('tabCounts', ['all' => 3, 'low' => 2, 'out' => 1]);
        $response->assertViewHas('totalUnits', 23);
        $response->assertViewHas('totalInventoryValue', 230.0);

        $this->get(route('inventory.reports.stock', ['status' => 'out']))
            ->assertSee('Atlas')
            ->assertDontSee('Workbook');
    }

    public function test_low_stock_lists_emptiest_first_with_shortfall(): void
    {
        $response = $this->get(route('inventory.reports.lowStock'));

        $response->assertOk();
        $response->assertViewHas('summary', ['total' => 2, 'out' => 1, 'short' => 6]);
        $this->assertSame(['Atlas', 'Ruler'], $response->viewData('items')->pluck('name')->all());
        $response->assertDontSee('Workbook');
    }

    public function test_opening_stock_page_lists_stocked_products(): void
    {
        $this->get(route('inventory.opening-stock.create'))
            ->assertOk()
            ->assertSee('Save opening stock')
            ->assertSee('Workbook')
            ->assertDontSee('Tie');
    }

    public function test_sales_totals_cover_every_page_and_due_tab(): void
    {
        $student = Student::create(['full_name_en' => 'Rahim Uddin']);

        foreach (range(1, 22) as $n) {
            $payment = Payment::create(['student_id' => $student->id, 'amount' => 15, 'payment_date' => '2026-12-01', 'receipt_no' => 'R-' . $n]);
            $sale = InventorySale::create(['payment_id' => $payment->id, 'student_id' => $student->id, 'total_amount' => 15]);
            // The last sale is only part paid.
            InventorySaleItem::create(['inventory_sale_id' => $sale->id, 'inventory_item_id' => $this->workbook->id, 'quantity' => 1, 'unit_price' => 15, 'subtotal' => 15, 'paid_amount' => $n === 22 ? 5 : 15]);
        }

        $response = $this->get(route('inventory.sales.hub'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 22, 'due' => 1, 'paid' => 21]);
        // 22 × 15, though only 20 rows are on the first page.
        $response->assertViewHas('totals', ['total' => 330.0, 'due' => 10.0]);

        $this->get(route('inventory.sales.hub', ['status' => 'due']))
            ->assertSee('R-22')
            ->assertDontSee('R-21');

        $this->get(route('inventory.sales.hub', ['from' => '02/12/2026']))
            ->assertViewHas('tabCounts', ['all' => 0, 'due' => 0, 'paid' => 0]);
    }
}
