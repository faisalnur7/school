<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use App\Services\StudentStrengthReport;
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Repeater is set by promotion (kept back in the same class), never by hand on the student form. */
class RepeaterFromPromotionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private AcademicSession $lastYear;
    private AcademicSession $thisYear;
    private SchoolClass $six;
    private SchoolClass $seven;
    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BanbeisLookupSeeder::class);
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->lastYear = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $this->thisYear = AcademicSession::create(['name_en' => '2027', 'name_bn' => '2027', 'status' => 1]);
        $this->six = SchoolClass::create(['name_en' => 'Six', 'name_bn' => 'Six', 'status' => 1]);
        $this->seven = SchoolClass::create(['name_en' => 'Seven', 'name_bn' => 'Seven', 'status' => 1]);
        $this->section = Section::create(['school_class_id' => $this->six->id, 'name_en' => 'A', 'name_bn' => 'A']);
    }

    private function enrol(Student $student, AcademicSession $session, SchoolClass $class, array $extra = []): StudentAcademicInformation
    {
        return StudentAcademicInformation::create(array_merge([
            'student_id' => $student->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $this->section->id,
            'roll' => '1',
            'academic_status' => 'active',
            'promotion_status' => 'promoted',
            'is_current' => true,
        ], $extra));
    }

    private function student(): Student
    {
        return Student::create(['full_name_en' => 'Karim', 'student_cid' => 'STD-' . uniqid(), 'gender' => 1, 'religion' => 1, 'status' => 1]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name_en' => 'New Student',
            'gender' => 1,
            'religion' => 1,
            'father_name' => 'Test Father',
            'mother_name' => 'Test Mother',
            'disable' => 0,
            'academic_session_id' => $this->thisYear->id,
            'school_class_id' => $this->six->id,
            'section_id' => $this->section->id,
        ], $overrides);
    }

    public function test_suggests_repeater_when_previous_enrolment_same_class(): void
    {
        $student = $this->student();
        $previous = $this->enrol($student, $this->lastYear, $this->six);

        $this->assertTrue(StudentAcademicInformation::suggestRepeater($student->id, $this->thisYear->id, $this->six->id, $previous->id));
        $this->assertFalse(StudentAcademicInformation::suggestRepeater($student->id, $this->thisYear->id, $this->seven->id, $previous->id));
        // Without the link, the enrolment in the session before is used.
        $this->assertTrue(StudentAcademicInformation::suggestRepeater($student->id, $this->thisYear->id, $this->six->id));
        $this->assertTrue(StudentAcademicInformation::suggestRepeater($student->id, $this->thisYear->id, $this->seven->id, null, 'retained'));
        $this->assertFalse(StudentAcademicInformation::suggestRepeater($this->student()->id, $this->thisYear->id, $this->six->id));
    }

    public function test_the_student_form_cannot_set_repeater(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['is_repeater' => 1]))->assertSessionHasNoErrors();
        $enrolment = StudentAcademicInformation::firstOrFail();
        $this->assertFalse($enrolment->is_repeater, 'A new student with no earlier enrolment is not a repeater');

        // Promotion marked them as a repeater; saving the form must not undo it.
        $enrolment->update(['is_repeater' => true]);
        $student = Student::firstOrFail();
        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['is_repeater' => 0, 'student_cid' => $student->student_cid]))
            ->assertSessionHasNoErrors();
        $this->assertTrue($enrolment->fresh()->is_repeater);
    }

    public function test_a_student_added_by_hand_is_a_new_admission(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['promotion_status' => 'transfer_in']))
            ->assertSessionHasNoErrors();

        $this->assertSame('new_admission', StudentAcademicInformation::firstOrFail()->promotion_status);
    }

    public function test_the_form_has_no_this_years_record_section(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload())->assertSessionHasNoErrors();
        $student = Student::firstOrFail();

        foreach ([route('students.create'), route('students.edit', $student->id)] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk()
                ->assertDontSee("This year's record")
                ->assertDontSee('name="promotion_status"', false)
                ->assertDontSee('name="is_repeater"', false)
                ->assertDontSee('name="is_stipend_holder"', false)
                ->assertDontSee('name="result_gpa"', false)
                ->assertDontSee('name="result_status"', false);
        }

        $this->actingAs($this->admin)->get(route('students.show', $student->id))->assertOk()
            ->assertDontSee('Stipend holder')
            ->assertDontSee('GPA');
    }

    public function test_stipend_and_result_columns_are_dropped(): void
    {
        foreach (['is_stipend_holder', 'stipend_programme_id', 'result_gpa', 'result_status'] as $column) {
            $this->assertFalse(Schema::hasColumn('student_academic_information', $column), $column);
        }
        $this->assertTrue(Schema::hasColumn('student_academic_information', 'is_repeater'));
        $this->assertFalse(Schema::hasTable('stipend_programmes'));
    }
}
