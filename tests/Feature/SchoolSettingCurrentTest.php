<?php

namespace Tests\Feature;

use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchoolSettingCurrentTest extends TestCase
{
    use RefreshDatabase;

    private function settingQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();

        return collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'school_settings'))->count();
    }

    public function test_settings_are_read_once_and_each_caller_gets_its_own_copy(): void
    {
        SchoolSetting::create(['id' => 1, 'name' => 'Green School', 'address' => 'Dhaka']);
        SchoolSetting::forgetCurrent();

        $this->assertSame(1, $this->settingQueries(function () {
            $first = SchoolSetting::current();
            $first->name = 'Changed for display only';
            $this->assertSame('Green School', SchoolSetting::current()->name);
        }));
    }

    public function test_saving_the_settings_is_seen_straight_away(): void
    {
        SchoolSetting::create(['id' => 1, 'name' => 'Old name', 'address' => 'Dhaka']);
        $this->assertSame('Old name', SchoolSetting::current()->name);

        $setting = SchoolSetting::current();
        $setting->name = 'New name';
        $setting->save();

        $this->assertSame('New name', SchoolSetting::current()->name);
    }

    public function test_without_a_row_current_returns_an_unsaved_setting_that_can_be_saved(): void
    {
        $this->assertFalse(SchoolSetting::current()->exists);

        $setting = SchoolSetting::current();
        $setting->name = 'First save';
        $setting->address = 'Dhaka';
        $setting->save();

        $this->assertTrue(SchoolSetting::current()->exists);
        $this->assertSame('First save', SchoolSetting::current()->name);
    }

    public function test_each_queued_job_reads_the_settings_again(): void
    {
        SchoolSetting::create(['id' => 1, 'name' => 'Before', 'address' => 'Dhaka']);
        SchoolSetting::current();
        DB::table('school_settings')->where('id', 1)->update(['name' => 'Changed elsewhere']);

        // The sync queue runs the job now, firing the same before-job event a worker does.
        dispatch(function () {
            cache()->put('setting-name-in-job', SchoolSetting::current()->name);
        });

        $this->assertSame('Changed elsewhere', cache()->get('setting-name-in-job'));
    }

    public function test_an_admin_page_reads_the_settings_once(): void
    {
        SchoolSetting::create(['id' => 1, 'name' => 'Green School', 'address' => 'Dhaka']);
        $user = $this->grantPermissions(User::factory()->create(), 'view_students');

        $this->assertSame(1, $this->settingQueries(fn () => $this->actingAs($user)->get(route('students.index'))->assertOk()));
    }
}
