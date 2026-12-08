<?php

namespace Tests\Feature;

use App\Models\DisabilityType;
use App\Models\DropoutReason;
use App\Models\EthnicGroup;
use App\Models\IncomeRange;
use App\Models\Shift;
use App\Models\User;
use App\Models\Version;
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanbeisLookupListTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_fills_every_list(): void
    {
        $this->seed(BanbeisLookupSeeder::class);
        $this->seed(BanbeisLookupSeeder::class);

        $this->assertSame(13, EthnicGroup::count());
        $this->assertSame(9, DisabilityType::count());
        $this->assertSame(2, Shift::count());
        $this->assertSame(2, Version::count());
        $this->assertSame(6, DropoutReason::count());
        $this->assertSame(5, IncomeRange::count());
        $this->assertSame('প্রভাতি', Shift::where('name', 'Morning')->value('bn_name'));
    }

    public function test_for_dropdown_hides_inactive_but_keeps_selected(): void
    {
        $this->seed(BanbeisLookupSeeder::class);
        $day = Shift::where('name', 'Day')->first();
        $day->update(['status' => 'inactive']);

        $this->assertSame(['Morning'], Shift::forDropdown()->pluck('name')->all());
        $this->assertSame(['Morning', 'Day'], Shift::forDropdown($day->id)->pluck('name')->all());
    }

    public function test_admin_can_add_edit_and_deactivate_a_shift(): void
    {
        $this->seed(BanbeisLookupSeeder::class);
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)->get(route('lookups.index', 'shifts'))
            ->assertOk()->assertSee('Morning')->assertSee('প্রভাতি');

        $this->actingAs($admin)->post(route('lookups.store', 'shifts'), ['name' => 'Evening', 'bn_name' => 'সান্ধ্য', 'sort_order' => 30])
            ->assertRedirect(route('lookups.index', 'shifts'));
        $evening = Shift::where('name', 'Evening')->firstOrFail();
        $this->assertSame('active', $evening->status);

        $this->actingAs($admin)->put(route('lookups.update', ['shifts', $evening->id]), ['name' => 'Evening shift', 'bn_name' => 'সান্ধ্য', 'sort_order' => 30])
            ->assertRedirect(route('lookups.index', 'shifts'));
        $this->assertSame('Evening shift', $evening->fresh()->name);

        $this->actingAs($admin)->post(route('lookups.toggle', ['shifts', $evening->id]));
        $this->assertSame('inactive', $evening->fresh()->status);
        $this->actingAs($admin)->post(route('lookups.toggle', ['shifts', $evening->id]));
        $this->assertSame('active', $evening->fresh()->status);
    }

    public function test_duplicate_name_in_same_list_is_rejected(): void
    {
        $this->seed(BanbeisLookupSeeder::class);
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)->post(route('lookups.store', 'shifts'), ['name' => 'Morning', 'bn_name' => 'প্রভাতি'])
            ->assertSessionHasErrors('name');
        $this->assertSame(2, Shift::count());
    }

    public function test_unknown_list_returns_404(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)->get('/lookups/nope')->assertNotFound();
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('lookups.store', 'shifts'), ['name' => 'Evening', 'bn_name' => 'সান্ধ্য'])
            ->assertForbidden();
        $this->assertSame(0, Shift::count());
    }

    public function test_student_lists_live_under_settings_not_academics(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $link = 'href="'.route('lookups.index').'"';

        $this->actingAs($admin)->get(route('institute.hub'))->assertOk()->assertSee($link, false);
        $this->actingAs($admin)->get(route('academics.hub'))->assertOk()->assertDontSee($link, false);
        $this->actingAs($admin)->get(route('lookups.index', 'shifts'))->assertOk()
            ->assertSee('<a href="'.route('institute.hub').'">Settings</a> / Student Lists', false);
    }
}
