<?php

namespace App\Services\Banbeis\Reports;

use App\Models\AcademicSession;
use App\Models\Group;
use App\Models\StudentAcademicInformation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Report 3: students by group (Science / Humanities / Business Studies), for the classes that
 * have groups. Groups aren't linked to classes, so a class "has groups" when it has
 * group-specific subjects or a counted student with a group.
 */
class Report03ByGroup extends AbstractReport
{
    protected bool $reconciles = true;

    /** Display order of the usual groups; any other group follows by id. */
    public const GROUP_ORDER = ['science', 'humanities', 'business studies'];

    public function number(): int { return 3; }

    public function titleEn(): string { return 'Students by group (Class 9–10)'; }

    public function titleBn(): string { return 'বিভাগভিত্তিক শিক্ষার্থী (নবম–দশম শ্রেণি)'; }

    public function fieldLabelEn(): string { return 'Group'; }

    public function fieldLabelBn(): string { return 'বিভাগ'; }

    protected function fieldValue(StudentAcademicInformation $e): string
    {
        return $e->group ? self::labelOf($e->group->name_en, $e->group->name_bn) : __('Not recorded');
    }

    /** Groups in display order: Science, Humanities, Business Studies, then the rest by id. */
    public static function orderedGroups(): Collection
    {
        return Group::query()->orderBy('id')->get()->sortBy(function (Group $group) {
            $position = array_search(strtolower(trim($group->name_en)), self::GROUP_ORDER, true);

            return [$position === false ? count(self::GROUP_ORDER) : $position, $group->id];
        })->values();
    }

    public function build(AcademicSession $session, bool $showEmpty = false): array
    {
        $population = $this->census->for($session);
        $classIds = DB::table('subject_class_assignments')->whereNotNull('group_id')->distinct()->pluck('school_class_id')
            ->merge($population->whereNotNull('group_id')->pluck('school_class_id'))
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
        $usedGroups = $population->pluck('group_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();

        $grid = new Grid();
        foreach (self::orderedGroups() as $group) {
            if ((int) $group->status === 1 || in_array($group->id, $usedGroups, true)) {
                $grid->group('group:' . $group->id, $group->name_en, $group->name_bn ?: $group->name_en);
            }
        }
        $grid->group('missing', self::NOT_RECORDED_EN, self::NOT_RECORDED_BN, ['missing' => true]);
        $this->addClassRows($grid, $showEmpty, $classIds);

        foreach ($population->whereIn('school_class_id', $classIds) as $e) {
            $grid->add('class:' . $e->school_class_id, $e->group_id && $grid->hasGroup('group:' . $e->group_id) ? 'group:' . $e->group_id : 'missing', $this->genderOf($e), $e->id, $e->school_class_id);
        }

        return $this->package($grid, ['reconciles_scope' => 'listed_classes']);
    }
}
