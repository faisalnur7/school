<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\StudentAcademicInformation;
use App\Support\Banbeis\Age;
use App\Support\Banbeis\Num;
use Carbon\CarbonInterface;

/**
 * Report 6: completed years of age on the age reference date (rows, at least 9–18) by class
 * (column groups) and gender, plus "DOB not recorded".
 */
class Report06ByAge extends AbstractReport
{
    protected bool $reconciles = true;

    private ?CarbonInterface $ageDate = null;

    public function number(): int { return 6; }

    public function titleEn(): string { return 'Students by age, class and gender'; }

    public function titleBn(): string { return 'বয়স, শ্রেণি ও লিঙ্গভিত্তিক শিক্ষার্থী'; }

    public function fieldLabelEn(): string { return 'Date of birth (age)'; }

    public function fieldLabelBn(): string { return 'জন্মতারিখ (বয়স)'; }

    protected function fieldValue(StudentAcademicInformation $e): string
    {
        $dob = $e->student?->date_of_birth;
        if (! $dob) {
            return __('DOB not recorded');
        }
        $age = $this->ageDate ? ' (' . Age::completedYears($dob, $this->ageDate) . ')' : '';

        return Num::digits($dob->format('d M Y') . $age);
    }

    public function drillDown(AcademicSession $session, array $ids): \Illuminate\Support\Collection
    {
        $this->ageDate = $this->census->survey($session)?->age_reference_date;

        return parent::drillDown($session, $ids);
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $population = $this->census->for($session);
        $ageDate = $this->census->survey($session)?->age_reference_date;

        $ages = [];
        foreach ($population as $e) {
            $ages[$e->id] = ($ageDate && $e->student?->date_of_birth) ? Age::completedYears($e->student->date_of_birth, $ageDate) : null;
        }
        $known = array_filter($ages, fn ($age) => $age !== null);
        $from = min(9, $known ? min($known) : 9);
        $to = max(18, $known ? max($known) : 18);

        $grid = new Grid();
        for ($age = $from; $age <= $to; $age++) {
            $grid->row('age:' . $age, "{$age} years", Num::bangla((string) $age) . ' বছর', ['keep' => true]);
        }
        $grid->row('missing', 'DOB not recorded', 'জন্মতারিখের তথ্য নেই', ['missing' => true]);
        foreach ($this->classes() as $class) {
            $grid->group('class:' . $class->id, $class->name_en, $class->name_bn ?: $class->name_en, ['keep' => $showEmpty && (int) $class->status === 1]);
        }

        foreach ($population as $e) {
            $row = $ages[$e->id] === null ? 'missing' : 'age:' . $ages[$e->id];
            $grid->add($row, 'class:' . $e->school_class_id, $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid, ['age_reference_date' => $ageDate?->toDateString()]);
    }
}
