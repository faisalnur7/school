<?php

namespace App\Services\Banbeis\Reports;

use App\Models\Student;

/**
 * Builds one BANBEIS table: ordered rows and column groups, each cell split Boy / Girl / Total.
 * Records which enrolment (or candidate) ids went into each cell, so a number can be opened
 * to the exact students behind it.
 *
 * Rows and groups marked `missing` (the "Not recorded" ones) only show when non-zero.
 * Other rows and groups show when non-zero or marked `keep`. Subtotal rows are left out
 * of column totals and class totals.
 */
final class Grid
{
    public const GENDERS = ['boy', 'girl'];

    private array $rows = [];
    private array $groups = [];
    /** @var array<string, array<string, array<string, array<int, true>>>> row → group → gender → ids */
    private array $members = [];
    private array $classOf = [];
    private array $ungendered = [];

    public function row(string $key, string $labelEn, string $labelBn, array $extra = []): self
    {
        $this->rows[$key] ??= array_merge(
            ['key' => $key, 'label_en' => $labelEn, 'label_bn' => $labelBn, 'missing' => false, 'subtotal' => false, 'level' => 0, 'keep' => false],
            $extra,
        );

        return $this;
    }

    public function group(string $key, string $labelEn, string $labelBn, array $extra = []): self
    {
        $this->groups[$key] ??= array_merge(
            ['key' => $key, 'label_en' => $labelEn, 'label_bn' => $labelBn, 'missing' => false, 'keep' => true],
            $extra,
        );

        return $this;
    }

    public function hasGroup(string $key): bool
    {
        return isset($this->groups[$key]);
    }

    public function add(string $row, string $group, ?int $gender, int $id, ?int $classId = null): void
    {
        $key = match ($gender) {
            Student::MALE => 'boy',
            Student::FEMALE => 'girl',
            default => null,
        };
        if ($key === null) {
            $this->ungendered[$id] = true;

            return;
        }

        $this->members[$row][$group][$key][$id] = true;
        if ($classId !== null && ! ($this->rows[$row]['subtotal'] ?? false)) {
            $this->classOf[$id] = $classId;
        }
    }

    public function toArray(): array
    {
        $count = fn (string $row, string $group, string $gender) => count($this->members[$row][$group][$gender] ?? []);
        $rowSum = fn (string $row) => array_sum(array_map(fn ($group) => $count($row, $group, 'boy') + $count($row, $group, 'girl'), array_keys($this->groups)));
        $groupSum = fn (string $group) => array_sum(array_map(fn ($row) => $this->rows[$row]['subtotal'] ? 0 : $count($row, $group, 'boy') + $count($row, $group, 'girl'), array_keys($this->rows)));

        $rows = array_filter($this->rows, fn ($row) => $rowSum($row['key']) > 0 || ($row['keep'] && ! $row['missing']));
        $groups = array_filter($this->groups, fn ($group) => $groupSum($group['key']) > 0 || ($group['keep'] && ! $group['missing']));

        $zero = ['boy' => 0, 'girl' => 0, 'total' => 0];
        $cells = $rowTotals = $members = [];
        $columnTotals = array_fill_keys(array_keys($groups), $zero);
        $grand = $zero;
        $classTotals = [];

        foreach ($rows as $rowKey => $row) {
            $rowTotals[$rowKey] = $zero;
            foreach ($groups as $groupKey => $group) {
                $cell = $zero;
                foreach (self::GENDERS as $gender) {
                    $ids = array_keys($this->members[$rowKey][$groupKey][$gender] ?? []);
                    $cell[$gender] = count($ids);
                    if ($ids) {
                        $members[$rowKey][$groupKey][$gender] = $ids;
                    }
                    if (! $row['subtotal']) {
                        foreach ($ids as $id) {
                            if (isset($this->classOf[$id])) {
                                $classTotals[$this->classOf[$id]][$gender][$id] = true;
                            }
                        }
                    }
                }
                $cell['total'] = $cell['boy'] + $cell['girl'];
                $cells[$rowKey][$groupKey] = $cell;
                foreach (['boy', 'girl', 'total'] as $g) {
                    $rowTotals[$rowKey][$g] += $cell[$g];
                    if (! $row['subtotal']) {
                        $columnTotals[$groupKey][$g] += $cell[$g];
                        $grand[$g] += $cell[$g];
                    }
                }
            }
        }

        ksort($classTotals);
        $classTotals = array_map(function (array $byGender) {
            $boy = count($byGender['boy'] ?? []);
            $girl = count($byGender['girl'] ?? []);

            return ['boy' => $boy, 'girl' => $girl, 'total' => $boy + $girl];
        }, $classTotals);

        $strip = fn (array $item) => array_diff_key($item, ['keep' => true]);

        return [
            'rows' => array_values(array_map($strip, $rows)),
            'column_groups' => array_values(array_map($strip, $groups)),
            'cells' => $cells,
            'row_totals' => $rowTotals,
            'column_totals' => $columnTotals,
            'grand_total' => $grand,
            'class_totals' => $classTotals,
            'members' => $members,
            'ungendered' => count($this->ungendered),
        ];
    }
}
