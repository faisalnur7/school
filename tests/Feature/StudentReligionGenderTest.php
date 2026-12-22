<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionExam;
use App\Models\AdmissionExamClassSetting;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\SubjectClassAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentReligionGenderTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Class 1', 'name_bn' => 'Class 1', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A']);

        return array_merge([
            'full_name_en' => 'Test Student',
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'gender' => Student::MALE,
            'religion' => Student::ISLAM,
            'father_name' => 'Test Father',
            'mother_name' => 'Test Mother',
            'disable' => 0,
        ], $overrides);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    public function test_student_can_be_saved_with_religion_others(): void
    {
        $this->actingAs($this->admin())->post(route('students.store'), $this->payload(['religion' => Student::OTHERS]))
            ->assertSessionHasNoErrors();

        $this->assertSame(Student::OTHERS, (int) Student::firstOrFail()->religion);
        $this->assertSame('Others', Student::RELIGIONS[Student::OTHERS]);
    }

    public function test_gender_is_required_and_only_male_or_female(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('students.store'), $this->payload(['gender' => null]))
            ->assertSessionHasErrors('gender');
        $this->actingAs($admin)->post(route('students.store'), $this->payload(['gender' => 3]))
            ->assertSessionHasErrors('gender');
        $this->assertSame(0, Student::count());
    }

    public function test_religion_others_matches_only_all_religion_subjects(): void
    {
        $islamOnly = new SubjectClassAssignment(['gender' => 'all', 'religion' => 'islam']);
        $everyone = new SubjectClassAssignment(['gender' => 'all', 'religion' => 'all']);

        $this->assertFalse($islamOnly->appliesToStudent(Student::MALE, Student::OTHERS));
        $this->assertTrue($everyone->appliesToStudent(Student::MALE, Student::OTHERS));
        $this->assertSame(Student::OTHERS, Student::religionIdFromToken('others'));
    }

    public function test_admission_accepts_religion_others(): void
    {
        $session = AcademicSession::create(['name_bn' => '2026', 'name_en' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_bn' => 'One', 'name_en' => 'Class One', 'status' => 1]);
        $exam = AdmissionExam::create(['name' => 'Admission Test 2026', 'academic_session_id' => $session->id, 'exam_date' => '2026-12-01', 'form_fee' => 500, 'status' => true]);
        AdmissionExamClassSetting::create(['admission_exam_id' => $exam->id, 'school_class_id' => $class->id, 'pass_mark' => 40]);

        $this->post(route('public.admission.store'), [
            'school_class_id' => $class->id,
            'full_name_en' => 'Applicant One',
            'gender' => 2,
            'religion' => Student::OTHERS,
            'father_name' => 'Parent One',
            'mother_name' => 'Parent Two',
            'father_phone' => '01700000000',
        ])->assertSessionHasNoErrors()->assertRedirect();
    }
}
