<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\DisabilityType;
use App\Models\StudentAcademicInformation;

/**
 * Report 7: students with a disability, by type. A student with two or more types counts once,
 * under "Multiple". The class total from Report 1 is shown beside each row for reference.
 */
class Report07Disabilities extends AbstractReport
{
    public function number(): int { return 7; }

    public function titleEn(): string { return 'Students with disabilities, by type'; }

    public function titleBn(): string { return 'ধরনভিত্তিক প্রতিবন্ধী শিক্ষার্থী'; }

    public function fieldLabelEn(): string { return 'Disability types'; }

    public function fieldLabelBn(): string { return 'প্রতিবন্ধিতার ধরন'; }

    protected function fieldValue(StudentAcademicInformation $e): string
    {
        $types = $e->student->disabilityTypes;

        return $types->isEmpty() ? __('Type not recorded') : $types->map->label()->implode(', ');
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $disabled = $this->census->for($session)->filter(fn ($e) => (bool) $e->student?->disable);
        $multiple = DisabilityType::query()->whereRaw('LOWER(name) = ?', ['multiple'])->first();
        $multipleKey = $multiple ? 'type:' . $multiple->id : 'type:multiple';

        $columnOf = function (StudentAcademicInformation $e) use ($multipleKey) {
            $types = $e->student->disabilityTypes;

            return match (true) {
                $types->isEmpty() => 'missing',
                $types->count() > 1 => $multipleKey,
                default => 'type:' . $types->first()->id,
            };
        };
        $used = $disabled->map(fn ($e) => $e->student->disabilityTypes->count() === 1 ? $e->student->disabilityTypes->first()->id : null)
            ->filter()->push($multiple?->id)->filter()->unique()->values()->all();

        $grid = new Grid();
        foreach ($this->lookupItems(DisabilityType::class, $used) as $type) {
            $grid->group('type:' . $type->id, $type->name, $type->bn_name ?: $type->name);
        }
        if (! $multiple) {
            $grid->group('type:multiple', 'Multiple', 'বহুমাত্রিক');
        }
        $grid->group('missing', 'Type not recorded', 'ধরনের তথ্য নেই', ['missing' => true]);
        $this->addClassRows($grid, $showEmpty);

        foreach ($disabled as $e) {
            $grid->add('class:' . $e->school_class_id, $columnOf($e), $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid, ['reference' => $this->masterReference($session)]);
    }
}
