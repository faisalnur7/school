<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Models\Fee;
use App\Models\FeeSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDetailTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_detail_renders_all_profile_sections_as_tabs(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $student = Student::create(['full_name_en' => 'Tabbed Student']);
        $feeSet = FeeSet::create(['name' => 'Tuition Fee']);
        Fee::create([
            'student_id' => $student->id,
            'fee_set_id' => $feeSet->id,
            'amount' => 2080,
            'due_date' => '2026-01-31',
            'status' => 'pending',
        ]);

        $this->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSee('data-student-tab="basic"', false)
            ->assertSee('data-student-tab="academic"', false)
            ->assertSee('data-student-tab="fees"', false)
            ->assertSee('data-student-tab="transport"', false)
            ->assertSee('data-student-tab="inventory"', false)
            ->assertSee('student-profile-tab-content', false)
            ->assertSee('student-profile-fee-tabs', false)
            ->assertSee('ds-stat-chips', false)
            ->assertSee('ds-tab', false)
            ->assertDontSee('student-profile-panel-header', false);
    }

    public function test_fee_transport_and_inventory_tabs_can_be_filtered_by_session(): void
    {
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $student = Student::create(['full_name_en' => 'Session Student']);
        $s2026 = \App\Models\AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $s2027 = \App\Models\AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $set26 = FeeSet::create(['name' => 'Fee Set Old', 'academic_session_id' => $s2026->id]);
        $set27 = FeeSet::create(['name' => 'Fee Set New', 'academic_session_id' => $s2027->id]);
        foreach ([$set26, $set27] as $set) {
            Fee::create(['student_id' => $student->id, 'fee_set_id' => $set->id, 'amount' => 100, 'due_date' => '2026-01-31', 'status' => 'pending']);
        }

        $this->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('data-session-switch', false)
            ->assertSee('Fee Set Old')
            ->assertSee('Fee Set New');

        $this->get(route('students.show', ['id' => $student->id, 'session' => $s2027->id]))
            ->assertOk()
            ->assertSee('Fee Set New')
            ->assertDontSee('Fee Set Old');
    }
}
