<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessListPagesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    private function permission(string $name, string $label, ?int $categoryId = null): Permission
    {
        return Permission::updateOrCreate(['name' => $name], ['display_name' => $label, 'category_id' => $categoryId]);
    }

    public function test_roles_list_shows_counts_and_searches(): void
    {
        $teacher = Role::create(['name' => 'Zed Teacher']);
        $teacher->permissions()->attach([
            $this->permission('zz_one', 'One')->id,
            $this->permission('zz_two', 'Two')->id,
        ]);
        Role::create(['name' => 'Zed Accountant']);
        User::factory()->create(['role_id' => $teacher->id]);

        $response = $this->actingAs($this->admin())->get(route('roles.index', ['search' => 'Zed Teach']));

        $response->assertOk()
            ->assertSee('Zed Teacher')
            ->assertDontSee('Zed Accountant')
            ->assertSee(route('users.index', ['role' => $teacher->id]))
            ->assertSee(route('roles.edit', $teacher->id));
        $this->assertSame(2, (int) $response->viewData('roles')->first()->permissions_count);
        $this->assertSame(1, (int) $response->viewData('roles')->first()->users_count);
    }

    public function test_permissions_list_filters_by_category_and_search(): void
    {
        $category = PermissionCategory::create(['name' => 'Zed Category']);
        $this->permission('zz_inside', 'Inside thing', $category->id);
        $this->permission('zz_loose', 'Loose thing');
        $this->actingAs($this->admin());

        $this->get(route('permissions.index', ['category' => $category->id]))
            ->assertOk()->assertSee('zz_inside')->assertDontSee('zz_loose');

        $this->get(route('permissions.index', ['category' => 'none', 'search' => 'zz_']))
            ->assertSee('zz_loose')->assertDontSee('zz_inside');

        $this->get(route('permissions.index', ['search' => 'Inside thing']))
            ->assertSee('zz_inside')->assertDontSee('zz_loose');
    }

    public function test_permissions_list_keeps_filters_across_pages_and_ignores_bad_values(): void
    {
        foreach (range(1, 21) as $i) {
            $this->permission('zz_many_'.$i, 'Many '.$i);
        }
        $this->actingAs($this->admin());

        $this->get(route('permissions.index', ['search' => 'zz_many_']))
            ->assertSee('search=zz_many_&amp;page=2', false);

        foreach ([['category' => ['1'], 'search' => ['x']], ['category' => '999999']] as $query) {
            $response = $this->get(route('permissions.index', $query))->assertOk();
            $this->assertSame(Permission::count(), $response->viewData('permissions')->total());
        }
    }
}
