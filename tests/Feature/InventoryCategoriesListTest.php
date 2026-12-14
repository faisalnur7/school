<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryCategoriesListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['is_super_admin' => true]);

        $books = InventoryCategory::create(['name' => 'Books', 'is_active' => true]);
        InventoryCategory::create(['name' => 'Sports', 'is_active' => true]);
        InventoryCategory::create(['name' => 'Old stock', 'is_active' => false]);

        $base = ['purchase_price' => 10, 'average_cost' => 10, 'selling_price' => 15, 'unit' => 'pcs', 'stock_type' => 'stocked', 'is_active' => true];

        InventoryItem::create(['category_id' => $books->id, 'name' => 'Workbook', 'current_stock' => 20, 'minimum_stock_alert' => 5] + $base);
        InventoryItem::create(['category_id' => $books->id, 'name' => 'Atlas', 'current_stock' => 2, 'minimum_stock_alert' => 5] + $base);
        InventoryItem::create(['category_id' => $books->id, 'name' => 'Diary', 'current_stock' => 0, 'minimum_stock_alert' => 5, 'stock_type' => 'made_to_order'] + $base);
    }

    public function test_rows_show_product_count_low_stock_and_stock_value(): void
    {
        $response = $this->actingAs($this->user)->get(route('inventory.categories.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 3, 'active' => 2, 'inactive' => 1]);

        $books = $response->viewData('categories')->firstWhere('name', 'Books');
        $this->assertSame(3, $books->items_count);
        $this->assertSame(1, $books->low_stock_count);
        // Stocked items only: (20 + 2) × 10
        $this->assertEquals(220, (float) $books->stock_value);

        $sports = $response->viewData('categories')->firstWhere('name', 'Sports');
        $this->assertSame(0, $sports->items_count);
        $this->assertEquals(0, (float) $sports->stock_value);
    }

    public function test_inactive_tab_and_search_filter_the_list(): void
    {
        $response = $this->actingAs($this->user)->get(route('inventory.categories.index', ['status' => 'inactive']));
        $response->assertOk();
        $response->assertSee('Old stock');
        $response->assertDontSee('Sports');

        $response = $this->actingAs($this->user)->get(route('inventory.categories.index', ['q' => 'boo']));
        $response->assertViewHas('tabCounts', ['all' => 1, 'active' => 1, 'inactive' => 0]);
        $response->assertSee('Total (filtered)');
        $response->assertDontSee('Sports');
    }
}
