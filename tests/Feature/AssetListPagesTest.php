<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetIssue;
use App\Models\AssetPurchase;
use App\Models\AssetPurchaseItem;
use App\Models\Department;
use App\Models\FacilityBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Asset categories, Assets, Asset purchases, Issue register, Asset stock and Facility bookings. */
class AssetListPagesTest extends TestCase
{
    use RefreshDatabase;

    private AssetCategory $furniture;
    private AssetCategory $empty;
    private Asset $chair;
    private Asset $projector;
    private Asset $oldDesk;
    private Department $science;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));

        $this->furniture = AssetCategory::create(['name' => 'Furniture', 'is_active' => true]);
        $electronics = AssetCategory::create(['name' => 'Electronics', 'is_active' => true]);
        $this->empty = AssetCategory::create(['name' => 'Sports gear', 'is_active' => true]);

        $this->chair = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Chair', 'quantity' => 40, 'status' => 'active']);
        $this->projector = Asset::create(['asset_category_id' => $electronics->id, 'name' => 'Projector', 'quantity' => 2, 'status' => 'active']);
        $this->oldDesk = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Old desk', 'quantity' => 0, 'status' => 'disposed']);

        $purchase = AssetPurchase::create(['reference_no' => 'PUR-1', 'purchase_date' => '2026-12-01', 'total_amount' => 4000, 'payment_type' => 'bank']);
        AssetPurchaseItem::create(['asset_purchase_id' => $purchase->id, 'asset_id' => $this->chair->id, 'quantity' => 40, 'unit_price' => 100, 'total_price' => 4000]);
        AssetPurchase::create(['reference_no' => 'PUR-2', 'purchase_date' => '2026-11-01', 'total_amount' => 500, 'payment_type' => 'hand_cash']);

        $this->science = Department::create(['name' => 'Science', 'employee_type' => 'teacher', 'status' => 'active']);
        AssetIssue::create(['asset_id' => $this->projector->id, 'issued_to' => 'Mr Karim', 'department_id' => $this->science->id, 'quantity' => 2, 'issue_date' => '2026-12-04', 'status' => 'issued']);
        AssetIssue::create(['asset_id' => $this->chair->id, 'issued_to' => 'Hall', 'quantity' => 5, 'issue_date' => '2026-11-01', 'return_date' => '2026-11-10', 'status' => 'returned']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_asset_categories_show_counts_and_only_empty_ones_can_be_deleted(): void
    {
        $response = $this->get(route('asset-categories.index'));

        $response->assertOk();
        $response->assertViewHas('totalAssets', 3);
        $furniture = $response->viewData('categories')->firstWhere('name', 'Furniture');
        $this->assertSame(2, $furniture->assets_count);
        $this->assertEquals(40, (int) $furniture->units);

        $this->delete(route('asset-categories.destroy', $this->furniture))->assertSessionHas('error');
        $this->assertDatabaseHas('asset_categories', ['id' => $this->furniture->id]);

        $this->delete(route('asset-categories.destroy', $this->empty))->assertSessionHas('success');
        $this->assertDatabaseMissing('asset_categories', ['id' => $this->empty->id]);
    }

    public function test_assets_list_tabs_issued_units_and_category_filter(): void
    {
        $response = $this->get(route('assets.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 3, 'active' => 2, 'inactive' => 0, 'disposed' => 1]);
        $response->assertViewHas('totalUnits', 42);
        $response->assertViewHas('issuedUnits', 2);
        $chair = $response->viewData('assets')->firstWhere('name', 'Chair');
        $this->assertEquals(4000, (float) $chair->bought_total);

        $this->get(route('assets.index', ['category_id' => $this->furniture->id, 'status' => 'disposed']))
            ->assertSee('Old desk')
            ->assertDontSee('Projector');
    }

    public function test_assets_with_history_cannot_be_deleted(): void
    {
        $this->delete(route('assets.destroy', $this->chair))->assertSessionHas('error');
        $this->assertDatabaseHas('assets', ['id' => $this->chair->id]);
        $this->assertDatabaseCount('asset_purchase_items', 1);

        $this->delete(route('assets.destroy', $this->oldDesk))->assertSessionHas('success');
        $this->assertDatabaseMissing('assets', ['id' => $this->oldDesk->id]);
    }

    public function test_asset_purchases_tabs_totals_and_search_by_asset(): void
    {
        $response = $this->get(route('asset-purchases.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 2, 'hand_cash' => 1, 'bank' => 1, 'mobile' => 0]);
        $response->assertViewHas('totalSpent', 4500.0);

        $this->get(route('asset-purchases.index', ['q' => 'Chair']))
            ->assertViewHas('tabCounts', ['all' => 1, 'hand_cash' => 0, 'bank' => 1, 'mobile' => 0])
            ->assertSee('PUR-1')
            ->assertDontSee('PUR-2');

        $this->get(route('asset-purchases.index', ['from' => '15/11/2026']))
            ->assertViewHas('totalSpent', 4000.0);
    }

    public function test_issue_register_tabs_units_out_and_filters(): void
    {
        $response = $this->get(route('asset-issues.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 2, 'issued' => 1, 'returned' => 1, 'lost' => 0]);
        $response->assertViewHas('unitsOut', 2);
        $response->assertSee('10 days');

        $this->get(route('asset-issues.index', ['department_id' => $this->science->id]))
            ->assertViewHas('tabCounts', ['all' => 1, 'issued' => 1, 'returned' => 0, 'lost' => 0])
            ->assertSee('Mr Karim')
            ->assertDontSee('Hall');
    }

    public function test_issue_form_preselects_asset_from_query(): void
    {
        $this->get(route('asset-issues.create', ['asset_id' => $this->chair->id]))
            ->assertOk()
            ->assertSee('value="' . $this->chair->id . '" data-available="40" selected', false);
    }

    public function test_asset_stock_counts_available_units_and_filters_on_its_own_page(): void
    {
        $response = $this->get(route('asset-issues.stock'));

        $response->assertOk();
        // Disposed assets are left out; the projector is fully issued.
        $response->assertViewHas('tabCounts', ['all' => 2, 'available' => 1, 'none' => 1]);
        $response->assertViewHas('units', ['owned' => 42, 'issued' => 2, 'available' => 40]);
        // The filter form used to submit to the Transport page.
        $response->assertSee('action="' . route('asset-issues.stock') . '"', false);

        $this->get(route('asset-issues.stock', ['status' => 'none']))
            ->assertSee('Projector')
            ->assertDontSee('>Chair<', false);
    }

    public function test_redesigned_pages_show_flash_messages(): void
    {
        // layouts.master does not print session flashes, so each page includes <x-flash />.
        $this->withSession(['error' => 'Cannot delete this one.'])
            ->get(route('asset-categories.index'))
            ->assertSee('Cannot delete this one.');

        $this->withSession(['success' => 'Product created successfully'])
            ->get(route('inventory.products.index'))
            ->assertSee('Product created successfully');
    }

    public function test_facility_bookings_tabs_and_income_from_all_pages(): void
    {
        $base = ['facility_name' => 'Main hall', 'payment_method' => 'Cash'];
        FacilityBooking::create(['title' => 'Wedding', 'booking_date' => '2026-12-20', 'amount' => 5000, 'status' => 'confirmed'] + $base);
        FacilityBooking::create(['title' => 'Seminar', 'booking_date' => '2026-12-18', 'amount' => 2000, 'status' => 'pending'] + $base);
        FacilityBooking::create(['title' => 'Concert', 'booking_date' => '2026-12-01', 'amount' => 3000, 'status' => 'confirmed', 'facility_name' => 'Field', 'payment_method' => 'Cash']);
        FacilityBooking::create(['title' => 'Party', 'booking_date' => '2026-12-25', 'amount' => 1000, 'status' => 'cancelled'] + $base);

        $response = $this->get(route('facilities.bookings.index'));

        $response->assertOk();
        $response->assertViewHas('tabCounts', ['all' => 4, 'upcoming' => 2, 'pending' => 1, 'confirmed' => 2, 'cancelled' => 1]);
        $response->assertViewHas('total', 8000.0);
        $response->assertViewHas('pendingAmount', 2000.0);

        // Upcoming lists the soonest first.
        $upcoming = $this->get(route('facilities.bookings.index', ['status' => 'upcoming']));
        $this->assertSame(['Seminar', 'Wedding'], $upcoming->viewData('bookings')->pluck('title')->all());

        $this->get(route('facilities.bookings.index', ['facility' => 'Field']))
            ->assertViewHas('total', 3000.0);
    }
}
