<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;

/** Report 1 (master): students by class and gender. Every whole-population report adds up to this. */
class Report01ByClass extends AbstractReport
{
    public function number(): int { return 1; }

    public function titleEn(): string { return 'Students by class and gender'; }

    public function titleBn(): string { return 'শ্রেণি ও লিঙ্গভিত্তিক শিক্ষার্থী'; }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $grid = (new Grid())->group('students', 'Students', 'শিক্ষার্থী');
        $this->addClassRows($grid, $showEmpty);
        foreach ($this->census->for($session) as $e) {
            $grid->add('class:' . $e->school_class_id, 'students', $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid);
    }
}
