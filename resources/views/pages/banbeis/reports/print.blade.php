@php
    use App\Support\Banbeis\Num;
    $bn = app()->getLocale() === 'bn';
    $schoolName = $bn && filled($school->name_bn) ? $school->name_bn : $school->name;
    $address = $bn && filled($school->address_bn) ? $school->address_bn : $school->address;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Annual Survey Reports') }} · {{ $session->name_en }}</title>
    <style>
        /* A print document, not an admin page: kept self-contained so it prints the same everywhere. */
        body { font-family: 'Noto Sans Bengali', 'SolaimanLipi', 'Nikosh', system-ui, sans-serif; color: #111; margin: 24px; font-size: 12px; }
        .toolbar { display: flex; gap: 8px; align-items: center; margin-bottom: 16px; }
        .toolbar button, .toolbar a { font: inherit; padding: 6px 12px; border: 1px solid #999; border-radius: 6px; background: #f5f5f5; color: #111; text-decoration: none; cursor: pointer; }
        .report { break-inside: auto; }
        .report + .report { break-before: page; page-break-before: always; }
        .sheet-head { text-align: center; margin-bottom: 10px; }
        .sheet-head h1 { font-size: 16px; margin: 0; }
        .sheet-head .meta { font-size: 11px; color: #333; margin-top: 2px; }
        .sheet-head h2 { font-size: 14px; margin: 8px 0 0; }
        h3 { font-size: 12px; margin: 12px 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 3px 5px; }
        th { background: #eee; font-weight: 600; }
        .ds-num { text-align: right; font-variant-numeric: tabular-nums; }
        th.ds-num { text-align: center; }
        .ds-sub { display: block; font-weight: 400; font-size: 10px; }
        .ds-muted { color: #666; }
        .ds-bgrid__missing { background: #fff4d6; }
        .ds-bgrid__subtotal td, tfoot td, .ds-bgrid__strong { font-weight: 700; }
        .ds-bgrid__subtotal td { background: #f2f2f2; }
        .ds-bgrid__indent { padding-left: 16px; }
        .ds-table__empty { text-align: center; padding: 12px; color: #444; }
        .ds-table-wrap { overflow: visible; }
        .notice { padding: 16px; text-align: center; border: 1px dashed #999; }
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            body { margin: 0; }
            .toolbar { display: none; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('Print') }}</button>
        <a href="{{ route('annual-survey.reports.index', ['academic_session_id' => $session->id]) }}">{{ __('Back to Annual Survey Reports') }}</a>
    </div>

    @if(! $survey)
        <div class="notice">{{ __('Set up the annual survey for this session') }}</div>
    @endif

    @foreach($reports as $data)
        <section class="report">
            <div class="sheet-head">
                <h1>{{ $schoolName }}</h1>
                <div class="meta">
                    @if($address){{ $address }} · @endif
                    {{ __('EIIN') }}: {{ Num::digits((string) ($school->eiin ?: '—')) }}
                    · {{ __('Session') }} {{ Num::digits($session->name_en) }}
                    · {{ __('Reference date') }} {{ Num::date($survey->reference_date) }}
                    · {{ __('Age reference date') }} {{ Num::date($survey->age_reference_date) }}
                </div>
                <h2>{{ __('Report :number', ['number' => Num::digits((string) $data['number'])]) }}: {{ $bn ? $data['title_bn'] : $data['title_en'] }}</h2>
            </div>

            @if(($data['layout'] ?? 'grid') === 'strength')
                @if($data['strength'])
                    @include('pages.students.strength-report._table', ['report' => $data['strength']])
                @endif
            @elseif($data['notice'])
                <div class="notice">{{ __($data['notice']) }}</div>
            @else
                @include('pages.banbeis.reports._grid', [
                    'data' => $data + ['row_header' => $data['number'] === 6 ? __('Age') : __('Class')],
                    'cellUrl' => null,
                ])
            @endif
            @foreach($data['extra_tables'] as $table)
                @if($table['rows'])
                    <h3>{{ $bn ? $table['title_bn'] : $table['title_en'] }}</h3>
                    @include('pages.banbeis.reports._grid', ['data' => $table + ['row_header' => __('Reason')], 'cellUrl' => null])
                @endif
            @endforeach
        </section>
    @endforeach
</body>
</html>
