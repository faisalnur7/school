<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\StipendProgramme;
use App\Models\StudentAcademicInformation;

/** Report 10: stipend holders by programme, with the class total for reference. */
class Report10Stipends extends AbstractReport
{
    public function number(): int { return 10; }

    public function titleEn(): string { return 'Stipend holders'; }

    public function titleBn(): string { return 'উপবৃত্তিপ্রাপ্ত শিক্ষার্থী'; }

    public function fieldLabelEn(): string { return 'Stipend programme'; }

    public function fieldLabelBn(): string { return 'উপবৃত্তি কর্মসূচি'; }

    protected function fieldValue(StudentAcademicInformation $e): string
    {
        return $e->stipendProgramme?->label() ?? __('Programme not recorded');
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $holders = $this->census->for($session)->where('is_stipend_holder', true);
        $used = $holders->pluck('stipend_programme_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();

        $grid = new Grid();
        foreach ($this->lookupItems(StipendProgramme::class, $used) as $programme) {
            $grid->group('programme:' . $programme->id, $programme->name, $programme->bn_name ?: $programme->name);
        }
        $grid->group('missing', 'Programme not recorded', 'কর্মসূচির তথ্য নেই', ['missing' => true]);
        $this->addClassRows($grid, $showEmpty);

        foreach ($holders as $e) {
            $column = $e->stipendProgramme ? 'programme:' . $e->stipend_programme_id : 'missing';
            $grid->add('class:' . $e->school_class_id, $column, $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid, ['reference' => $this->masterReference($session)]);
    }
}
