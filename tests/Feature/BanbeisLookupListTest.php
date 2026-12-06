<?php

namespace Tests\Feature;

use App\Models\DisabilityType;
use App\Models\DropoutReason;
use App\Models\EthnicGroup;
use App\Models\IncomeRange;
use App\Models\Shift;
use App\Models\StipendProgramme;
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
        $this->assertSame(4, StipendProgramme::count());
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
}
