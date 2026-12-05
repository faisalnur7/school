<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PermissionQueryCountTest extends TestCase
{
    use RefreshDatabase;

    private function roleUser(string ...$permissions): User
    {
        return $this->grantPermissions(User::factory()->create(['is_super_admin' => false]), ...$permissions);
    }

    public function test_permission_checks_answer_like_before(): void
    {
        $user = $this->roleUser('view_students', 'view_dashboard');

        $this->assertTrue($user->hasPermission('view_students'));
        $this->assertTrue($user->hasPermission(' VIEW_STUDENTS '));
        $this->assertFalse($user->hasPermission('view_accounts'));
        $this->assertTrue($user->hasAnyPermission(['view_accounts', 'view_dashboard']));
        $this->assertFalse($user->hasAnyPermission(['view_accounts', 'manage_fees']));
        $this->assertFalse($user->hasAnyPermission([]));
        $this->assertFalse($user->hasAnyPermission(['', '  ']));
    }

    public function test_user_without_role_has_no_permissions(): void
    {
        $user = User::factory()->create(['is_super_admin' => false, 'role_id' => null]);

        $this->assertFalse($user->hasPermission('view_students'));
        $this->assertFalse($user->hasAnyPermission(['view_students']));
    }

    public function test_permissions_load_once_per_user_object(): void
    {
        $user = $this->roleUser('view_students');
        $user->hasPermission('view_students'); // loads the list (and the role, for the platform-admin check)

        DB::enableQueryLog();
        foreach (range(1, 200) as $i) {
            $user->hasPermission('perm_' . $i);
            $user->hasAnyPermission(['perm_' . $i, 'other_' . $i]);
        }

        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_changing_role_or_refreshing_reloads_permissions(): void
    {
        $user = $this->roleUser('view_students');
        $this->assertFalse($user->hasPermission('view_accounts'));

        // Another role, assigned on the same object.
        $other = Role::create(['name' => 'Accounts']);
        $other->permissions()->attach(Permission::firstOrCreate(['name' => 'view_accounts'], ['display_name' => 'view_accounts'])->id);
        $user->role_id = $other->id;
        $user->unsetRelation('role');
        $this->assertTrue($user->hasPermission('view_accounts'));
        $this->assertFalse($user->hasPermission('view_students'));

        // Same role, new permission: refresh() picks it up.
        $this->grantPermissions($user, 'view_fees');
        $this->assertTrue($user->hasPermission('view_fees'));
    }

    public function test_admin_page_for_role_user_does_not_query_per_route(): void
    {
        $user = $this->roleUser('view_dashboard', 'view_students', 'view_academics', 'view_accounts');

        DB::enableQueryLog();
        $this->actingAs($user)->get('/students')->assertOk();
        $permissionQueries = collect(DB::getQueryLog())
            ->filter(fn ($q) => str_contains($q['query'], 'permissions'))
            ->count();

        // Before this fix the header search alone ran one query per route (hundreds).
        $this->assertLessThanOrEqual(3, $permissionQueries);
    }
}
