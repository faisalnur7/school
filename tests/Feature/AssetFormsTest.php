<?php

namespace Tests\Feature;

use App\Models\AccountTransaction;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetIssue;
use App\Models\BankAccount;
use App\Models\Department;
use App\Models\FacilityBooking;
use App\Models\HandCash;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Add/edit asset, new asset purchase, issue asset and new facility booking forms. */
class AssetFormsTest extends TestCase
{
    use RefreshDatabase;

    private AssetCategory $furniture;
    private HandCash $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->furniture = AssetCategory::create(['name' => 'Furniture', 'is_active' => true]);
        $this->cash = HandCash::create(['label' => 'Main Cash', 'opening_amount' => 0, 'balance' => 1000, 'opening_date' => '2026-01-01', 'is_active' => true]);
    }

    // ---- Add / edit asset ---------------------------------------------------------------

    public function test_add_asset_page_has_its_fields_and_saves(): void
    {
        // The old create page never included _form, so it had no fields and could not save.
        $this->get(route('assets.create'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="asset_category_id"', false)
            ->assertSee('name="status"', false);

        $this->post(route('assets.store'), ['asset_category_id' => $this->furniture->id, 'name' => 'Bench', 'status' => 'active'])
            ->assertRedirect(route('assets.index'));
        $this->assertDatabaseHas('assets', ['name' => 'Bench', 'asset_category_id' => $this->furniture->id]);
    }

    public function test_edit_asset_page_is_filled_in_and_keeps_an_inactive_category(): void
    {
        $old = AssetCategory::create(['name' => 'Retired category', 'is_active' => false]);
        $asset = Asset::create(['asset_category_id' => $old->id, 'name' => 'Bench', 'quantity' => 5, 'status' => 'active']);

        $this->get(route('assets.edit', $asset))
            ->assertOk()
            ->assertSee('value="Bench"', false)
            ->assertSee('Retired category');

        $this->put(route('assets.update', $asset), ['asset_category_id' => $old->id, 'name' => 'Long bench', 'status' => 'inactive'])
            ->assertRedirect(route('assets.index'));
        $this->assertDatabaseHas('assets', ['id' => $asset->id, 'name' => 'Long bench', 'status' => 'inactive']);
    }

    // ---- Issue asset ----------------------------------------------------------------------

    public function test_issue_form_offers_only_assets_with_units_free(): void
    {
        $free = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Chair', 'quantity' => 3, 'status' => 'active']);
        $gone = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Projector', 'quantity' => 1, 'status' => 'active']);
        Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Broken desk', 'quantity' => 4, 'status' => 'inactive']);
        AssetIssue::create(['asset_id' => $gone->id, 'issued_to' => 'Mr Karim', 'quantity' => 1, 'issue_date' => '2026-12-01', 'status' => 'issued']);

        $this->get(route('asset-issues.create'))
            ->assertOk()
            ->assertSee('Chair')
            ->assertSee('data-available="3"', false)
            ->assertDontSee('Projector')
            ->assertDontSee('Broken desk');
    }

    public function test_issue_store_refuses_inactive_assets_and_too_many_units(): void
    {
        $department = Department::create(['name' => 'Science', 'employee_type' => 'teacher', 'status' => 'active']);
        $inactive = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Broken desk', 'quantity' => 4, 'status' => 'inactive']);
        $chair = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Chair', 'quantity' => 3, 'status' => 'active']);
        $base = ['issued_to' => 'Hall', 'department_id' => $department->id, 'issue_date' => '14/12/2026'];

        $this->post(route('asset-issues.store'), $base + ['asset_id' => $inactive->id, 'quantity' => 1])->assertSessionHasErrors('asset_id');
        $this->post(route('asset-issues.store'), $base + ['asset_id' => $chair->id, 'quantity' => 5])->assertSessionHasErrors('quantity');
        $this->post(route('asset-issues.store'), $base + ['asset_id' => $chair->id, 'quantity' => 2])->assertRedirect(route('asset-issues.index'));

        $this->assertDatabaseCount('asset_issues', 1);
    }

    // ---- New asset purchase --------------------------------------------------------------

    public function test_asset_purchase_saves_units_last_price_and_shows_errors(): void
    {
        $chair = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Chair', 'quantity' => 0, 'status' => 'active']);

        $this->get(route('asset-purchases.create', ['asset_id' => $chair->id]))
            ->assertOk()
            ->assertSee('value="' . $chair->id . '" data-price="0" selected', false);

        $this->post(route('asset-purchases.store'), [
            'purchase_date' => '2026-12-14',
            'payment_type' => 'hand_cash',
            'account_id' => $this->cash->id,
            'items' => [['asset_id' => $chair->id, 'quantity' => 10, 'unit_price' => 150]],
        ])->assertRedirect(route('asset-purchases.index'));

        $chair->refresh();
        $this->assertSame(10, (int) $chair->quantity);
        $this->assertEquals(150, (float) $chair->purchase_price);
        $this->assertDatabaseHas('expense_categories', ['slug' => 'asset-purchase']);

        // A failure flashed as session('error') now shows on the page.
        $this->withSession(['error' => 'Something went wrong'])
            ->get(route('asset-purchases.create'))
            ->assertSee('Something went wrong');
    }

    public function test_asset_purchase_rejects_an_account_from_the_wrong_table_or_inactive(): void
    {
        $chair = Asset::create(['asset_category_id' => $this->furniture->id, 'name' => 'Chair', 'quantity' => 0, 'status' => 'active']);
        $closed = HandCash::create(['label' => 'Old box', 'opening_amount' => 0, 'opening_date' => '2026-01-01', 'is_active' => false]);
        $payload = ['purchase_date' => '2026-12-14', 'items' => [['asset_id' => $chair->id, 'quantity' => 1, 'unit_price' => 10]]];

        $this->post(route('asset-purchases.store'), $payload + ['payment_type' => 'bank', 'account_id' => $this->cash->id])->assertSessionHasErrors('account_id');
        $this->post(route('asset-purchases.store'), $payload + ['payment_type' => 'hand_cash', 'account_id' => $closed->id])->assertSessionHasErrors('account_id');
        $this->assertDatabaseCount('asset_purchases', 0);
    }

    // ---- New facility booking ------------------------------------------------------------

    private function booking(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Wedding', 'facility_name' => 'Main hall', 'booking_date' => '20/12/2026',
            'start_time' => '16:00', 'end_time' => '22:00', 'amount' => 5000,
            'payment_method' => 'Cash', 'account_id' => $this->cash->id, 'status' => 'confirmed',
        ];
    }

    public function test_confirmed_booking_into_an_account_saves_and_updates_the_balance(): void
    {
        $before = (float) $this->cash->fresh()->balance;

        // The old form posted account_type with doubled backslashes; the server now ignores it.
        $this->post(route('facilities.bookings.store'), $this->booking(['account_type' => 'App\\\\Models\\\\HandCash']))
            ->assertRedirect(route('facilities.bookings.index'))
            ->assertSessionHasNoErrors();

        $booking = FacilityBooking::firstOrFail();
        $this->assertSame(HandCash::class, $booking->account_type);
        $this->assertSame($this->cash->id, (int) $booking->account_id);
        // Credited once: the controller used to record a second credit on top of the Income's own.
        $this->assertEquals($before + 5000, (float) $this->cash->fresh()->balance);
        $this->assertSame(1, AccountTransaction::where('account_type', HandCash::class)->count());
    }

    public function test_booking_validates_account_and_times(): void
    {
        $bank = BankAccount::create(['bank_name' => 'City Bank', 'account_name' => 'School', 'account_number' => '123', 'opening_balance' => 0, 'balance' => 0, 'opening_date' => '2026-01-01', 'is_active' => true]);

        // A bank account id under the Cash method points at the wrong table.
        $this->post(route('facilities.bookings.store'), $this->booking(['account_id' => $bank->id + 100]))->assertSessionHasErrors('account_id');
        $this->post(route('facilities.bookings.store'), $this->booking(['start_time' => '18:00', 'end_time' => '17:00']))->assertSessionHasErrors('end_time');
        $this->assertDatabaseCount('facility_bookings', 0);

        // Other takes no account; a pending booking records no income.
        $this->post(route('facilities.bookings.store'), $this->booking(['payment_method' => 'Other', 'account_id' => '', 'status' => 'pending', 'end_time' => '']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('facility_bookings', ['payment_method' => 'Other', 'account_type' => null, 'account_id' => null]);
    }

    public function test_booking_form_lists_only_active_accounts(): void
    {
        HandCash::create(['label' => 'Closed drawer', 'opening_amount' => 0, 'opening_date' => '2026-01-01', 'is_active' => false]);

        $this->get(route('facilities.bookings.create'))
            ->assertOk()
            ->assertSee('Main Cash')
            ->assertDontSee('Closed drawer');
    }
}
