<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\StudentAcademicInformation;
use App\Support\Banbeis\Age;
use App\Support\Banbeis\Num;
use Carbon\CarbonInterface;

/**
 * Report 6: completed years of age on the age reference date (rows, always 3–20) by class
 * (column groups) and gender, plus "DOB not recorded or invalid" (no birth date, one after the
 * age reference date, or an age under 3 or over 100: all typing mistakes).
 */
class Report06ByAge extends AbstractReport
{
    protected bool $reconciles = true;

    /** Age rows always shown; students outside this range still get a row of their own. */
    public const FIRST_AGE = 3;
    public const LAST_AGE = 20;
    /** Ages outside this range can only come from a mistyped birth date. */
    public const MIN_VALID_AGE = 3;
    public const MAX_VALID_AGE = 100;

    private static function isValidAge(?int $age): bool
    {
        return $age !== null && $age >= self::MIN_VALID_AGE && $age <= self::MAX_VALID_AGE;
    }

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
        $age = $this->ageDate ? Age::completedYears($dob, $this->ageDate) : null;
        if ($age !== null && $age < 0) {
            return Num::date($dob) . ' (' . __('after the age reference date') . ')';
        }
        if ($age !== null && ! self::isValidAge($age)) {
            return Num::date($dob) . ' (' . __('birth year looks wrong') . ')';
        }

        return Num::date($dob) . ($age !== null ? ' (' . Num::digits((string) $age) . ')' : '');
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
            $age = ($ageDate && $e->student?->date_of_birth) ? Age::completedYears($e->student->date_of_birth, $ageDate) : null;
            $ages[$e->id] = self::isValidAge($age) ? $age : null;
        }
        $known = array_filter($ages, fn ($age) => $age !== null);
        $from = min(self::FIRST_AGE, $known ? min($known) : self::FIRST_AGE);
        $to = max(self::LAST_AGE, $known ? max($known) : self::LAST_AGE);

        $grid = new Grid();
        for ($age = $from; $age <= $to; $age++) {
            // 3–20 always show; an older age only shows when a student has it.
            $grid->row('age:' . $age, "{$age} years", Num::bangla((string) $age) . ' বছর', ['keep' => $age >= self::FIRST_AGE && $age <= self::LAST_AGE]);
        }
        $grid->row('missing', 'DOB not recorded or invalid', 'জন্মতারিখের তথ্য নেই বা ভুল', ['missing' => true]);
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
