<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Services\StudentStrengthReport;

/**
 * Report 10: the Student Strength Report (last year, seats confirmed, form sales,
 * new admissions, leavers and present total by class) on the survey reference date.
 * It has no Boy/Girl grid; the view draws the strength table instead.
 */
class Report10StudentStrength extends AbstractReport
{
    public function number(): int { return 10; }

    public function titleEn(): string { return 'Student Strength Report'; }

    public function titleBn(): string { return 'শ্রেণিভিত্তিক শিক্ষার্থী সংখ্যা'; }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $survey = $this->census->survey($session);

        return $this->package(new Grid(), [
            'layout' => 'strength',
            'strength' => $survey
                ? app(StudentStrengthReport::class)->build($session, $survey->reference_date, ! $showEmpty, byAdmissionDate: true)
                : null,
        ]);
    }
}
