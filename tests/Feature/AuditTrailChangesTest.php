<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditTrailChangesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'Platform Admin', 'system_key' => 'platform_admin', 'is_reserved' => true]);
        $this->admin = User::factory()->create(['name' => 'Platform Admin', 'role_id' => $role->id]);
    }

    private function act(callable $work): void
    {
        Route::middleware('web')->delete('/_audit-probe', function () use ($work) {
            $work();

            return 'ok';
        })->name('probe.destroy');

        $this->actingAs($this->admin)->delete('/_audit-probe')->assertOk();
    }

    private function entry(): AuditTrail
    {
        return AuditTrail::with('changes')->sole();
    }

    public function test_a_deleted_record_is_kept_with_its_values(): void
    {
        $department = Department::create(['name' => 'Science', 'employee_type' => 'staff']);

        $this->act(fn () => $department->delete());

        $entry = $this->entry();
        $this->assertSame('deleted', $entry->event);
        $this->assertSame('Deleted Department “Science”', $entry->important_description);
        $this->assertSame('Science', $entry->changes[0]->old_values['name']);
    }

    public function test_a_change_keeps_the_old_and_new_value(): void
    {
        $department = Department::create(['name' => 'Science', 'employee_type' => 'staff']);

        $this->act(fn () => $department->update(['name' => 'Commerce']));

        $change = $this->entry()->changes[0];
        $this->assertSame(['name' => 'Science'], $change->old_values);
        $this->assertSame(['name' => 'Commerce'], $change->new_values);
    }

    public function test_passwords_are_never_stored(): void
    {
        $user = User::factory()->create();

        $this->act(fn () => $user->update(['password' => 'a-new-secret-value']));

        $change = $this->entry()->changes[0];
        $this->assertSame(['password' => '[hidden]'], $change->old_values);
        $this->assertSame(['password' => '[hidden]'], $change->new_values);
    }

    public function test_bulk_queries_are_recorded(): void
    {
        Department::create(['name' => 'Science', 'employee_type' => 'staff']);
        Department::create(['name' => 'Arts', 'employee_type' => 'staff']);

        $this->act(function () {
            Department::where('name', 'Science')->auditedUpdate(['name' => 'Commerce']);
            Department::where('name', 'Arts')->auditedDelete();
        });

        $this->assertDatabaseMissing('departments', ['name' => 'Arts']);
        $this->assertEqualsCanonicalizing(['updated', 'deleted'], $this->entry()->changes->pluck('event')->all());
    }

    public function test_replacing_a_row_with_an_identical_one_is_not_a_change(): void
    {
        $department = Department::create(['name' => 'Science', 'employee_type' => 'staff']);

        $this->act(function () use ($department) {
            $department->delete();
            Department::create(['name' => 'Science', 'employee_type' => 'staff']);
        });

        $this->assertSame(0, AuditTrail::count());
    }

    public function test_rolled_back_changes_are_not_recorded(): void
    {
        $department = Department::create(['name' => 'Science', 'employee_type' => 'staff']);

        $this->act(function () use ($department) {
            try {
                DB::transaction(function () use ($department) {
                    $department->delete();
                    throw new \RuntimeException('stop');
                });
            } catch (\RuntimeException) {
            }
        });

        $this->assertSame(0, AuditTrail::count());
    }

    public function test_the_list_filters_deletions_and_shows_their_details(): void
    {
        $department = Department::create(['name' => 'Science', 'employee_type' => 'staff']);
        AuditTrail::record('Created Notice', 'Created a new Notice.', $this->admin, ['event' => 'created', 'module' => 'Notice']);
        $this->act(fn () => $department->delete());

        $this->get(route('audit-trails.index', ['event' => 'deleted']))
            ->assertOk()
            ->assertSee('Deleted Department “Science”')
            ->assertDontSee('Created a new Notice.');

        $this->get(route('audit-trails.index', ['search' => 'Science', 'module' => 'Department']))
            ->assertOk()
            ->assertSee('Deleted Department “Science”');

        $this->get(route('audit-trails.show', AuditTrail::where('event', 'deleted')->sole()))
            ->assertOk()
            ->assertSee('Science');
    }
}
