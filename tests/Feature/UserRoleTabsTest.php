<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_page_filters_by_role_status_and_search(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $teacher = Role::create(['name' => 'Teacher']);
        $student = Role::create(['name' => 'Student']);
        User::factory()->create(['name' => 'Tahmina Teacher', 'email' => 'tahmina@example.test', 'role_id' => $teacher->id]);
        User::factory()->create(['name' => 'Sohel Student', 'email' => 'sohel@example.test', 'role_id' => $student->id, 'is_active' => false]);
        $this->actingAs($admin);

        $this->get(route('users.index', ['role' => $teacher->id]))
            ->assertOk()->assertSee('Tahmina Teacher')->assertDontSee('Sohel Student')
            ->assertSee('role='.$teacher->id.'&amp;status=inactive', false);

        $this->get(route('users.index', ['search' => 'tahmina@']))
            ->assertSee('Tahmina Teacher')->assertDontSee('Sohel Student')
            ->assertSee('search=tahmina', false);

        $this->get(route('users.index', ['status' => 'inactive']))
            ->assertSee('Sohel Student')->assertDontSee('Tahmina Teacher');
    }

    public function test_make_super_admin_is_a_confirmed_row_action_for_super_admins_only(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $user = User::factory()->create();
        $already = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertSee(route('users.make-super-admin', $user->id))
            ->assertDontSee(route('users.make-super-admin', $already->id))
            ->assertSee('data-confirm="Make '.e($user->name).' a Super Admin?"', false);

        $viewerRole = Role::create(['name' => 'Viewer']);
        $viewerRole->permissions()->attach(Permission::firstOrCreate(['name' => 'view_users'], ['display_name' => 'View users'])->id);
        $viewer = User::factory()->create(['role_id' => $viewerRole->id]);

        $this->actingAs($viewer)->get(route('users.index'))
            ->assertOk()->assertDontSee(route('users.make-super-admin', $user->id));
    }

    public function test_users_without_a_role_can_be_listed(): void
    {
        $admin = User::factory()->create(['name' => 'Ayesha Admin', 'is_super_admin' => true, 'role_id' => Role::create(['name' => 'Admin'])->id]);
        User::factory()->create(['name' => 'Tahmina Teacher', 'role_id' => Role::create(['name' => 'Teacher'])->id]);
        User::factory()->create(['name' => 'Nobody Norole']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertSee(route('users.index', ['role' => 'none']), false)
            ->assertSee('value="none"', false);

        $response = $this->actingAs($admin)->get(route('users.index', ['role' => 'none']))
            ->assertOk()->assertSee('Nobody Norole')->assertDontSee('Tahmina Teacher');
        $this->assertSame([null], $response->viewData('users')->pluck('role_id')->unique()->values()->all());
    }

    public function test_roles_can_be_changed_for_several_users_at_once(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $teacher = Role::create(['name' => 'Teacher']);
        $reserved = $this->superAdminRole();
        $one = User::factory()->create();
        $two = User::factory()->create();
        $untouched = User::factory()->create();
        $protected = User::factory()->create(['role_id' => $reserved->id]);
        $from = route('users.index', ['role' => 'none']);

        $this->actingAs($admin)->get(route('users.index'))
            ->assertSee(route('users.bulk-role'), false)
            ->assertSee('<option value="'.$teacher->id.'">Teacher</option>', false)
            ->assertSee('name="user_ids[]" value="'.$one->id.'"', false)
            ->assertDontSee('name="user_ids[]" value="'.$admin->id.'"', false)
            ->assertDontSee('name="user_ids[]" value="'.$protected->id.'"', false);

        $this->actingAs($admin)->from($from)
            ->post(route('users.bulk-role'), ['role_id' => $teacher->id, 'user_ids' => [$one->id, $two->id, $admin->id, $protected->id]])
            ->assertRedirect($from)
            ->assertSessionHas('success');

        $this->assertSame($teacher->id, $one->fresh()->role_id);
        $this->assertSame($teacher->id, $two->fresh()->role_id);
        $this->assertNull($untouched->fresh()->role_id);
        $this->assertNull($admin->fresh()->role_id);
        $this->assertSame($reserved->id, $protected->fresh()->role_id);
    }

    public function test_bulk_role_change_refuses_reserved_roles_and_viewers(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $reserved = $this->superAdminRole();
        $target = User::factory()->create();

        $this->actingAs($admin)->post(route('users.bulk-role'), ['role_id' => $reserved->id, 'user_ids' => [$target->id]])
            ->assertSessionHasErrors('role_id');
        $this->actingAs($admin)->post(route('users.bulk-role'), ['role_id' => Role::create(['name' => 'Teacher'])->id])
            ->assertSessionHasErrors('user_ids');

        $viewer = User::factory()->create();
        $this->actingAs($viewer)->post(route('users.bulk-role'), ['role_id' => $reserved->id, 'user_ids' => [$target->id]])
            ->assertForbidden();

        $this->assertNull($target->fresh()->role_id);
    }

    public function test_bad_query_values_fall_back_to_all_users(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        User::factory()->create(['name' => 'Tahmina Teacher']);
        User::factory()->create(['name' => 'Sohel Student', 'is_active' => false]);

        foreach ([['role' => 'make-super-admin'], ['role' => ['1'], 'search' => ['x'], 'status' => ['y']]] as $query) {
            $this->actingAs($admin)->get(route('users.index', $query))
                ->assertOk()->assertSee('Tahmina Teacher')->assertSee('Sohel Student');
        }
    }

    public function test_super_admin_can_promote_a_user_from_the_row_menu(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $user = User::factory()->create(['is_super_admin' => false]);

        $from = route('users.index', ['search' => 'a', 'page' => 2]);

        $response = $this->actingAs($admin)->from($from)->post(route('users.make-super-admin', $user->id));

        $response->assertRedirect($from);
        $this->assertTrue($user->fresh()->is_super_admin);
    }

    public function test_non_super_admin_cannot_promote_a_user(): void
    {
        $admin = User::factory()->create(['is_super_admin' => false]);
        $user = User::factory()->create(['is_super_admin' => false]);

        $this->actingAs($admin)
            ->post(route('users.make-super-admin', $user->id))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->is_super_admin);
    }

    private function platformAdmin(): User
    {
        $role = Role::create(['name' => 'Platform Admin', 'system_key' => 'platform_admin', 'is_reserved' => true]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function superAdminRole(): Role
    {
        return Role::create(['name' => 'Super Admin', 'system_key' => 'super_admin', 'is_reserved' => true]);
    }

    public function test_platform_admin_can_withdraw_super_admin_flag_and_role(): void
    {
        $platform = $this->platformAdmin();
        $superRole = $this->superAdminRole();
        $user = User::factory()->create(['is_super_admin' => true, 'role_id' => $superRole->id]);

        $this->actingAs($platform)->get(route('users.index'))
            ->assertOk()
            ->assertSee('Withdraw Super Admin')
            ->assertSee(route('users.revoke-super-admin', $user->id));

        $this->actingAs(User::factory()->create(['is_super_admin' => true]))->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('Withdraw Super Admin');

        $this->actingAs($platform)
            ->from(route('users.index'))
            ->post(route('users.revoke-super-admin', $user->id))
            ->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertFalse($user->is_super_admin);
        $this->assertNull($user->role_id);
    }

    public function test_super_admin_cannot_withdraw_super_admin(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $user = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)
            ->post(route('users.revoke-super-admin', $user->id))
            ->assertForbidden();

        $this->assertTrue($user->fresh()->is_super_admin);
    }

    public function test_platform_admin_can_change_role_of_super_admin_role_user(): void
    {
        $platform = $this->platformAdmin();
        $superRole = $this->superAdminRole();
        $teacher = Role::create(['name' => 'Teacher']);
        $user = User::factory()->create(['role_id' => $superRole->id]);

        $this->actingAs($platform)->get(route('users.edit', $user->id))
            ->assertOk()
            ->assertSee('Super Admin');

        $this->actingAs($platform)->post(route('users.update', $user->id), [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $teacher->id,
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertSame($teacher->id, $user->fresh()->role_id);

        $this->actingAs($platform)->post(route('users.update', $user->id), [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $superRole->id,
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertSame($superRole->id, $user->fresh()->role_id);
    }

    public function test_non_platform_admin_cannot_manage_super_admin_role_user_or_assign_that_role(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $superRole = $this->superAdminRole();
        $target = User::factory()->create(['role_id' => $superRole->id]);
        $other = User::factory()->create();

        $this->actingAs($admin)->get(route('users.edit', $target->id))->assertNotFound();
        $this->actingAs($admin)->post(route('users.toggle-status', $target->id))->assertNotFound();

        $this->actingAs($admin)->post(route('users.update', $other->id), [
            'name' => $other->name,
            'email' => $other->email,
            'role_id' => $superRole->id,
        ])->assertSessionHasErrors('role_id');
    }

    public function test_platform_admin_accounts_remain_unmanageable_from_users_page(): void
    {
        $platform = $this->platformAdmin();
        $otherPlatform = User::factory()->create(['role_id' => $platform->role_id]);

        $this->actingAs($platform)->get(route('users.edit', $otherPlatform->id))->assertNotFound();
        $this->actingAs($platform)->post(route('users.revoke-super-admin', $otherPlatform->id))->assertNotFound();
    }
}
