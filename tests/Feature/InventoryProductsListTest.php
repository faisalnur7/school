<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryProductsListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);

        $books = InventoryCategory::create(['name' => 'Books', 'is_active' => true]);
        $uniform = InventoryCategory::create(['name' => 'Uniform', 'is_active' => true]);

        $base = ['purchase_price' => 10, 'average_cost' => 10, 'selling_price' => 15, 'unit' => 'pcs', 'stock_type' => 'stocked'];

        InventoryItem::create(['category_id' => $books->id, 'name' => 'Workbook', 'current_stock' => 20, 'minimum_stock_alert' => 5, 'is_active' => true] + $base);
        InventoryItem::create(['category_id' => $books->id, 'name' => 'Atlas', 'current_stock' => 2, 'minimum_stock_alert' => 5, 'is_active' => true] + $base);
        InventoryItem::create(['category_id' => $uniform->id, 'name' => 'Tie', 'current_stock' => 0, 'minimum_stock_alert' => 0, 'stock_type' => 'made_to_order', 'is_active' => true] + $base);
        InventoryItem::create(['category_id' => $uniform->id, 'name' => 'Old badge', 'current_stock' => 1, 'minimum_stock_alert' => 5, 'is_active' => false] + $base);
    }

    public function test_tab_counts_and_stock_value_cover_all_products(): void
    {
        $response = $this->actingAs($this->user)->get(route('inventory.products.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 4, 'low' => 1, 'made_to_order' => 1, 'inactive' => 1]);
        // Stocked items only: (20 + 2 + 1) × 10
        $response->assertViewHas('stockValue', 230.0);
        $response->assertSee('Workbook');
        $response->assertSee('Tie');
    }

    public function test_low_stock_tab_lists_only_active_stocked_items_below_their_alert(): void
    {
        $response = $this->actingAs($this->user)->get(route('inventory.products.index', ['status' => 'low']));

        $response->assertOk();
        $response->assertSee('Atlas');
        $response->assertDontSee('Workbook');
        $response->assertDontSee('Old badge');
    }

    public function test_filters_narrow_the_counts_and_keep_the_tab(): void
    {
        $uniform = InventoryCategory::where('name', 'Uniform')->first();

        $response = $this->actingAs($this->user)->get(route('inventory.products.index', [
            'status' => 'inactive',
            'category_id' => $uniform->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 2, 'low' => 0, 'made_to_order' => 1, 'inactive' => 1]);
        $response->assertSee('Old badge');
        $response->assertDontSee('Workbook');
        $response->assertSee('Total (filtered)');
    }

    public function test_unknown_status_falls_back_to_all(): void
    {
        $response = $this->actingAs($this->user)->get(route('inventory.products.index', ['status' => 'bogus']));

        $response->assertOk();
        $response->assertViewHas('status', 'all');
        $response->assertSee('Workbook');
        $response->assertSee('Atlas');
    }
}
