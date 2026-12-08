<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\AttendanceItem;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Fee;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\Staff;
use App\Models\Teacher;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Income;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Notice;
use App\Models\StudentAcademicInformation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** The session the dashboard reports on. Set at the top of index(). */
    private ?AcademicSession $session = null;

    /** Students enrolled in the current session. */
    private function sessionStudents()
    {
        return Student::whereHas('academicInformations', fn ($q) => $q->where('academic_session_id', $this->session?->id));
    }

    /** First and last day of the current session's year, for figures kept by date. */
    private function sessionYearRange(): array
    {
        $year = $this->session?->year() ?? (int) now()->year;

        return [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()];
    }

    /** SQL that formats a date column ("%Y-%m", "%m-%d"), for MySQL and for SQLite (tests). */
    private function dateFormat(string $column, string $format): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('{$format}', {$column})"
            : "DATE_FORMAT({$column}, '{$format}')";
    }

    public function index(){
        $data['title'] = $data['page_title'] = "Dashboard";

        // Everything below covers the current session only.
        $this->session = AcademicSession::current();
        $data['current_session'] = $this->session;
        [$yearStart, $yearEnd] = $this->sessionYearRange();
        
        // Quick Stats
        // Active students enrolled in the current session. Inactive ones are shown separately.
        $data['total_students'] = $this->sessionStudents()->where('status', 1)->count();
        $data['inactive_students'] = $this->sessionStudents()->where('status', '!=', 1)->count();
        $data['total_teachers'] = Employee::where('employee_type','teacher')->count();
        $data['total_staff'] = Employee::where('employee_type','staff')->count();
        $data['total_classes'] = SchoolClass::count();
        
        // Today's Attendance
        $today = Carbon::today();
        // Attendance is recorded per class/section, so count every record taken today
        // (previously only the first record was read). With none, the dashboard shows
        // "not taken yet" instead of a misleading 0% / 0 absent.
        $todayAttendanceIds = Attendance::whereDate('date', $today)->pluck('id');
        $data['attendance_taken_today'] = $todayAttendanceIds->isNotEmpty();
        $todayCounts = AttendanceItem::whereIn('attendance_id', $todayAttendanceIds)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $data['today_present'] = (int) ($todayCounts['present'] ?? 0);
        $data['today_absent'] = (int) ($todayCounts['absent'] ?? 0);
        $data['today_leave'] = (int) ($todayCounts['leave'] ?? 0);
        $data['attendance_percentage'] = $data['total_students'] > 0 ? round(($data['today_present'] / $data['total_students']) * 100, 2) : 0;
        
        // Fee Statistics: the current session's fees, and what has been paid against them.
        $sessionFees = Fee::whereHas('feeSet', fn ($q) => $q->where('academic_session_id', $this->session?->id));
        $data['total_fees_due'] = (float) (clone $sessionFees)->where('is_active', true)->sum('amount');
        $data['total_fees_paid'] = (float) PaymentItem::whereIn('fee_id', (clone $sessionFees)->select('id'))->sum('amount');
        $data['total_fees_pending'] = $data['total_fees_due'] - $data['total_fees_paid'];
        $data['fee_collection_rate'] = $data['total_fees_due'] > 0 ? round(($data['total_fees_paid'] / $data['total_fees_due']) * 100, 2) : 0;
        
        // Financial Overview
        // Money KPIs cover the current month, with the previous month for comparison
        // and the all-time figure (what this card used to show) as a secondary line.
        $monthStart = $today->copy()->startOfMonth();
        $prevStart = $monthStart->copy()->subMonth();
        $prevEnd = $prevStart->copy()->endOfMonth();
        $sumBetween = fn ($model, $column, $from, $to) => (float) $model::whereBetween($column, [$from->toDateString(), $to->toDateString()])->sum('amount');
        $data['period_label'] = $monthStart->translatedFormat('M Y');
        $data['prev_period_label'] = $prevStart->translatedFormat('M');
        $data['total_income'] = $sumBetween(Income::class, 'income_date', $monthStart, $today);
        $data['total_expense'] = $sumBetween(Expense::class, 'expense_date', $monthStart, $today);
        $data['net_balance'] = $data['total_income'] - $data['total_expense'];
        $data['prev_income'] = $sumBetween(Income::class, 'income_date', $prevStart, $prevEnd);
        $data['prev_expense'] = $sumBetween(Expense::class, 'expense_date', $prevStart, $prevEnd);
        $data['prev_net_balance'] = $data['prev_income'] - $data['prev_expense'];
        // Session totals (the session's calendar year) in place of all-time ones.
        $data['alltime_income'] = $sumBetween(Income::class, 'income_date', $yearStart, $yearEnd);
        $data['alltime_expense'] = $sumBetween(Expense::class, 'expense_date', $yearStart, $yearEnd);
        $data['alltime_net_balance'] = $data['alltime_income'] - $data['alltime_expense'];
        
        // Classwise Attendance (Last 7 days)
        $data['classwise_attendance'] = $this->getClasswiseAttendance();
        
        // Monthly Attendance Trend
        $data['monthly_attendance'] = $this->getMonthlyAttendanceTrend();
        
        // Fee Collection Trend
        $data['fee_trend'] = $this->getFeeTrend();
        
        // Income vs Expense
        $data['income_expense'] = $this->getIncomeExpenseTrend();
        
        // Student Distribution by Class
        $data['student_distribution'] = $this->getStudentDistribution();

        // Upcoming Birthdays
        $data['upcoming_birthdays'] = $this->getUpcomingBirthdays(5);

        // Recent Exams
        $data['recent_exams'] = Exam::where('academic_session_id', $this->session?->id)->latest()->take(5)->get();
        
        // Recent Notices
        $data['recent_notices'] = Notice::published()->latest('published_at')->latest()->take(5)->get();
        
        // Monthly Fee Collection
        $data['monthly_fee_collection'] = $this->getMonthlyFeeCollection();
        
        return view('dashboard', $data);
    }
    
    private function getClasswiseAttendance()
    {
        $today = Carbon::today();
        $classes = SchoolClass::all(['id', 'name_en']);
        $currentSessionId = $this->session?->id;

        $itemStats = AttendanceItem::query()
            ->join('attendances', 'attendance_items.attendance_id', '=', 'attendances.id')
            ->whereDate('attendances.date', $today)
            ->selectRaw('attendances.class_id as class_id, attendance_items.status as status, COUNT(*) as total')
            ->groupBy('attendances.class_id', 'attendance_items.status')
            ->get()
            ->groupBy('class_id')
            ->map(fn ($rows) => $rows->pluck('total', 'status'));

        $currentSections = StudentAcademicInformation::query()
            ->when($currentSessionId, fn ($query) => $query->where('academic_session_id', $currentSessionId))
            ->where('is_current', true)
            ->whereIn('school_class_id', $classes->pluck('id'))
            ->with('section:id,name_en')
            ->orderBy('id')
            ->get()
            ->groupBy('school_class_id');

        return $classes->map(function ($class) use ($itemStats, $currentSections, $currentSessionId, $today) {
            $stats = $itemStats->get($class->id, collect());
            $present = (int) ($stats->get('present') ?? 0);
            $total = (int) ($stats->sum());
            $percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;
            $sectionInfo = $currentSections->get($class->id)?->first();
            $fallbackSectionId = $sectionInfo?->section_id ?: Section::where('school_class_id', $class->id)->orderBy('id')->value('id');

            return [
                'class' => $class->name_en,
                'percentage' => $percentage,
                'taken' => $total > 0,
                'session_id' => $currentSessionId,
                'class_id' => $class->id,
                'section_id' => $fallbackSectionId,
                'link' => ($currentSessionId && $fallbackSectionId)
                    ? route('attendance.index', [
                        'session_id' => $currentSessionId,
                        'school_class_id' => $class->id,
                        'section_id' => $fallbackSectionId,
                        'date' => $today->toDateString(),
                    ])
                    : null,
            ];
        })->values()->all();
    }

    private function getMonthlyAttendanceTrend()
    {
        $start = Carbon::today()->subDays(6)->startOfDay();
        $end = Carbon::today()->endOfDay();
        $days = [];
        $percentages = [];

        $stats = AttendanceItem::query()
            ->join('attendances', 'attendance_items.attendance_id', '=', 'attendances.id')
            ->whereBetween('attendances.date', [$start, $end])
            ->selectRaw('DATE(attendances.date) as day, attendance_items.status as status, COUNT(*) as total')
            ->groupBy('day', 'attendance_items.status')
            ->get()
            ->groupBy('day')
            ->map(fn ($rows) => $rows->pluck('total', 'status'));

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $days[] = $date->format('M d');

            $dayStats = $stats->get($date->toDateString(), collect());
            $present = (int) ($dayStats->get('present') ?? 0);
            $total = (int) ($dayStats->sum());

            $percentages[] = $total > 0 ? round(($present / $total) * 100, 2) : 0;
        }

        return [
            'days' => $days,
            'percentages' => $percentages
        ];
    }
    
    private function getFeeTrend()
    {
        $start = Carbon::today()->subMonthsNoOverflow(5)->startOfMonth();
        $end = Carbon::today()->endOfMonth();
        $months = [];
        $amounts = [];

        [$yearStart, $yearEnd] = $this->sessionYearRange();
        $payments = Payment::query()
            ->whereBetween('payment_date', [$start->max($yearStart)->toDateString(), $end->min($yearEnd)->toDateString()])
            ->selectRaw($this->dateFormat('payment_date', '%Y-%m') . ' as ym, SUM(amount) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::today()->subMonthsNoOverflow($i);
            $key = $date->format('Y-m');
            $months[] = $date->format('M Y');
            $amounts[] = (float) ($payments[$key] ?? 0);
        }

        return [
            'months' => $months,
            'amounts' => $amounts
        ];
    }
    
    private function getIncomeExpenseTrend()
    {
        $start = Carbon::today()->subMonthsNoOverflow(5)->startOfMonth();
        $end = Carbon::today()->endOfMonth();
        $months = [];
        $incomes = [];
        $expenses = [];

        [$yearStart, $yearEnd] = $this->sessionYearRange();
        $start = $start->max($yearStart);
        $end = $end->min($yearEnd);

        $incomeByMonth = Income::query()
            ->whereBetween('income_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw($this->dateFormat('income_date', '%Y-%m') . ' as ym, SUM(amount) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $expenseByMonth = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw($this->dateFormat('expense_date', '%Y-%m') . ' as ym, SUM(amount) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::today()->subMonthsNoOverflow($i);
            $key = $date->format('Y-m');
            $months[] = $date->format('M');
            $incomes[] = (float) ($incomeByMonth[$key] ?? 0);
            $expenses[] = (float) ($expenseByMonth[$key] ?? 0);
        }

        return [
            'months' => $months,
            'incomes' => $incomes,
            'expenses' => $expenses
        ];
    }
    
    private function getStudentDistribution()
    {
        $classes = SchoolClass::all(['id', 'name_en']);
        $counts = Student::query()
            ->join('student_academic_information', 'students.id', '=', 'student_academic_information.student_id')
            ->where('student_academic_information.academic_session_id', $this->session?->id)
            ->where('students.status', 1)
            ->selectRaw('student_academic_information.school_class_id as class_id, COUNT(DISTINCT students.id) as total')
            ->groupBy('student_academic_information.school_class_id')
            ->pluck('total', 'class_id');

        return $classes->map(function ($class) use ($counts) {
            return [
                'name' => $class->name_en,
                'count' => (int) ($counts[$class->id] ?? 0),
            ];
        })->values()->all();
    }

    private function getUpcomingBirthdays(int $days = 5)
    {
        $today = Carbon::today();
        $endDate = $today->copy()->addDays($days);
        $fromKey = $today->format('m-d');
        $toKey = $endDate->format('m-d');

        $birthday = $this->dateFormat('date_of_birth', '%m-%d');
        $students = $this->sessionStudents()
            ->where('status', 1)
            ->whereNotNull('date_of_birth')
            ->where(function ($query) use ($fromKey, $toKey, $birthday) {
                if ($fromKey <= $toKey) {
                    $query->whereRaw("$birthday >= ? AND $birthday <= ?", [$fromKey, $toKey]);
                } else {
                    $query->whereRaw("$birthday >= ? OR $birthday <= ?", [$fromKey, $toKey]);
                }
            })
            ->with(['academicInformations' => fn ($query) => $query->latest()->with(['schoolClass', 'section'])])
            ->get()
            ->map(function (Student $student) use ($today) {
                $birthDate = Carbon::parse($student->date_of_birth);
                $nextBirthday = Carbon::createFromDate($today->year, $birthDate->month, $birthDate->day)->startOfDay();

                if ($nextBirthday->lt($today)) {
                    $nextBirthday->addYear();
                }

                $daysUntil = $today->diffInDays($nextBirthday, false);
                $academicInfo = $student->academicInformations->first();

                return [
                    'name' => $student->full_name_en ?: $student->full_name_bn ?: __('Student'),
                    'image_url' => $student->photo_url,
                    'date' => $birthDate,
                    'days_until' => $daysUntil,
                    'label' => (int) $daysUntil === 0 ? __('Today is birthday') : ((int) $daysUntil === 1 ? __('Tomorrow') : __('In :days days', ['days' => $daysUntil])),
                    'link' => route('students.birthdays.card.preview', $student),
                    'class' => $academicInfo?->schoolClass?->name_en,
                    'section' => $academicInfo?->section?->name_en,
                ];
            })
            ->filter(fn ($birthday) => $birthday['days_until'] >= 0 && $birthday['days_until'] <= $days)
            ->sortBy('days_until')
            ->values()
            ->all();

        return $students;
    }

    /** Collections for each month of the current session's year, January to December. */
    private function getMonthlyFeeCollection()
    {
        [$start, $end] = $this->sessionYearRange();
        $months = [];
        $collections = [];

        $payments = Payment::query()
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw($this->dateFormat('payment_date', '%Y-%m') . ' as ym, SUM(amount) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        for ($m = 1; $m <= 12; $m++) {
            $date = $start->copy()->month($m);
            $key = $date->format('Y-m');
            $months[] = $date->format('M');
            $collections[] = (float) ($payments[$key] ?? 0);
        }

        return [
            'months' => $months,
            'collections' => $collections
        ];
    }
}
