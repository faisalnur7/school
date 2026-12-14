<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessFormPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
    }

    public function test_permission_forms_have_their_fields(): void
    {
        $category = PermissionCategory::create(['name' => 'Zed Category']);

        $create = $this->get(route('permissions.create'))->assertOk()->assertSee('Zed Category');
        foreach (['name="name"', 'name="display_name"', 'name="category_id"', 'name="description"'] as $field) {
            $create->assertSee($field, false);
        }

        $permission = Permission::create(['name' => 'zz_edit', 'display_name' => 'Zed Edit', 'category_id' => $category->id, 'description' => 'Zed words']);

        $this->get(route('permissions.edit', $permission->id))
            ->assertOk()
            ->assertSee('value="zz_edit"', false)
            ->assertSee('value="Zed Edit"', false)
            ->assertSee('Zed words');
    }

    public function test_role_forms_have_a_save_button_in_the_header(): void
    {
        $role = Role::create(['name' => 'Zed Role', 'description' => 'Zed words']);

        $this->get(route('roles.create'))
            ->assertOk()
            ->assertSeeInOrder(['Save role', 'name="name"', 'permission-card-grid'], false);

        $this->get(route('roles.edit', $role->id))
            ->assertOk()
            ->assertSeeInOrder(['Save changes', 'value="Zed Role"', 'value="Zed words"', 'permission-card-grid'], false);
    }

    public function test_user_forms_show_their_fields_and_errors(): void
    {
        $user = User::factory()->create(['name' => 'Tahmina Teacher', 'email' => 'tahmina@example.test']);

        $this->get(route('users.create'))
            ->assertOk()
            ->assertSee('Save user')
            ->assertSee('id="userImageDropzone"', false)
            ->assertSee('id="userPhotoCrop"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="login_verification_enabled"', false);

        $this->get(route('users.edit', $user->id))
            ->assertOk()
            ->assertSee('Save changes')
            ->assertSee('value="tahmina@example.test"', false)
            ->assertSee('Leave blank to keep the current password');

        $this->from(route('users.create'))
            ->followingRedirects()
            ->post(route('users.store'), [])
            ->assertSee('Please check the form.')
            ->assertSee('ds-field__error', false);
    }

    public function test_permission_popup_merges_card_view_rows_and_offers_row_and_column_ticks(): void
    {
        $category = PermissionCategory::create(['name' => 'Zed Rooms']);
        $ids = [];
        foreach (['view_classrooms', 'view_card_class_rooms', 'view_routines', 'view_card_class_routine'] as $name) {
            $ids[] = Permission::updateOrCreate(['name' => $name], ['display_name' => $name, 'category_id' => $category->id])->id;
        }

        $response = $this->get(route('roles.create'))->assertOk()
            ->assertSee('data-perm-row', false)
            ->assertSee('data-perm-col="view"', false)
            ->assertSee('data-perm-count', false);

        $section = collect($response->viewData('permissionSections'))->firstWhere('name', 'Zed Rooms');
        $this->assertSame(['Classrooms', 'Routines'], array_column($section['rows'], 'label'));
        $this->assertNotNull($section['rows'][0]['cells']['card']);
        $this->assertNotNull($section['rows'][0]['cells']['view']);
        foreach ($ids as $id) {
            $response->assertSee('id="perm_'.$id.'"', false);
        }
    }
}
