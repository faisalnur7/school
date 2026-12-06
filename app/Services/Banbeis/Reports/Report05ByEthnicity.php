<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\EthnicGroup;
use App\Models\StudentAcademicInformation;

/**
 * Report 5: not a minority, each ethnic group with students, and minority students whose group
 * isn't recorded. A student with an ethnic group counts under it even if the minority box is unticked.
 */
class Report05ByEthnicity extends AbstractReport
{
    protected bool $reconciles = true;

    public function number(): int { return 5; }

    public function titleEn(): string { return 'Students by category / ethnic minority'; }

    public function titleBn(): string { return 'ক্ষুদ্র নৃ-গোষ্ঠীভিত্তিক শিক্ষার্থী'; }

    public function fieldLabelEn(): string { return 'Ethnic group'; }

    public function fieldLabelBn(): string { return 'নৃ-গোষ্ঠী'; }

    protected function fieldValue(StudentAcademicInformation $e): string
    {
        return match ($this->columnOf($e)) {
            'ethnic:none' => __('Not minority'),
            'ethnic:missing' => __('Minority – group not recorded'),
            default => $e->student->ethnicGroup->label(),
        };
    }

    private function columnOf(StudentAcademicInformation $e): string
    {
        if ($e->student?->ethnic_group_id && $e->student->ethnicGroup) {
            return 'ethnic:' . $e->student->ethnic_group_id;
        }

        return $e->student?->is_ethnic_minority ? 'ethnic:missing' : 'ethnic:none';
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $population = $this->census->for($session);
        $used = $population->map(fn ($e) => $e->student?->ethnic_group_id)->filter()->map(fn ($id) => (int) $id)->unique()->all();

        $grid = (new Grid())->group('ethnic:none', 'Not minority', 'ক্ষুদ্র নৃ-গোষ্ঠী নয়');
        foreach (EthnicGroup::query()->whereIn('id', $used)->ordered()->get() as $group) {
            $grid->group('ethnic:' . $group->id, $group->name, $group->bn_name ?: $group->name);
        }
        $grid->group('ethnic:missing', 'Minority – group not recorded', 'ক্ষুদ্র নৃ-গোষ্ঠী – গোষ্ঠীর তথ্য নেই', ['missing' => true]);
        $this->addClassRows($grid, $showEmpty);

        foreach ($population as $e) {
            $grid->add('class:' . $e->school_class_id, $this->columnOf($e), $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid);
    }
}
