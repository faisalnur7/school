<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\SchoolSetting;
use App\Services\StudentStrengthReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Mpdf\Mpdf;

class StudentStrengthReportController extends Controller
{
    public function __construct(private StudentStrengthReport $report)
    {
    }

    public function index(Request $request)
    {
        [$sessions, $session, $asOf, $hideEmpty] = $this->filters($request);

        return view('pages.students.strength-report.index', [
            'sessions' => $sessions,
            'report' => $session ? $this->report->build($session, $asOf, $hideEmpty) : null,
            'asOf' => $asOf,
            'hideEmpty' => $hideEmpty,
        ]);
    }

    public function pdf(Request $request)
    {
        [, $session, $asOf, $hideEmpty] = $this->filters($request);
        abort_unless($session, 404);

        $pdf = new Mpdf(['format' => 'A4-L', 'margin_top' => 10, 'margin_bottom' => 10, 'margin_left' => 10, 'margin_right' => 10]);
        $pdf->WriteHTML(view('pages.students.strength-report.pdf', [
            'report' => $this->report->build($session, $asOf, $hideEmpty),
            'school' => SchoolSetting::current(),
        ])->render());

        return response($pdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="student-strength-' . $session->name_en . '-' . $asOf->format('Ymd') . '.pdf"');
    }

    private function filters(Request $request): array
    {
        $sessions = AcademicSession::orderByDesc('id')->get();
        $session = $sessions->firstWhere('id', $request->integer('academic_session_id'))
            ?? $sessions->first(fn (AcademicSession $s) => $s->year() === (int) now()->year)
            ?? $sessions->first();

        try {
            $asOf = $request->filled('as_of') ? Carbon::parse($request->input('as_of')) : today();
        } catch (\Exception) {
            $asOf = today();
        }

        // The tick box sends "1"; an explicit "0" (hidden input) shows every class.
        $hideEmpty = $request->input('hide_empty', '1') !== '0';

        return [$sessions, $session, $asOf->startOfDay(), $hideEmpty];
    }
}
