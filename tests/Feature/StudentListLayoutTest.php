<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentListLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    private function student(string $name, int $status): Student
    {
        return Student::create([
            'full_name_en' => $name,
            'full_name_bn' => $name,
            'student_cid' => (string) random_int(100000, 999999),
            'gender' => 1,
            'status' => $status,
        ]);
    }

    public function test_student_list_uses_the_compact_layout(): void
    {
        $this->student('Active Anwar', 1);

        $this->actingAs($this->admin())->get(route('students.index'))
            ->assertOk()
            ->assertSee('ds-crumb', false)
            ->assertSee('ds-tabs', false)
            ->assertSee('ds-toolbar', false)
            ->assertSee('ds-table--compact', false)
            ->assertSee('Active Anwar')
            ->assertDontSee('students-toolbar', false)
            ->assertDontSee('students-table', false)
            // The filter fields and the PDF dialog are all still there.
            ->assertSee('name="search"', false)
            ->assertSee('name="academic_session_id"', false)
            ->assertSee('name="school_class_id"', false)
            ->assertSee('name="section_id"', false)
            ->assertSee('name="per_page"', false)
            // Every filter is always on the page: no "More filters" panel.
            ->assertSee('name="group_id"', false)
            ->assertSee('name="gender"', false)
            ->assertSee('name="religion"', false)
            ->assertDontSee('id="filterCollapse"', false)
            ->assertDontSee('data-students-filters-toggle', false)
            ->assertDontSee('More filters')
            ->assertSee('id="studentsPdfModal"', false);
    }

    public function test_search_box_also_finds_students_by_phone_number(): void
    {
        $byFather = $this->student('Phone Father Kid', 1);
        $byFather->update(['father_phone' => '01711111111']);
        $byGuardian = $this->student('Phone Guardian Kid', 1);
        $byGuardian->update(['guardian_phone' => '01822222222']);
        $this->student('Unrelated Kid', 1)->update(['father_phone' => '01933333333']);

        $this->actingAs($this->admin())->get(route('students.index', ['search' => '1711111']))
            ->assertOk()->assertSee('Phone Father Kid')->assertDontSee('Phone Guardian Kid')->assertDontSee('Unrelated Kid');

        $this->actingAs($this->admin())->get(route('students.index', ['search' => '0182222']))
            ->assertOk()->assertSee('Phone Guardian Kid')->assertDontSee('Phone Father Kid');

        $this->actingAs($this->admin())->get(route('students.index'))
            ->assertOk()->assertSee('phone number', false);
    }

    public function test_active_and_inactive_tabs_split_the_list_and_count_each(): void
    {
        $this->student('Zed Active', 1);
        $this->student('Yara Active', 1);
        $this->student('Quin Inactive', 0);

        $this->actingAs($this->admin())->get(route('students.index'))
            ->assertOk()
            ->assertSee('Zed Active')
            ->assertDontSee('Quin Inactive')
            ->assertSeeInOrder(['Active', '<span class="ds-tab__count">2</span>', 'Inactive', '<span class="ds-tab__count">1</span>'], false);

        $this->actingAs($this->admin())->get(route('students.index', ['status' => 0]))
            ->assertOk()
            ->assertSee('Quin Inactive')
            ->assertDontSee('Zed Active');
    }
}
