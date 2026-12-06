<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\AdmissionExam;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Services\AdmissionConversionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionConversionBanbeisTest extends TestCase
{
    use RefreshDatabase;

    private function approvedApplication(string $number, array $data = []): AdmissionApplication
    {
        $session = AcademicSession::firstOrCreate(['name_en' => '2027'], ['name_bn' => '2027', 'status' => 1]);
        $class = SchoolClass::firstOrCreate(['name_en' => 'Class One'], ['name_bn' => 'One', 'status' => 1]);
        $exam = AdmissionExam::firstOrCreate(['name' => 'Admission Test 2027'], ['academic_session_id' => $session->id, 'exam_date' => '2026-12-01', 'form_fee' => 500, 'status' => true]);

        return AdmissionApplication::create([
            'admission_exam_id' => $exam->id,
            'application_number' => $number,
            'application_no' => $number,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'class_id' => $class->id,
            'full_name_en' => 'Approved Applicant',
            'applicant_data' => array_merge(['full_name_en' => 'Approved Applicant', 'gender' => 2, 'religion' => 1, 'father_name' => 'Parent'], $data),
            'review_status' => 'approved',
        ]);
    }

    public function test_conversion_fills_admission_no_and_date(): void
    {
        Carbon::setTestNow('2026-12-20 10:00:00');

        $conversion = app(AdmissionConversionService::class)->convert($this->approvedApplication('0042'));

        $student = Student::findOrFail($conversion->student_id);
        $this->assertSame('0042', $student->admission_no);
        $this->assertSame('2026-12-20', $student->admission_date->toDateString());
        $enrolment = StudentAcademicInformation::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('new_admission', $enrolment->promotion_status);
        $this->assertFalse($enrolment->is_repeater);
    }

    public function test_conversion_copies_birth_certificate_number(): void
    {
        $conversion = app(AdmissionConversionService::class)->convert($this->approvedApplication('0043', ['birth_certificate_number' => '20153012345678901']));

        $this->assertSame('20153012345678901', Student::findOrFail($conversion->student_id)->birth_certificate_number);
    }

    public function test_admission_no_already_used_is_left_blank_instead_of_failing(): void
    {
        Student::create(['full_name_en' => 'Existing', 'student_cid' => 'STD-1', 'status' => 1, 'admission_no' => '0044']);

        $conversion = app(AdmissionConversionService::class)->convert($this->approvedApplication('0044'));

        $this->assertNull(Student::findOrFail($conversion->student_id)->admission_no);
    }
}
