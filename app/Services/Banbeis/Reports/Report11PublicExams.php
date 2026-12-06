<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\PublicExamCandidate;
use App\Models\StudentAcademicInformation;
use Illuminate\Support\Collection;

/**
 * Report 11: public exams of the session from public_exam_candidates (not the census population).
 * For each exam with candidates: one row per group (JSC/JDC: "No group"), then an exam total row;
 * Registered / Appeared / Passed by gender, and the pass rate (passed ÷ appeared).
 */
class Report11PublicExams extends AbstractReport
{
    public const COLUMNS = [
        'registered' => ['Registered', 'নিবন্ধিত'],
        'appeared' => ['Appeared', 'অংশগ্রহণকারী'],
        'passed' => ['Passed', 'উত্তীর্ণ'],
    ];

    public function number(): int { return 11; }

    public function titleEn(): string { return 'Public exams'; }

    public function titleBn(): string { return 'পাবলিক পরীক্ষা'; }

    public function fieldLabelEn(): string { return 'Exam · Result'; }

    public function fieldLabelBn(): string { return 'পরীক্ষা · ফলাফল'; }

    private function candidates(AcademicSession $session): Collection
    {
        return PublicExamCandidate::query()
            ->where('academic_session_id', $session->id)
            ->with(['student:id,student_cid,full_name_en,full_name_bn,gender', 'group'])
            ->orderBy('id')
            ->get();
    }

    public function drillDown(AcademicSession $session, array $ids): Collection
    {
        $candidates = PublicExamCandidate::query()->where('academic_session_id', $session->id)->whereIn('id', $ids)
            ->with(['student:id,student_cid,full_name_en,full_name_bn,gender'])->orderBy('id')->get();
        $enrolments = StudentAcademicInformation::query()->where('academic_session_id', $session->id)
            ->whereIn('student_id', $candidates->pluck('student_id'))
            ->with(['student:id,student_cid,full_name_en,full_name_bn', 'schoolClass:id,name_en,name_bn', 'section:id,name_en,name_bn'])
            ->orderBy('id')->get()->keyBy('student_id');

        return $candidates->map(function (PublicExamCandidate $c) use ($enrolments) {
            $field = collect([
                $c->exam,
                $c->registration_no ? __('Reg.') . ' ' . $c->registration_no : null,
                $c->result_status ? __(ucfirst($c->result_status)) . ($c->gpa !== null ? ' (GPA ' . $c->gpa . ')' : '') : ($c->has_appeared ? __('Appeared') : __('Not appeared')),
            ])->filter()->implode(' · ');
            $enrolment = $enrolments->get($c->student_id) ?? new StudentAcademicInformation(['student_id' => $c->student_id]);
            $enrolment->setRelation('student', $c->student);

            return $this->listItem($enrolment, $field);
        })->values();
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $grid = new Grid();
        foreach (self::COLUMNS as $key => [$en, $bn]) {
            $grid->group($key, $en, $bn);
        }

        $candidates = $this->candidates($session)->groupBy('exam');
        $groups = Report03ByGroup::orderedGroups();
        $rowsOf = [];

        foreach (PublicExamCandidate::EXAMS as $exam) {
            $items = $candidates->get($exam);
            if (! $items) {
                continue;
            }
            $groupless = in_array($exam, PublicExamCandidate::GROUPLESS_EXAMS, true);
            $usedGroups = $items->pluck('group_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();

            if ($groupless) {
                $grid->row("exam:{$exam}/group:none", "{$exam} · No group", "{$exam} · বিভাগ নেই", ['level' => 1, 'keep' => true]);
            }
            foreach ($groups as $group) {
                if (in_array($group->id, $usedGroups, true) || (! $groupless && (int) $group->status === 1)) {
                    $grid->row("exam:{$exam}/group:{$group->id}", "{$exam} · {$group->name_en}", "{$exam} · " . ($group->name_bn ?: $group->name_en), ['level' => 1, 'keep' => true]);
                }
            }
            if (! $groupless) {
                $grid->row("exam:{$exam}/group:missing", "{$exam} · Group not recorded", "{$exam} · বিভাগের তথ্য নেই", ['level' => 1, 'missing' => true]);
            }
            $grid->row("exam:{$exam}", "{$exam} (total)", "{$exam} (মোট)", ['subtotal' => true, 'keep' => true]);

            foreach ($items as $c) {
                $groupKey = $c->group_id && $groups->contains('id', $c->group_id) ? $c->group_id : ($groupless ? 'none' : 'missing');
                $gender = $c->student?->gender !== null ? (int) $c->student->gender : null;
                foreach (["exam:{$exam}/group:{$groupKey}", "exam:{$exam}"] as $row) {
                    $rowsOf[$row] = true;
                    if ($c->is_registered) {
                        $grid->add($row, 'registered', $gender, $c->id);
                    }
                    if ($c->has_appeared) {
                        $grid->add($row, 'appeared', $gender, $c->id);
                    }
                    if ($c->result_status === 'passed') {
                        $grid->add($row, 'passed', $gender, $c->id);
                    }
                }
            }
        }

        $data = $grid->toArray();
        $passRates = [];
        foreach ($data['rows'] as $row) {
            $appeared = $data['cells'][$row['key']]['appeared']['total'] ?? 0;
            $passed = $data['cells'][$row['key']]['passed']['total'] ?? 0;
            $passRates[$row['key']] = $appeared > 0 ? round($passed / $appeared * 100, 1) : null;
        }

        return $this->package($grid, [
            // A candidate is in Registered, Appeared and Passed at once, so the header shows Registered only.
            'headline' => $data['column_totals']['registered'] ?? ['boy' => 0, 'girl' => 0, 'total' => 0],
            'headline_label_en' => 'Registered',
            'headline_label_bn' => 'নিবন্ধিত',
            'pass_rates' => $passRates,
            'show_row_totals' => false,
            'notice' => $candidates->isEmpty() ? 'No public exam candidates entered for this session' : null,
        ]);
    }
}
