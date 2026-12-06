<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;

/** Report 8: repeaters (students ticked as repeating their class), with the class total for reference. */
class Report08Repeaters extends AbstractReport
{
    public function number(): int { return 8; }

    public function titleEn(): string { return 'Repeaters'; }

    public function titleBn(): string { return 'পুনরাবৃত্তিকারী শিক্ষার্থী'; }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $grid = (new Grid())->group('repeaters', 'Repeaters', 'পুনরাবৃত্তিকারী');
        $this->addClassRows($grid, $showEmpty);
        foreach ($this->census->for($session)->where('is_repeater', true) as $e) {
            $grid->add('class:' . $e->school_class_id, 'repeaters', $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid, ['reference' => $this->masterReference($session)]);
    }
}
