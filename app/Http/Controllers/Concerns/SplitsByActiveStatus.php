<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Collection;

/**
 * Active / inactive tabs for the small academic lists (sessions, classes, sections, groups).
 * Display only: it filters an already loaded list and counts each tab from that same list.
 */
trait SplitsByActiveStatus
{
    /**
     * @return array{0: Collection, 1: string, 2: array<string, int>} the rows to show, the chosen tab, the tab counts
     */
    protected function splitByActiveStatus(Collection $items, ?string $requested): array
    {
        $status = in_array($requested, ['active', 'inactive'], true) ? $requested : 'all';

        $tabCounts = [
            'all' => $items->count(),
            'active' => $items->filter(fn ($item) => (bool) $item->status)->count(),
        ];
        $tabCounts['inactive'] = $tabCounts['all'] - $tabCounts['active'];

        $rows = match ($status) {
            'active' => $items->filter(fn ($item) => (bool) $item->status),
            'inactive' => $items->reject(fn ($item) => (bool) $item->status),
            default => $items,
        };

        return [$rows->values(), $status, $tabCounts];
    }
}
