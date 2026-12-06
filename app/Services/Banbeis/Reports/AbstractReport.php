<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\LookupModel;
use App\Models\SchoolClass;
use App\Models\StudentAcademicInformation;
use App\Services\Banbeis\CensusPopulation;
use Illuminate\Support\Collection;

/** Shared parts of the BANBEIS reports: class rows, labels, packaging and the drill-down list. */
abstract class AbstractReport implements BanbeisReport
{
    public const NOT_RECORDED_EN = 'Not recorded';
    public const NOT_RECORDED_BN = 'তথ্য নেই';

    /** Whole-population reports add up to Report 1; subsets and other years don't. */
    protected bool $reconciles = false;

    public function __construct(protected CensusPopulation $census)
    {
    }

    /** Header of the "field" column in the drill-down list. */
    public function fieldLabelEn(): string
    {
        return 'Class';
    }

    public function fieldLabelBn(): string
    {
        return 'শ্রেণি';
    }

    /** The value of the field this report is about, for one enrolment in the drill-down. */
    protected function fieldValue(StudentAcademicInformation $enrolment): string
    {
        return (string) $enrolment->schoolClass?->name_en;
    }

    public function drillDown(AcademicSession $session, array $ids): Collection
    {
        $wanted = array_flip($ids);

        return $this->census->for($session)
            ->filter(fn (StudentAcademicInformation $e) => isset($wanted[$e->id]))
            ->map(fn (StudentAcademicInformation $e) => $this->listItem($e, $this->fieldValue($e)))
            ->values();
    }

    protected function listItem(StudentAcademicInformation $e, string $field): array
    {
        $bn = app()->getLocale() === 'bn';

        return [
            'student_id' => $e->student_id,
            'student_cid' => $e->student?->student_cid,
            'name' => ($bn && filled($e->student?->full_name_bn)) ? $e->student->full_name_bn : $e->student?->full_name_en,
            'class' => $e->schoolClass ? self::labelOf($e->schoolClass->name_en, $e->schoolClass->name_bn) : null,
            'section' => $e->section ? self::labelOf($e->section->name_en, $e->section->name_bn) : null,
            'roll' => $e->roll,
            'field' => $field,
        ];
    }

    protected static function labelOf(?string $en, ?string $bn): string
    {
        return app()->getLocale() === 'bn' && filled($bn) ? $bn : (string) $en;
    }

    /** Every class in display order. */
    protected function classes(): Collection
    {
        return SchoolClass::query()->orderBy('order')->orderBy('id')->get(['id', 'name_en', 'name_bn', 'order', 'status']);
    }

    /** One row per class ("class:{id}"); empty active classes stay only when $showEmpty. */
    protected function addClassRows(Grid $grid, bool $showEmpty, ?array $onlyClassIds = null): void
    {
        foreach ($this->classes() as $class) {
            if ($onlyClassIds !== null && ! in_array($class->id, $onlyClassIds, true)) {
                continue;
            }
            $grid->row('class:' . $class->id, $class->name_en, $class->name_bn ?: $class->name_en, [
                'keep' => $showEmpty && (int) $class->status === 1,
                'class_id' => $class->id,
            ]);
        }
    }

    /** Lookup items in sort order: active ones always, inactive ones only when in use. */
    protected function lookupItems(string $model, array $usedIds): Collection
    {
        /** @var class-string<LookupModel> $model */
        return $model::query()->ordered()->get()
            ->filter(fn (LookupModel $item) => $item->isActive() || in_array($item->id, $usedIds, true))
            ->values();
    }

    protected function genderOf(StudentAcademicInformation $e): ?int
    {
        return $e->student?->gender !== null ? (int) $e->student->gender : null;
    }

    /** Report 1's class × gender totals, keyed by class row, to show beside a subset report. */
    protected function masterReference(AcademicSession $session): array
    {
        $reference = [];
        foreach ($this->census->for($session) as $e) {
            $gender = match ($this->genderOf($e)) { 1 => 'boy', 2 => 'girl', default => null };
            if (! $gender) {
                continue;
            }
            $row = 'class:' . $e->school_class_id;
            $reference[$row] ??= ['boy' => 0, 'girl' => 0, 'total' => 0];
            $reference[$row][$gender]++;
            $reference[$row]['total']++;
        }

        return $reference;
    }

    protected function package(Grid $grid, array $extra = []): array
    {
        $table = $grid->toArray();

        return array_merge([
            'number' => $this->number(),
            'title_en' => $this->titleEn(),
            'title_bn' => $this->titleBn(),
            'reconciles_with_master' => $this->reconciles,
            // 'all': every class adds up to Report 1; 'listed_classes': only the classes in this report do.
            'reconciles_scope' => 'all',
            // The Boy / Girl / Total shown in the page header; a report whose columns overlap picks one.
            'headline' => $table['grand_total'],
            'headline_label_en' => null,
            'headline_label_bn' => null,
            'notice' => null,
            'reference' => null,
            'extra_tables' => [],
            'pass_rates' => null,
            'show_row_totals' => true,
            'field_label_en' => $this->fieldLabelEn(),
            'field_label_bn' => $this->fieldLabelBn(),
        ], $table, $extra);
    }
}
