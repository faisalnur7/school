<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\DropoutReason;
use App\Models\StudentAcademicInformation;
use App\Models\StudentStatusLog;
use Illuminate\Support\Collection;

/**
 * Report 9: students of the previous session whose latest status change in that session is a
 * checkout: dropouts, transfers out, and others who left (withdrawn, expelled). Graduates finished
 * their class and are not leavers. A second table splits the dropouts by reason.
 */
class Report09PreviousYearLeavers extends AbstractReport
{
    public const COLUMNS = [
        'dropout' => ['Dropout', 'ঝরে পড়া'],
        'transferred' => ['Transferred out', 'বদলি'],
        'other_left' => ['Other left', 'অন্যান্য কারণে চলে যাওয়া'],
    ];

    public function number(): int { return 9; }

    public function titleEn(): string { return 'Dropouts and transfers in the previous year'; }

    public function titleBn(): string { return 'বিগত বছরে ঝরে পড়া ও বদলি হওয়া শিক্ষার্থী'; }

    public function fieldLabelEn(): string { return 'Left'; }

    public function fieldLabelBn(): string { return 'চলে যাওয়া'; }

    /** @return Collection<int, array{enrolment: StudentAcademicInformation, log: StudentStatusLog}> */
    private function leavers(AcademicSession $previous): Collection
    {
        $enrolments = StudentAcademicInformation::query()
            ->where('academic_session_id', $previous->id)
            ->with(['student:id,student_cid,full_name_en,full_name_bn,gender', 'schoolClass:id,name_en,name_bn', 'section:id,name_en,name_bn'])
            ->get()->keyBy('id');
        $logs = $this->census->latestLogs($enrolments->keys())
            ->filter(fn (StudentStatusLog $log) => $log->action === StudentStatusLog::ACTION_CHECKOUT
                && in_array($log->status, StudentAcademicInformation::LEFT_STATUSES, true));
        (new \Illuminate\Database\Eloquent\Collection($logs->values()->all()))->load('dropoutReason');

        return $logs->map(fn (StudentStatusLog $log, $id) => ['enrolment' => $enrolments[$id], 'log' => $log]);
    }

    private static function columnOf(StudentStatusLog $log): string
    {
        return in_array($log->status, ['dropout', 'transferred'], true) ? $log->status : 'other_left';
    }

    public function drillDown(AcademicSession $session, array $ids): Collection
    {
        $previous = $session->previous();
        if (! $previous) {
            return collect();
        }
        $wanted = array_flip($ids);

        return $this->leavers($previous)
            ->filter(fn ($item, $id) => isset($wanted[$id]))
            ->map(function ($item) {
                $log = $item['log'];
                $field = __(ucfirst($log->status)) . ' · ' . \App\Support\Banbeis\Num::date($log->effective_date);
                if ($log->status === 'dropout') {
                    $field .= ' · ' . ($log->dropoutReason?->label() ?? __('Reason not recorded'));
                }

                return $this->listItem($item['enrolment'], $field);
            })
            ->values();
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $previous = $session->previous();
        $grid = new Grid();
        foreach (self::COLUMNS as $key => [$en, $bn]) {
            $grid->group($key, $en, $bn);
        }
        $reasons = (new Grid())->group('dropouts', 'Dropouts', 'ঝরে পড়া');

        if (! $previous) {
            return $this->package($grid, ['notice' => 'No previous session', 'extra_tables' => [$this->packageTable($reasons, 'Dropouts by reason', 'কারণভিত্তিক ঝরে পড়া')]]);
        }

        $leavers = $this->leavers($previous);
        $this->addClassRows($grid, $showEmpty);
        $usedReasons = $leavers->map(fn ($item) => $item['log']->dropout_reason_id)->filter()->map(fn ($id) => (int) $id)->unique()->all();
        foreach ($this->lookupItems(DropoutReason::class, $usedReasons) as $reason) {
            $reasons->row('reason:' . $reason->id, $reason->name, $reason->bn_name ?: $reason->name, ['keep' => true]);
        }
        $reasons->row('missing', 'Reason not recorded', 'কারণের তথ্য নেই', ['missing' => true]);

        foreach ($leavers as $id => ['enrolment' => $e, 'log' => $log]) {
            $gender = $e->student?->gender !== null ? (int) $e->student->gender : null;
            $grid->add('class:' . $e->school_class_id, self::columnOf($log), $gender, $id, $e->school_class_id);
            if ($log->status === 'dropout') {
                $reasons->add($log->dropoutReason ? 'reason:' . $log->dropout_reason_id : 'missing', 'dropouts', $gender, $id);
            }
        }

        return $this->package($grid, [
            'previous_session' => $previous->name_en,
            'extra_tables' => [$this->packageTable($reasons, 'Dropouts by reason', 'কারণভিত্তিক ঝরে পড়া')],
        ]);
    }

    private function packageTable(Grid $grid, string $titleEn, string $titleBn): array
    {
        return array_merge(['title_en' => $titleEn, 'title_bn' => $titleBn, 'show_row_totals' => false, 'notice' => null, 'reference' => null, 'pass_rates' => null], $grid->toArray());
    }
}
