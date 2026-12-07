<?php

namespace Tests\Feature\Banbeis;

use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanbeisMenuAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISSIONS = ['view_annual_survey_reports', 'manage_annual_survey_settings'];

    public function test_backfill_gives_admin_and_super_admin_the_three_permissions(): void
    {
        PermissionCategory::query()->firstOrCreate(['name' => 'Students'], ['sort' => 4]);
        $admin = Role::create(['name' => 'Admin']);
        $super = Role::create(['name' => 'Super Admin']);
        $teacher = Role::create(['name' => 'Teacher']);

        (require database_path('migrations/2026_12_08_000003_backfill_banbeis_report_permissions.php'))->up();

        foreach ([$admin, $super] as $role) {
            $this->assertEqualsCanonicalizing(self::PERMISSIONS, $role->permissions()->pluck('name')->all());
        }
        $this->assertSame(0, $teacher->permissions()->count());
    }

    public function test_seeder_defines_the_permissions(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $this->assertSame(2, Permission::whereIn('name', self::PERMISSIONS)->count());
        $this->assertSame(0, Permission::where('name', 'manage_public_exam_results')->count());
    }

    public function test_students_hub_shows_banbeis_to_permitted_staff_only(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin)->get(route('students.hub'))->assertOk()->assertSee('Annual Survey')->assertSee(route('annual-survey.reports.index'), false);

        $role = Role::create(['name' => 'Clerk']);
        $role->permissions()->attach([
            Permission::create(['name' => 'view_students', 'display_name' => 'View Students'])->id,
            Permission::create(['name' => 'view_card_student_list', 'display_name' => 'View Student List Card'])->id,
        ]);
        $clerk = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($clerk)->get(route('students.hub'))->assertOk()->assertDontSee(route('annual-survey.reports.index'), false);
    }

    public function test_hub_switcher_lists_annual_survey_pages_on_an_annual_survey_page(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)->get(route('annual-survey.surveys.index'))
            ->assertOk()
            ->assertSee(route('annual-survey.reports.index'), false)
            ->assertDontSee('/annual-survey/public-exams', false);
    }
}
