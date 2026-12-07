{{-- The strength table: used by the Student Strength page and by Annual Survey Report 10. Needs $report from StudentStrengthReport::build(). --}}
@php
$columns = [
    'prev' => [__('Students'), $report['previous'] ? $report['previous']->name_en : __('last year')],
    'prev_dropout' => [__('Dropout'), $report['previous'] ? $report['previous']->name_en : __('last year')],
    'available' => [__('Available'), __('= students − dropout')],
    'seat' => [__('Seat confirmation'), __('promoted or kept back')],
    'forms' => [__('Form sale'), __('counter + online')],
    'fresh' => [__('New admitted'), $report['session']->name_en],
    'total' => [__('Re-admitted & new'), __('= seat + new')],
    'dropout' => [__('Dropout'), $report['session']->name_en],
    'other_left' => [__('Other left'), __('transfer, withdraw, expel, graduate')],
    'present' => [__('Present total'), __('= re-admitted & new − left')],
];
$calculated = ['available', 'total', 'present'];
$cell = fn ($value) => $value === null ? '—' : \App\Support\Banbeis\Num::format($value);
@endphp
<div class="ds-table-wrap">
    <table class="ds-table ds-table--compact">
        <thead>
            <tr>
                <th>{{ __('No.') }}</th>
                <th data-stack-title>{{ __('Class') }}</th>
                @foreach($columns as $key => [$label, $hint])
                    <th class="ds-num" @if(in_array($key, $calculated, true)) style="background: var(--c-surface-muted);" @endif>
                        {{ $label }}<span class="ds-sub" style="font-weight: 400; text-transform: none; letter-spacing: 0;">{{ $hint }}</span>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $row)
                <tr>
                    <td class="ds-muted">{{ $loop->iteration }}</td>
                    <td><strong>{{ $row['name'] }}</strong></td>
                    @foreach(array_keys($columns) as $key)
                        <td class="ds-num {{ $row[$key] === 0 || $row[$key] === null ? 'ds-muted' : '' }}"
                            @if(in_array($key, $calculated, true)) style="background: var(--c-surface-muted);{{ $key === 'present' ? ' font-weight: 700;' : '' }}" @endif>{{ $cell($row[$key]) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 2 }}" class="ds-table__empty">{{ __('No students or form sales in this session yet.') }}</td></tr>
            @endforelse
        </tbody>
        @if($report['rows']->isNotEmpty())
            <tfoot>
                <tr>
                    <td></td>
                    <td>{{ __('Total') }}</td>
                    @foreach(array_keys($columns) as $key)
                        <td class="ds-num">{{ $cell($report['totals'][$key]) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</div>
