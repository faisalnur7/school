<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\StudentAcademicInformation;

/** Report 4: students by religion, in the BANBEIS column order. */
class Report04ByReligion extends AbstractReport
{
    protected bool $reconciles = true;

    /** religion id => [English, Bangla], in BANBEIS order. */
    public const COLUMNS = [
        Student::ISLAM => ['Islam', 'ইসলাম'],
        Student::HINDU => ['Hinduism', 'হিন্দু'],
        Student::BUDDHIST => ['Buddhism', 'বৌদ্ধ'],
        Student::CHRISTIAN => ['Christianity', 'খ্রিস্টান'],
        Student::OTHERS => ['Others', 'অন্যান্য'],
    ];

    public function number(): int { return 4; }

    public function titleEn(): string { return 'Students by religion'; }

    public function titleBn(): string { return 'ধর্মভিত্তিক শিক্ষার্থী'; }

    public function fieldLabelEn(): string { return 'Religion'; }

    public function fieldLabelBn(): string { return 'ধর্ম'; }

    protected function fieldValue(StudentAcademicInformation $e): string
    {
        $column = self::COLUMNS[(int) $e->student?->religion] ?? null;

        return $column ? self::labelOf(...$column) : __('Not recorded');
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $grid = new Grid();
        foreach (self::COLUMNS as $id => [$en, $bn]) {
            $grid->group('religion:' . $id, $en, $bn);
        }
        $grid->group('missing', self::NOT_RECORDED_EN, self::NOT_RECORDED_BN, ['missing' => true]);
        $this->addClassRows($grid, $showEmpty);

        foreach ($this->census->for($session) as $e) {
            $religion = (int) $e->student?->religion;
            $grid->add('class:' . $e->school_class_id, isset(self::COLUMNS[$religion]) ? 'religion:' . $religion : 'missing', $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid);
    }
}
