<?php

namespace App\Http\Controllers\Banbeis;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\BanbeisSurvey;
use App\Models\SchoolSetting;
use App\Services\Banbeis\Reports\ReportRegistry;
use Illuminate\Http\Request;

class BanbeisReportController extends Controller
{
    public function index(Request $request)
    {
        [$sessions, $session] = $this->sessions($request);

        return view('pages.banbeis.reports.index', [
            'sessions' => $sessions,
            'session' => $session,
            'survey' => $session ? BanbeisSurvey::forSession($session) : null,
            'reports' => ReportRegistry::all(),
        ]);
    }

    public function show(Request $request, int $number)
    {
        $report = ReportRegistry::get($number);
        [$sessions, $session] = $this->sessions($request);
        $survey = $session ? BanbeisSurvey::forSession($session) : null;
        $showEmpty = $request->boolean('show_empty');

        return view('pages.banbeis.reports.show', [
            'sessions' => $sessions,
            'session' => $session,
            'survey' => $survey,
            'report' => $report,
            'data' => $survey ? $report->build($session, $showEmpty) : null,
            'showEmpty' => $showEmpty,
            'numbers' => array_keys(ReportRegistry::REPORTS),
        ]);
    }

    /** The students behind one number: ?row=&group=&gender=boy|girl|total[&table=1 for a report's second table]. */
    public function cell(Request $request, int $number)
    {
        $report = ReportRegistry::get($number);
        [, $session] = $this->sessions($request);
        abort_unless($session, 404);
        $survey = BanbeisSurvey::forSession($session);

        $row = (string) $request->query('row', '');
        $group = (string) $request->query('group', '');
        $gender = in_array($request->query('gender'), ['boy', 'girl'], true) ? $request->query('gender') : 'total';
        $tableIndex = max(0, $request->integer('table'));

        $data = $survey ? $report->build($session, true) : null;
        $table = $tableIndex === 0 ? $data : ($data['extra_tables'][$tableIndex - 1] ?? null);

        // "*" stands for every row (column totals) or every column group (row totals); both for the grand total.
        $rowKeys = $row === '*' ? collect($table['rows'] ?? [])->reject(fn ($r) => $r['subtotal'])->pluck('key')->all() : [$row];
        $groupKeys = $group === '*' ? collect($table['column_groups'] ?? [])->pluck('key')->all() : [$group];
        $ids = [];
        foreach ($rowKeys as $r) {
            foreach ($groupKeys as $g) {
                $members = $table['members'][$r][$g] ?? [];
                foreach ($gender === 'total' ? ['boy', 'girl'] : [$gender] as $key) {
                    array_push($ids, ...($members[$key] ?? []));
                }
            }
        }
        $ids = array_values(array_unique($ids));

        $label = fn (array $items, string $key) => $key === '*'
            ? ($items === ($table['rows'] ?? null) ? ['label_en' => 'All rows', 'label_bn' => 'সব সারি'] : ['label_en' => 'Total', 'label_bn' => 'মোট'])
            : collect($items)->firstWhere('key', $key);

        return view('pages.banbeis.reports.cell', [
            'report' => $report,
            'data' => $data,
            'session' => $session,
            'rowItem' => $table ? $label($table['rows'], $row) : null,
            'groupItem' => $table ? $label($table['column_groups'], $group) : null,
            'gender' => $gender,
            'items' => $ids ? $report->drillDown($session, $ids)->sortBy([['class', 'asc'], ['roll', 'asc']])->values() : collect(),
        ]);
    }

    /** Every report in order, one per printed page. */
    public function print(Request $request)
    {
        [, $session] = $this->sessions($request);
        abort_unless($session, 404);
        $survey = BanbeisSurvey::forSession($session);
        $showEmpty = $request->boolean('show_empty');

        return view('pages.banbeis.reports.print', [
            'session' => $session,
            'survey' => $survey,
            'school' => SchoolSetting::current(),
            'reports' => $survey ? collect(ReportRegistry::all())->map(fn ($report) => $report->build($session, $showEmpty)) : collect(),
        ]);
    }

    private function sessions(Request $request): array
    {
        $sessions = AcademicSession::orderByDesc('id')->get();
        $session = $sessions->firstWhere('id', $request->integer('academic_session_id'))
            ?? $sessions->first(fn (AcademicSession $s) => $s->year() === (int) now()->year)
            ?? $sessions->first();

        return [$sessions, $session];
    }
}
