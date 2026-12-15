<table>
    <thead>
        <tr>
            <th style="width:24%;">{{ __('Class') }}</th>
            <th class="text-right" style="width:9%;">{{ __('Students') }}</th>
            <th class="text-right" style="width:9%;">{{ __('Present') }}</th>
            <th class="text-right" style="width:9%;">{{ __('Absent') }}</th>
            <th class="text-right" style="width:9%;">{{ __('%') }}</th>
            <th style="width:24%;">{{ __('Absent rolls') }}</th>
            <th style="width:16%;">{{ __('Taken by') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>
                    <span class="bold">{{ $row['section']->schoolClass?->name_en }} · {{ $row['section']->name_en }}</span>
                    @if ($label = $row['section']->shiftVersionLabel())
                        <br><span class="muted">{{ $label }}</span>
                    @endif
                </td>
                <td class="text-right">{{ $row['students'] }}</td>
                @if ($row['attendance'])
                    <td class="text-right green">{{ $row['present'] }}</td>
                    <td class="text-right red">{{ $row['absent']->count() }}</td>
                    <td class="text-right">{{ $row['percentage'] === null ? '—' : $row['percentage'].'%' }}</td>
                    <td>{{ $row['absent']->map(fn ($student) => $student['roll'] ?: ($student['name'] ?: '—'))->implode(', ') ?: '—' }}</td>
                    <td>{{ ($row['attendance']->updatedBy ?? $row['attendance']->takenBy)?->name ?? '—' }}</td>
                @else
                    <td class="text-right muted">—</td>
                    <td class="text-right muted">—</td>
                    <td class="text-right muted">—</td>
                    <td class="muted">—</td>
                    <td class="muted">{{ __('Not taken') }}</td>
                @endif
            </tr>
        @empty
            <tr><td colspan="7" class="text-center muted">{{ __('No classes to show for this session.') }}</td></tr>
        @endforelse
        @if ($rows->isNotEmpty())
            <tr>
                <td class="bold">{{ __('Total') }}</td>
                <td class="text-right bold">{{ $totals['students'] }}</td>
                <td class="text-right bold green">{{ $totals['present'] }}</td>
                <td class="text-right bold red">{{ $totals['absent'] }}</td>
                <td class="text-right bold">{{ $totals['present'] + $totals['absent'] > 0 ? round($totals['present'] / ($totals['present'] + $totals['absent']) * 100, 1).'%' : '—' }}</td>
                <td colspan="2" class="bold">{{ __('Attendance taken') }}: {{ $totals['taken'] }}/{{ $totals['sections'] }}</td>
            </tr>
        @endif
    </tbody>
</table>
