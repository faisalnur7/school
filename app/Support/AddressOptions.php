<?php

namespace App\Support;

use App\Models\District;
use App\Models\PoliceStation;
use App\Models\PostOffice;
use Illuminate\Support\Collection;

/**
 * Options for the cascading address dropdowns (division → district → police
 * station → post office) on a form's first render.
 *
 * Forms used to list every district, police station and all ~4,500 post
 * offices, which made each student form over 1 MB. A dropdown now starts with
 * only the children of its selected parent, and the page's script loads the
 * rest when a parent changes. Each saved choice is kept in its list even when
 * it doesn't belong to its parent (older records), so editing a student never
 * silently clears it.
 */
class AddressOptions
{
    private const LEVELS = ['division_id', 'district_id', 'police_station_id', 'post_office_id'];

    /**
     * @param  array<string, array<string, mixed>>  $selections  per address kind (e.g. 'present', 'permanent'):
     *                                                            the chosen division_id, district_id, police_station_id, post_office_id
     * @param  string  $orderBy  'id' (the order the script's loaders use) or 'name'
     * @return array<string, array{districts: Collection, policeStations: Collection, postOffices: Collection}>
     */
    public static function forSelections(array $selections, string $orderBy = 'id'): array
    {
        $chosen = [];
        foreach (self::LEVELS as $level) {
            $chosen[$level] = collect($selections)
                ->pluck($level)
                ->filter(fn ($id) => filled($id) && is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        // One query per level, for every kind together: children of any chosen parent, plus any chosen row.
        $districts = self::rows(District::query(), 'division_id', $chosen['division_id'], $chosen['district_id'], $orderBy);
        $policeStations = self::rows(PoliceStation::query(), 'district_id', $chosen['district_id'], $chosen['police_station_id'], $orderBy);
        $postOffices = self::rows(PostOffice::query(), 'police_station_id', $chosen['police_station_id'], $chosen['post_office_id'], $orderBy);

        $options = [];
        foreach ($selections as $kind => $selected) {
            $options[$kind] = [
                'districts' => self::forParent($districts, 'division_id', $selected['division_id'] ?? null, $selected['district_id'] ?? null),
                'policeStations' => self::forParent($policeStations, 'district_id', $selected['district_id'] ?? null, $selected['police_station_id'] ?? null),
                'postOffices' => self::forParent($postOffices, 'police_station_id', $selected['police_station_id'] ?? null, $selected['post_office_id'] ?? null),
            ];
        }

        return $options;
    }

    /**
     * The chosen values for each kind, read from old input first (a failed save) and then from $values.
     *
     * @param  array<int, string>  $kinds
     * @param  array<string, mixed>|object|null  $values  a model or array with present_division_id etc.
     * @return array<string, array<string, mixed>>
     */
    public static function selectionsFrom(array $kinds, array|object|null $values): array
    {
        $selections = [];
        foreach ($kinds as $kind) {
            foreach (self::LEVELS as $level) {
                $key = $kind.'_'.$level;
                $saved = is_array($values) ? ($values[$key] ?? null) : ($values?->{$key} ?? null);
                $selections[$kind][$level] = old($key, $saved);
            }
        }

        return $selections;
    }

    private static function rows($query, string $parentColumn, array $parentIds, array $ids, string $orderBy): Collection
    {
        if ($parentIds === [] && $ids === []) {
            return collect();
        }

        return $query
            ->where(fn ($q) => $q->whereIn($parentColumn, $parentIds)->orWhereIn('id', $ids))
            ->orderBy($orderBy === 'name' ? 'name' : 'id')
            ->get();
    }

    private static function forParent(Collection $rows, string $parentColumn, $parentId, $selectedId): Collection
    {
        return $rows
            ->filter(fn ($row) => (filled($parentId) && (int) $row->{$parentColumn} === (int) $parentId)
                || (filled($selectedId) && (int) $row->id === (int) $selectedId))
            ->values();
    }
}
