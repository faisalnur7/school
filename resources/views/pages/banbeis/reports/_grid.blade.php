{{--
    Renders one BANBEIS table (a report, or one of its extra tables).
    $data: the table array; $cellUrl: fn(row, group, gender) => url, or null for no links (print).
--}}
@php
    use App\Support\Banbeis\Num;
    $bn = app()->getLocale() === 'bn';
    $label = fn (array $item) => $bn ? $item['label_bn'] : $item['label_en'];
    $groups = $data['column_groups'];
    $showRowTotals = ($data['show_row_totals'] ?? true) && count($groups) > 1;
    $reference = $data['reference'] ?? null;
    $passRates = $data['pass_rates'] ?? null;
    $genders = ['boy' => __('Boy'), 'girl' => __('Girl'), 'total' => __('Total')];
    // A number, linked to the students behind it. "*" means every row / every column group.
    $link = function (int $n, string $row, string $group, string $gender) use ($cellUrl) {
        if ($n === 0 || ! $cellUrl) {
            return e(Num::format($n));
        }

        return '<a href="' . e($cellUrl($row, $group, $gender)) . '">' . e(Num::format($n)) . '</a>';
    };
    $value = fn (string $row, string $group, string $gender) => $link($data['cells'][$row][$group][$gender] ?? 0, $row, $group, $gender);
@endphp
<div class="ds-table-wrap">
    <table class="ds-table ds-table--compact ds-bgrid" data-no-stack>
        <thead>
            <tr>
                <th rowspan="2">{{ $data['row_header'] ?? __('Class') }}</th>
                @foreach($groups as $group)
                    <th colspan="3" class="ds-num ds-bgrid__group {{ $group['missing'] ? 'ds-bgrid__missing' : '' }}">{{ $label($group) }}</th>
                @endforeach
                @if($showRowTotals)
                    <th colspan="3" class="ds-num ds-bgrid__group ds-bgrid__total">{{ __('Total') }}</th>
                @endif
                @if($reference !== null)
                    <th rowspan="2" class="ds-num ds-bgrid__group">{{ __('Class total') }}<span class="ds-sub">{{ __('for reference') }}</span></th>
                @endif
                @if($passRates !== null)
                    <th rowspan="2" class="ds-num ds-bgrid__group">{{ __('Pass rate') }}</th>
                @endif
            </tr>
            <tr>
                @foreach($groups as $group)
                    @foreach($genders as $g => $gLabel)
                        <th class="ds-num {{ $group['missing'] ? 'ds-bgrid__missing' : '' }} {{ $g === 'boy' ? 'ds-bgrid__first' : '' }}">{{ $gLabel }}</th>
                    @endforeach
                @endforeach
                @if($showRowTotals)
                    @foreach($genders as $g => $gLabel)
                        <th class="ds-num ds-bgrid__total {{ $g === 'boy' ? 'ds-bgrid__first' : '' }}">{{ $gLabel }}</th>
                    @endforeach
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($data['rows'] as $row)
                <tr class="{{ $row['subtotal'] ? 'ds-bgrid__subtotal' : '' }} {{ $row['missing'] ? 'ds-bgrid__missing' : '' }}">
                    <td class="{{ ($row['level'] ?? 0) > 0 ? 'ds-bgrid__indent' : '' }}">{{ $label($row) }}</td>
                    @foreach($groups as $group)
                        @foreach(array_keys($genders) as $g)
                            <td class="ds-num {{ $group['missing'] ? 'ds-bgrid__missing' : '' }} {{ $g === 'boy' ? 'ds-bgrid__first' : '' }} {{ $g === 'total' ? 'ds-bgrid__strong' : '' }} {{ ($data['cells'][$row['key']][$group['key']][$g] ?? 0) === 0 ? 'ds-muted' : '' }}">{!! $value($row['key'], $group['key'], $g) !!}</td>
                        @endforeach
                    @endforeach
                    @if($showRowTotals)
                        @foreach(array_keys($genders) as $g)
                            <td class="ds-num ds-bgrid__total ds-bgrid__strong {{ $g === 'boy' ? 'ds-bgrid__first' : '' }}">{!! $link($data['row_totals'][$row['key']][$g] ?? 0, $row['key'], '*', $g) !!}</td>
                        @endforeach
                    @endif
                    @if($reference !== null)
                        <td class="ds-num ds-muted">{{ Num::format($reference[$row['key']]['total'] ?? 0) }}</td>
                    @endif
                    @if($passRates !== null)
                        <td class="ds-num">{{ isset($passRates[$row['key']]) ? Num::format($passRates[$row['key']], 1) . '%' : '—' }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ 1 + count($groups) * 3 + ($showRowTotals ? 3 : 0) + ($reference !== null ? 1 : 0) + ($passRates !== null ? 1 : 0) }}" class="ds-table__empty">{{ __('No students to count here.') }}</td></tr>
            @endforelse
        </tbody>
        @if($data['rows'] && ! collect($data['rows'])->every('subtotal'))
            <tfoot>
                <tr>
                    <td>{{ __('Grand total') }}</td>
                    @foreach($groups as $group)
                        @foreach(array_keys($genders) as $g)
                            <td class="ds-num {{ $g === 'boy' ? 'ds-bgrid__first' : '' }}">{!! $link($data['column_totals'][$group['key']][$g] ?? 0, '*', $group['key'], $g) !!}</td>
                        @endforeach
                    @endforeach
                    @if($showRowTotals)
                        @foreach(array_keys($genders) as $g)
                            <td class="ds-num ds-bgrid__total {{ $g === 'boy' ? 'ds-bgrid__first' : '' }}">{!! $link($data['grand_total'][$g], '*', '*', $g) !!}</td>
                        @endforeach
                    @endif
                    @if($reference !== null)
                        <td class="ds-num">{{ Num::format(collect($data['rows'])->sum(fn ($row) => $reference[$row['key']]['total'] ?? 0)) }}</td>
                    @endif
                    @if($passRates !== null)
                        <td></td>
                    @endif
                </tr>
            </tfoot>
        @endif
    </table>
</div>
