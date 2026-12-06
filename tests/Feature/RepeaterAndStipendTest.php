<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StipendProgramme;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use App\Services\StudentStrengthReport;
use Database\Seeders\BanbeisLookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepeaterAndStipendTest extends TestCase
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

    public function test_user_can_untick_or_tick_repeater_on_the_form(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['is_repeater' => 1]))->assertSessionHasNoErrors();
        $this->assertTrue(StudentAcademicInformation::firstOrFail()->is_repeater);

        $student = Student::firstOrFail();
        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['is_repeater' => 0, 'student_cid' => $student->student_cid]))
            ->assertSessionHasNoErrors();
        $this->assertFalse(StudentAcademicInformation::firstOrFail()->is_repeater);
    }

    public function test_stipend_programme_required_and_cleared(): void
    {
        $hsp = StipendProgramme::where('name', 'Harmonized Stipend Programme')->value('id');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['is_stipend_holder' => 1]))
            ->assertSessionHasErrors('stipend_programme_id');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['is_stipend_holder' => 1, 'stipend_programme_id' => $hsp]))
            ->assertSessionHasNoErrors();
        $enrolment = StudentAcademicInformation::firstOrFail();
        $this->assertTrue($enrolment->is_stipend_holder);
        $this->assertSame($hsp, $enrolment->stipend_programme_id);

        $student = Student::firstOrFail();
        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['is_stipend_holder' => 0, 'stipend_programme_id' => $hsp, 'student_cid' => $student->student_cid]))
            ->assertSessionHasNoErrors();
        $this->assertFalse($enrolment->fresh()->is_stipend_holder);
        $this->assertNull($enrolment->fresh()->stipend_programme_id);
    }

    public function test_result_fields_are_validated_and_saved(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['result_gpa' => '5.50']))
            ->assertSessionHasErrors('result_gpa');
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['result_status' => 'promoted']))
            ->assertSessionHasErrors('result_status');

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['result_gpa' => '4.25', 'result_status' => 'passed']))
            ->assertSessionHasNoErrors();
        $enrolment = StudentAcademicInformation::firstOrFail();
        $this->assertSame('4.25', (string) $enrolment->result_gpa);
        $this->assertSame('passed', $enrolment->result_status);
    }

    public function test_transfer_in_is_saved_and_counted_as_fresh(): void
    {
        $this->assertContains('transfer_in', StudentAcademicInformation::PROMOTION_STATUSES);

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['promotion_status' => 'transfer_in']))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['promotion_status' => 'promoted']))
            ->assertSessionHasErrors('promotion_status');

        $this->assertSame('transfer_in', StudentAcademicInformation::firstOrFail()->promotion_status);

        $report = app(StudentStrengthReport::class)->build($this->thisYear, now()->addDay());
        $this->assertSame(1, $report['rows']->firstWhere('class_id', $this->six->id)['fresh']);
    }
}
