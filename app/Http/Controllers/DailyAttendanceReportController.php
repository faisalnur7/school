<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Holiday;
use App\Models\Section;
use App\Models\StudentAcademicInformation;
use App\Models\TeacherSectionAssignment;
use App\Models\WeekendSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Mpdf\Mpdf;

/** One day's attendance for every class and section, on one page. */
class DailyAttendanceReportController extends Controller
{
    public function index(Request $request)
    {
        return view('pages.attendance.daily-report', $this->report($request));
    }

    public function pdf(Request $request)
    {
        $data = $this->report($request);

        $html = view('pages.reports.pdf.layout', [
            'title' => __('Daily Attendance Report'),
            'subtitle' => collect([
                $data['date']->format('l, d M Y'),
                $data['session'] ? __('Session').' '.$data['session']->name_en : null,
                $data['dayOff'],
            ])->filter()->implode(' · '),
            'content' => view('pages.attendance.pdf.daily-report', $data)->render(),
        ])->render();

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 10,
            'margin_bottom' => 14,
            'margin_left' => 10,
            'margin_right' => 10,
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $mpdf->SetTitle('Daily Attendance - '.$data['date']->format('d M Y'));
        $mpdf->SetHTMLFooter('<div style="text-align:right;font-size:8pt;color:#94a3b8;">Page {PAGENO} of {nbpg}</div>');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="daily_attendance_'.$data['date']->toDateString().'.pdf"');
    }

    private function report(Request $request): array
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'session_id' => ['nullable', 'exists:academic_sessions,id'],
        ]);

        $sessions = AcademicSession::orderByDesc('id')->get();
        $session = isset($data['session_id'])
            ? $sessions->firstWhere('id', (int) $data['session_id'])
            : AcademicSession::current();
        $date = isset($data['date']) ? Carbon::parse($data['date']) : now();

        $enrolled = StudentAcademicInformation::query()
            ->where('academic_session_id', $session?->id)
            ->whereNotNull('section_id')
            ->whereHas('student')
            ->with('student:id,full_name_en')
            ->get(['student_id', 'school_class_id', 'section_id', 'roll'])
            ->groupBy('section_id');

        $attendances = Attendance::query()
            ->where('session_id', $session?->id)
            ->whereDate('date', $date->toDateString())
            ->with(['items.student:id,full_name_en', 'takenBy:id,name', 'updatedBy:id,name'])
            ->get()
            ->keyBy('section_id');

        $sections = Section::query()
            ->whereIn('id', $enrolled->keys()->merge($attendances->keys())->unique())
            ->with(['schoolClass:id,name_en', 'shift', 'version'])
            ->get()
            ->sortBy([['school_class_id', 'asc'], ['name_en', 'asc']]);

        // Where attendance is limited to assigned teachers, the report is too,
        // except for people who manage those assignments.
        $user = $request->user();
        if (! AttendanceSetting::current()->is_open_for_all && ! $user->hasPermission('manage_teacher_section_assignments')) {
            $assigned = TeacherSectionAssignment::query()
                ->where('user_id', $user->id)
                ->where('session_id', $session?->id)
                ->pluck('section_id')
                ->all();
            $sections = $sections->whereIn('id', $assigned);
        }

        $rows = $sections->values()->map(function (Section $section) use ($enrolled, $attendances) {
            $students = $enrolled->get($section->id, collect());
            $attendance = $attendances->get($section->id);
            $rolls = $students->pluck('roll', 'student_id');

            $items = $attendance?->items ?? collect();
            $absent = $items->where('status', '!=', 'present')
                ->map(fn ($item) => [
                    'roll' => $rolls->get($item->student_id),
                    'name' => $item->student?->full_name_en,
                ])
                ->sortBy(fn (array $student) => (int) $student['roll'])
                ->values();
            $present = $items->count() - $absent->count();

            return [
                'section' => $section,
                'students' => $students->count(),
                'attendance' => $attendance,
                'present' => $present,
                'absent' => $absent,
                'percentage' => $items->count() ? round($present / $items->count() * 100, 1) : null,
            ];
        });

        $totals = [
            'students' => $rows->sum('students'),
            'present' => $rows->sum('present'),
            'absent' => $rows->sum(fn (array $row) => $row['absent']->count()),
            'taken' => $rows->filter(fn (array $row) => $row['attendance'])->count(),
            'sections' => $rows->count(),
        ];

        $dayOff = match (true) {
            Holiday::query()->whereDate('date', $date->toDateString())->exists() => __('Holiday'),
            in_array($date->dayOfWeek, WeekendSetting::current()->days(), true) => __('Weekend'),
            default => null,
        };

        return compact('sessions', 'session', 'date', 'rows', 'totals', 'dayOff');
    }
}
