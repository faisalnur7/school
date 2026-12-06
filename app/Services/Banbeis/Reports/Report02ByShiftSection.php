<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\StudentAcademicInformation;

/**
 * Report 2: class → shift → section, with a subtotal row per class. A section without a shift
 * shows as just "Class · Section" (schools without shifts never see them); a student without a
 * section goes under a highlighted "No section".
 */
class Report02ByShiftSection extends AbstractReport
{
    protected bool $reconciles = true;

    public function number(): int { return 2; }

    public function titleEn(): string { return 'Students by class, shift, section and gender'; }

    public function titleBn(): string { return 'শ্রেণি, শিফট, শাখা ও লিঙ্গভিত্তিক শিক্ষার্থী'; }

    public function fieldLabelEn(): string { return 'Shift · Section'; }

    public function fieldLabelBn(): string { return 'শিফট · শাখা'; }

    protected function fieldValue(StudentAcademicInformation $e): string
    {
        return collect([
            $e->section?->shift?->label(),
            $e->section ? self::labelOf($e->section->name_en, $e->section->name_bn) : __('No section'),
        ])->filter()->implode(' · ');
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $grid = (new Grid())->group('students', 'Students', 'শিক্ষার্থী');
        $byClass = $this->census->for($session)->groupBy('school_class_id');

        foreach ($this->classes() as $class) {
            $enrolments = $byClass->get($class->id, collect());
            $classEn = $class->name_en;
            $classBn = $class->name_bn ?: $class->name_en;

            $details = $enrolments
                ->groupBy(fn (StudentAcademicInformation $e) => ($e->section?->shift_id ?? 'none') . '/' . ($e->section_id ?? 'none'))
                ->sortBy(fn ($items) => [
                    $items->first()->section?->shift ? 0 : 1,
                    $items->first()->section?->shift?->sort_order ?? PHP_INT_MAX,
                    $items->first()->section ? 0 : 1,
                    $items->first()->section?->name_en ?? '',
                ]);

            foreach ($details as $items) {
                $section = $items->first()->section;
                $shift = $section?->shift;
                $key = sprintf('class:%d/shift:%s/section:%s', $class->id, $shift?->id ?? 'none', $section?->id ?? 'none');
                $grid->row($key,
                    collect([$classEn, $shift?->name, $section?->name_en ?? 'No section'])->filter()->implode(' · '),
                    collect([$classBn, $shift ? ($shift->bn_name ?: $shift->name) : null, $section ? ($section->name_bn ?: $section->name_en) : 'শাখা নেই'])->filter()->implode(' · '),
                    ['level' => 1, 'class_id' => $class->id, 'missing' => ! $section],
                );
                foreach ($items as $e) {
                    $grid->add($key, 'students', $this->genderOf($e), $e->id, $e->school_class_id);
                }
            }

            $subtotal = 'class:' . $class->id;
            $grid->row($subtotal, "{$classEn} (total)", "{$classBn} (মোট)", [
                'subtotal' => true, 'class_id' => $class->id, 'keep' => $showEmpty && (int) $class->status === 1,
            ]);
            foreach ($enrolments as $e) {
                $grid->add($subtotal, 'students', $this->genderOf($e), $e->id);
            }
        }

        return $this->package($grid);
    }
}
