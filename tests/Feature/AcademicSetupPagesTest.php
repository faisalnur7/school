<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Group;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicSetupPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_super_admin' => true]);
    }

    private function schoolClass(string $name, bool $active = true, int $order = 1): SchoolClass
    {
        return SchoolClass::create(['name_en' => $name, 'name_bn' => $name.' bn', 'order' => $order, 'status' => $active]);
    }

    public function test_list_pages_use_the_compact_layout_with_tabs_and_counts(): void
    {
        AcademicSession::create(['name_en' => '2027', 'name_bn' => '২০২৭', 'status' => 1]);
        AcademicSession::create(['name_en' => '2024', 'name_bn' => '২০২৪', 'status' => 0]);
        $class = $this->schoolClass('Six');
        Section::create(['school_class_id' => $class->id, 'name_en' => 'Rose', 'name_bn' => 'গোলাপ']);
        Group::create(['name_en' => 'Science', 'name_bn' => 'বিজ্ঞান', 'status' => 1]);

        foreach (['sessions.index', 'classes.index', 'sections.index', 'groups.index'] as $route) {
            $this->actingAs($this->admin)->get(route($route))
                ->assertOk()
                ->assertSee('ds-crumb', false)
                ->assertSee('ds-tabs', false)
                ->assertSee('ds-table--compact', false)
                ->assertDontSee('table-hover', false)
                ->assertDontSee('btn btn-primary btn-sm', false);
        }
    }

    public function test_status_tabs_filter_the_list_and_count_each_tab(): void
    {
        AcademicSession::create(['name_en' => '2027', 'name_bn' => '২০২৭', 'status' => 1]);
        AcademicSession::create(['name_en' => '2024', 'name_bn' => '২০২৪', 'status' => 0]);

        $this->actingAs($this->admin)->get(route('sessions.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('2024')
            ->assertDontSee('2027', false);

        $this->actingAs($this->admin)->get(route('sessions.index', ['status' => 'bogus']))
            ->assertOk()
            ->assertSee('2024')
            ->assertSee('2027');
    }

    public function test_classes_list_shows_the_section_names_of_each_class(): void
    {
        $class = $this->schoolClass('Seven');
        $other = $this->schoolClass('Eight', true, 2);
        Section::create(['school_class_id' => $class->id, 'name_en' => 'Rosewood', 'name_bn' => 'ক']);
        Section::create(['school_class_id' => $class->id, 'name_en' => 'Lilypad', 'name_bn' => 'খ']);
        Section::create(['school_class_id' => $other->id, 'name_en' => 'Tulipfield', 'name_bn' => 'গ']);

        $response = $this->actingAs($this->admin)->get(route('classes.index'))
            ->assertOk()
            ->assertSee('Rosewood')
            ->assertSee('Lilypad')
            ->assertSee('Tulipfield')
            ->assertSee(e(route('sections.index', ['school_class_id' => $class->id, 'search' => 'Rosewood'])), false);

        // Names come out in alphabetical order inside the class's own row.
        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'Rosewood'), strpos($html, 'Lilypad'));
    }

    public function test_sections_list_filters_by_class_and_search(): void
    {
        $six = $this->schoolClass('Six', true, 1);
        $seven = $this->schoolClass('Seven', true, 2);
        Section::create(['school_class_id' => $six->id, 'name_en' => 'Rosewood', 'name_bn' => 'ক']);
        Section::create(['school_class_id' => $seven->id, 'name_en' => 'Tulipfield', 'name_bn' => 'খ']);

        $this->actingAs($this->admin)->get(route('sections.index', ['school_class_id' => $six->id]))
            ->assertOk()->assertSee('Rosewood')->assertDontSee('Tulipfield');

        $this->actingAs($this->admin)->get(route('sections.index', ['search' => 'tulip']))
            ->assertOk()->assertSee('Tulipfield')->assertDontSee('Rosewood');

        $this->actingAs($this->admin)->get(route('sections.index', ['search' => 'nothing-here']))
            ->assertOk()->assertSee('No sections match these filters.');
    }

    public function test_create_and_edit_forms_use_the_compact_layout_and_keep_field_names(): void
    {
        $session = AcademicSession::create(['name_en' => '2027', 'name_bn' => '২০২৭', 'status' => 1]);
        $class = $this->schoolClass('Six');
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'Rose', 'name_bn' => 'গোলাপ']);
        $group = Group::create(['name_en' => 'Science', 'name_bn' => 'বিজ্ঞান', 'status' => 1]);

        $pages = [
            [route('sessions.create'), ['name="name_en"', 'name="name_bn"']],
            [route('sessions.edit', $session->id), ['name="name_en"', 'name="name_bn"', 'name="status"']],
            [route('classes.create'), ['name="name_en"', 'name="name_bn"', 'name="order"', 'name="status"']],
            [route('classes.edit', $class->id), ['name="name_en"', 'name="order"', 'name="status"']],
            [route('sections.create'), ['name="school_class_id"', 'name="name_en"', 'name="shift_id"', 'name="version_id"']],
            [route('sections.edit', $section->id), ['name="school_class_id"', 'name="name_en"', 'name="shift_id"', 'name="version_id"']],
            [route('groups.create'), ['name="name_en"', 'name="name_bn"']],
            [route('groups.edit', $group->id), ['name="name_en"', 'name="status"']],
        ];

        foreach ($pages as [$url, $fields]) {
            $response = $this->actingAs($this->admin)->get($url)
                ->assertOk()
                ->assertSee('ds-crumb', false)
                ->assertSee('ds-form-grid', false)
                ->assertDontSee('bg-gradient-primary', false);
            foreach ($fields as $field) {
                $response->assertSee($field, false);
            }
        }
    }

    public function test_forms_still_save_what_they_did_before(): void
    {
        // Sessions: edit with the box unticked switches it off, as before.
        $session = AcademicSession::create(['name_en' => '2027', 'name_bn' => '২০২৭', 'status' => 1]);
        $this->actingAs($this->admin)->post(route('sessions.update', $session->id), ['name_en' => '2027', 'name_bn' => '২০২৭'])
            ->assertRedirect(route('sessions.index'));
        $this->assertFalse((bool) $session->fresh()->status);

        // Classes: create with the box ticked, then edit with it unticked.
        $this->actingAs($this->admin)->post(route('classes.store'), ['name_en' => 'Eight', 'name_bn' => 'অষ্টম', 'order' => 8, 'status' => 1])
            ->assertRedirect(route('classes.index'));
        $class = SchoolClass::where('name_en', 'Eight')->firstOrFail();
        $this->assertTrue((bool) $class->status);
        $this->actingAs($this->admin)->post(route('classes.update', $class->id), ['name_en' => 'Eight', 'name_bn' => 'অষ্টম', 'order' => 9])
            ->assertRedirect(route('classes.index'));
        $this->assertFalse((bool) $class->fresh()->status);
        $this->assertSame(9, (int) $class->fresh()->order);

        // Groups
        $this->actingAs($this->admin)->post(route('groups.store'), ['name_en' => 'Arts', 'name_bn' => 'কলা'])
            ->assertRedirect(route('groups.index'));
        $this->assertTrue((bool) Group::where('name_en', 'Arts')->value('status'));

        // Sections
        $this->actingAs($this->admin)->post(route('sections.store'), ['school_class_id' => $class->id, 'name_en' => 'Z', 'name_bn' => 'জ'])
            ->assertRedirect(route('sections.index'));
        $this->assertDatabaseHas('sections', ['school_class_id' => $class->id, 'name_en' => 'Z']);
    }

    public function test_section_edit_keeps_an_inactive_class_selectable(): void
    {
        $inactive = $this->schoolClass('Archive', false);
        $section = Section::create(['school_class_id' => $inactive->id, 'name_en' => 'Old', 'name_bn' => 'পুরনো']);

        $this->actingAs($this->admin)->get(route('sections.edit', $section->id))
            ->assertOk()
            ->assertSee('<option value="'.$inactive->id.'" selected>Archive</option>', false);
    }

    public function test_row_status_switch_still_posts_to_the_toggle_route(): void
    {
        $group = Group::create(['name_en' => 'Science', 'name_bn' => 'বিজ্ঞান', 'status' => 1]);

        $this->actingAs($this->admin)->get(route('groups.index'))
            ->assertOk()
            ->assertSee(route('groups.toggle-status', $group->id), false)
            ->assertSee('custom-switch', false);
    }
}
