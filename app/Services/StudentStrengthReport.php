<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\AdmissionFormSale;
use App\Models\SchoolClass;
use App\Models\StudentAcademicInformation;
use App\Models\StudentStatusLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Class-by-class student strength for one session, as of a date:
 * last year's students and dropouts, seats confirmed (promoted or kept back),
 * admission forms sold, new admissions, this year's dropouts and other leavers,
 * and the students present.
 *
 * Leavers are read from student_status_logs, not from the enrolment row, so a
 * student who drops out and later comes back still counts for dates in between.
 */
class StudentStrengthReport
{
    public const COLUMNS = ['prev', 'prev_dropout', 'available', 'seat', 'forms', 'fresh', 'total', 'dropout', 'other_left', 'present'];

    private bool $byAdmissionDate = false;

    /**
     * $byAdmissionDate counts an enrolment from the student's admission date (none
     * recorded counts as admitted) instead of from when the row was entered, so a
     * survey date before the data entry still sees the students.
     *
     * @return array{session: AcademicSession, previous: ?AcademicSession, as_of: CarbonInterface, rows: Collection, totals: array, active_now: int}
     */
    public function build(AcademicSession $session, CarbonInterface $asOf, bool $hideEmpty = true, bool $byAdmissionDate = false): array
    {
        $this->byAdmissionDate = $byAdmissionDate;
        $asOf = $asOf->copy()->endOfDay();
        $previous = $this->previousSession($session);

        $prev = $previous ? $this->countEnrolments($previous, $asOf) : collect();
        $prevLeft = $previous ? $this->leaversByClass($previous, $asOf) : ['dropout' => collect(), 'other' => collect()];
        $seat = $this->countEnrolments($session, $asOf, ['promoted', 'retained']);
        $fresh = $this->countEnrolments($session, $asOf, StudentAcademicInformation::JOINING_STATUSES);
        $forms = $this->formsSold($session, $asOf);
        $left = $this->leaversByClass($session, $asOf);

        $hasPrevious = $previous !== null;
        $rows = SchoolClass::where('status', 1)->orderBy('order')->orderBy('id')->get(['id', 'name_en'])
            ->map(function (SchoolClass $class) use ($hasPrevious, $prev, $prevLeft, $seat, $fresh, $forms, $left) {
                $id = $class->id;
                $row = [
                    'class_id' => $id,
                    'name' => $class->name_en,
                    'prev' => $hasPrevious ? (int) ($prev[$id] ?? 0) : null,
                    'prev_dropout' => $hasPrevious ? (int) ($prevLeft['dropout'][$id] ?? 0) : null,
                    'seat' => (int) ($seat[$id] ?? 0),
                    'forms' => (int) ($forms[$id] ?? 0),
                    'fresh' => (int) ($fresh[$id] ?? 0),
                    'dropout' => (int) ($left['dropout'][$id] ?? 0),
                    'other_left' => (int) ($left['other'][$id] ?? 0),
                ];
                $row['available'] = $hasPrevious ? $row['prev'] - $row['prev_dropout'] : null;
                $row['total'] = $row['seat'] + $row['fresh'];
                $row['present'] = $row['total'] - $row['dropout'] - $row['other_left'];
                $row['empty'] = ! $row['prev'] && ! $row['total'] && ! $row['forms'];

                return $row;
            })
            ->when($hideEmpty, fn ($rows) => $rows->reject(fn ($row) => $row['empty']))
            ->values();

        $totals = [];
        foreach (self::COLUMNS as $column) {
            $totals[$column] = in_array($column, ['prev', 'prev_dropout', 'available'], true) && ! $hasPrevious
                ? null
                : $rows->sum($column);
        }

        $activeNow = StudentAcademicInformation::where('academic_session_id', $session->id)
            ->where('academic_status', 'active')
            ->count();

        return [
            'session' => $session,
            'previous' => $previous,
            'as_of' => $asOf,
            'rows' => $rows,
            'totals' => $totals,
            'active_now' => $activeNow,
        ];
    }

