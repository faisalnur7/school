<?php

namespace Tests\Feature\Banbeis;

use App\Models\AcademicSession;
use App\Models\BanbeisSurvey;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use App\Models\StudentStatusLog;

/** A small school for the BANBEIS tests: helpers to add sessions, classes and students. */
trait BuildsBanbeisSchool
{
    private int $studentSeq = 0;

    protected function makeSession(string $year, ?string $referenceDate = null, ?string $ageReferenceDate = null, bool $withSurvey = true): AcademicSession
    {
        $session = AcademicSession::create(['name_bn' => $year, 'name_en' => $year, 'status' => 1]);
        if ($withSurvey) {
            BanbeisSurvey::create([
                'academic_session_id' => $session->id,
                'reference_date' => $referenceDate ?? "{$year}-09-15",
                'age_reference_date' => $ageReferenceDate ?? "{$year}-01-01",
            ]);
        }

        return $session;
    }

    protected function makeClass(string $name, int $order): SchoolClass
    {
        return SchoolClass::create(['name_bn' => $name, 'name_en' => $name, 'status' => 1, 'order' => $order]);
    }

    /** A new student enrolled in the class; gender defaults to boy. */
    protected function enrolStudent(AcademicSession $session, SchoolClass $class, array $student = [], array $enrolment = []): StudentAcademicInformation
    {
        $this->studentSeq++;
        $model = Student::create(array_merge([
            'full_name_en' => "Student {$this->studentSeq}",
            'student_cid' => 'STD-' . str_pad((string) $this->studentSeq, 4, '0', STR_PAD_LEFT),
            'status' => 1,
            'gender' => Student::MALE,
            'religion' => Student::ISLAM,
            'date_of_birth' => '2014-03-10',
        ], $student));

        return StudentAcademicInformation::create(array_merge([
            'student_id' => $model->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'roll' => (string) $this->studentSeq,
            'academic_status' => 'active',
            'promotion_status' => 'new_admission',
            'is_current' => true,
        ], $enrolment));
    }

    protected function logStatus(StudentAcademicInformation $enrolment, string $action, string $status, string $date, ?int $dropoutReasonId = null): void
    {
        if ($action === StudentStatusLog::ACTION_CHECKOUT) {
            $enrolment->update(['academic_status' => $status, 'is_current' => false, 'checkout_date' => $date]);
        } else {
            $enrolment->update(['academic_status' => 'active', 'is_current' => true, 'checkout_date' => null]);
        }

        StudentStatusLog::create([
            'student_id' => $enrolment->student_id,
            'student_academic_information_id' => $enrolment->id,
            'action' => $action,
            'status' => $status,
            'effective_date' => $date,
            'dropout_reason_id' => $dropoutReasonId,
        ]);
    }
}
