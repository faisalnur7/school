<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionExam;
use App\Models\AdmissionExamClassSetting;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BirthRegistrationNumberTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = '20153012345678901';

    private User $admin;
    private array $placement;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $session = AcademicSession::create(['name_en' => '2026', 'name_bn' => '2026', 'status' => 1]);
        $class = SchoolClass::create(['name_en' => 'Class 1', 'name_bn' => 'Class 1', 'status' => 1]);
        $section = Section::create(['school_class_id' => $class->id, 'name_en' => 'A', 'name_bn' => 'A']);
        $this->placement = ['academic_session_id' => $session->id, 'school_class_id' => $class->id, 'section_id' => $section->id];
    }

    private function payload(array $overrides = []): array
    {
        return array_merge($this->placement, ['full_name_en' => 'Rahim', 'gender' => 1, 'religion' => 1, 'father_name' => 'Father', 'mother_name' => 'Mother', 'disable' => 0], $overrides);
    }

    private function enrolled(string $cid, ?string $number): Student
    {
        $student = Student::create(['full_name_en' => 'Old ' . $cid, 'student_cid' => $cid, 'gender' => 1, 'religion' => 1, 'status' => 1, 'birth_certificate_number' => $number]);
        StudentAcademicInformation::create(['student_id' => $student->id, 'roll' => $cid] + $this->placement);

        return $student;
    }

    public function test_rejects_number_that_is_not_17_digits(): void
    {
        foreach (['2015301234567890', '201530123456789012', '2015301234567890A'] as $number) {
            $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['birth_certificate_number' => $number]))
                ->assertSessionHasErrors(['birth_certificate_number' => 'Birth registration number must be 17 digits']);
        }
        $this->assertSame(0, Student::count());
    }

    public function test_accepts_bangla_digits_and_stores_ascii(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['birth_certificate_number' => '২০১৫৩০১২৩৪৫৬৭৮৯০১']))
            ->assertSessionHasNoErrors();

        $this->assertSame(self::VALID, Student::firstOrFail()->birth_certificate_number);
    }

    public function test_spaces_and_dashes_are_ignored(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['birth_certificate_number' => '2015-3012-3456-78901 ']))
            ->assertSessionHasNoErrors();

        $this->assertSame(self::VALID, Student::firstOrFail()->birth_certificate_number);
    }

    public function test_rejects_duplicate_but_allows_own_number_on_edit(): void
    {
        $owner = $this->enrolled('STD-1', self::VALID);

        $this->actingAs($this->admin)->post(route('students.store'), $this->payload(['birth_certificate_number' => self::VALID]))
            ->assertSessionHasErrors('birth_certificate_number');

        $this->actingAs($this->admin)->post(route('students.update', $owner->id), $this->payload(['birth_certificate_number' => self::VALID, 'student_cid' => 'STD-1']))
            ->assertSessionHasNoErrors();
    }

    public function test_legacy_invalid_number_unchanged_still_saves(): void
    {
        $student = $this->enrolled('STD-2', '12345');

        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['birth_certificate_number' => '12345', 'student_cid' => 'STD-2']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('students.update', $student->id), $this->payload(['birth_certificate_number' => '123456', 'student_cid' => 'STD-2']))
            ->assertSessionHasErrors('birth_certificate_number');
    }

    public function test_legacy_invalid_number_with_dashes_or_bangla_digits_unchanged_still_saves(): void
    {
        $dashed = $this->enrolled('STD-4', '1234-56');
        $bangla = $this->enrolled('STD-5', '১২৩৪৫');

        $this->actingAs($this->admin)->post(route('students.update', $dashed->id), $this->payload(['birth_certificate_number' => '1234-56', 'student_cid' => 'STD-4']))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('students.update', $bangla->id), $this->payload(['birth_certificate_number' => '১২৩৪৫', 'student_cid' => 'STD-5']))
            ->assertSessionHasNoErrors();
    }

    public function test_public_admission_form_rejects_short_number_and_takes_bangla_digits(): void
    {
        $session = AcademicSession::first();
        $class = SchoolClass::create(['name_bn' => 'One', 'name_en' => 'Class One', 'status' => 1]);
        $exam = AdmissionExam::create(['name' => 'Admission Test 2026', 'academic_session_id' => $session->id, 'exam_date' => '2026-12-01', 'form_fee' => 500, 'status' => true]);
        AdmissionExamClassSetting::create(['admission_exam_id' => $exam->id, 'school_class_id' => $class->id, 'pass_mark' => 40]);
        $answers = ['school_class_id' => $class->id, 'full_name_en' => 'Applicant', 'gender' => 1, 'religion' => 1, 'father_name' => 'F', 'mother_name' => 'M', 'father_phone' => '01700000000'];

        $this->post(route('public.admission.store'), $answers + ['birth_certificate_number' => '12345'])
            ->assertSessionHasErrors(['birth_certificate_number' => 'Birth registration number must be 17 digits']);

        $this->enrolled('STD-3', self::VALID);
        $this->post(route('public.admission.store'), $answers + ['birth_certificate_number' => self::VALID])
            ->assertSessionHasErrors('birth_certificate_number');

        $this->post(route('public.admission.store'), $answers + ['birth_certificate_number' => '২০১৫৩০১২৩৪৫৬৭৮৯০২'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('20153012345678902', \App\Models\AdmissionApplicationDraft::latest('id')->first()->applicant_data['birth_certificate_number']);
    }

    public function test_message_is_in_bangla_when_the_app_is_in_bangla(): void
    {
        app()->setLocale('bn');

        $this->assertSame('জন্ম নিবন্ধন নম্বর ১৭ সংখ্যার হতে হবে', __('Birth registration number must be 17 digits'));
    }

    public function test_check_command_lists_invalid_and_duplicate(): void
    {
        $this->enrolled('STD-10', '12345');
        $this->enrolled('STD-11', self::VALID);
        $this->enrolled('STD-12', self::VALID);
        $this->enrolled('STD-13', '20153012345678909');

        $this->artisan('students:check-birth-reg')
            ->expectsOutputToContain('STD-10')
            ->expectsOutputToContain('invalid')
            ->expectsOutputToContain('STD-12')
            ->expectsOutputToContain('duplicate')
            ->doesntExpectOutputToContain('STD-13')
            ->assertSuccessful();
    }
}