    /** The session whose year is one before this one ("2026" before "2027"), if it exists. */
    public function previousSession(AcademicSession $session): ?AcademicSession
    {
        return $session->previous();
    }

    private function countEnrolments(AcademicSession $session, CarbonInterface $asOf, ?array $promotionStatuses = null): Collection
    {
        return StudentAcademicInformation::query()
            ->where('academic_session_id', $session->id)
            ->when(
                $this->byAdmissionDate,
                fn ($query) => $query->whereHas('student', fn ($q) => $q
                    ->where(fn ($q) => $q->whereNull('admission_date')->orWhereDate('admission_date', '<=', $asOf->toDateString()))),
                fn ($query) => $query->where('created_at', '<=', $asOf),
            )
            ->when($promotionStatuses, fn ($query) => $query->whereIn('promotion_status', $promotionStatuses))
            ->toBase()
            ->select('school_class_id', DB::raw('COUNT(*) as total'))
            ->groupBy('school_class_id')
            ->pluck('total', 'school_class_id');
    }

    /**
     * Counts enrolments of the session whose latest status change on or before the date
     * is a checkout: dropouts on their own, everyone else who left (transfer, withdraw,
     * expel, graduate) under "other". A restore after the checkout cancels it out.
     *
     * @return array{dropout: Collection, other: Collection}
     */
    private function leaversByClass(AcademicSession $session, CarbonInterface $asOf): array
    {
        $latest = StudentStatusLog::query()
            ->join('student_academic_information as sai', 'sai.id', '=', 'student_status_logs.student_academic_information_id')
            ->where('sai.academic_session_id', $session->id)
            ->whereDate('student_status_logs.effective_date', '<=', $asOf->toDateString())
            ->orderBy('student_status_logs.effective_date')
            ->orderBy('student_status_logs.id')
            ->get(['student_status_logs.student_academic_information_id', 'student_status_logs.action', 'student_status_logs.status', 'sai.school_class_id'])
            ->keyBy('student_academic_information_id'); // later rows overwrite earlier ones: the latest change wins

        $checkedOut = $latest->where('action', StudentStatusLog::ACTION_CHECKOUT);

        return [
            'dropout' => $checkedOut->where('status', 'dropout')->countBy('school_class_id'),
            'other' => $checkedOut->where('status', '!=', 'dropout')->countBy('school_class_id'),
        ];
    }

    /** Counter sales not cancelled by the date, plus online applications paid by the date. */
    private function formsSold(AcademicSession $session, CarbonInterface $asOf): Collection
    {
        $counter = AdmissionFormSale::query()
            ->where('academic_session_id', $session->id)
            ->where('sold_at', '<=', $asOf)
            ->where(fn ($query) => $query->whereNull('cancelled_at')->orWhere('cancelled_at', '>', $asOf))
            ->toBase()
            ->select('school_class_id', DB::raw('COUNT(*) as total'))
            ->groupBy('school_class_id')
            ->pluck('total', 'school_class_id');

        $online = AdmissionApplication::query()
            ->where('admission_applications.academic_session_id', $session->id)
            ->where('admission_applications.payment_status', 'paid')
            ->join('admission_payments', 'admission_payments.admission_application_id', '=', 'admission_applications.id')
            ->where('admission_payments.status', 'paid')
            ->where(fn ($query) => $query->whereNull('admission_payments.paid_at')->orWhere('admission_payments.paid_at', '<=', $asOf))
            ->toBase()
            ->select('admission_applications.school_class_id', DB::raw('COUNT(DISTINCT admission_applications.id) as total'))
            ->groupBy('admission_applications.school_class_id')
            ->pluck('total', 'school_class_id');

        $counts = $counter->map(fn ($n) => (int) $n);
        foreach ($online as $classId => $n) {
            $counts[$classId] = ($counts[$classId] ?? 0) + (int) $n;
        }

        return $counts;
    }
}
