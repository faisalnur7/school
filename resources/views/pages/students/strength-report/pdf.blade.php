@php
    $logoPath = ! empty($school->logo) && file_exists(public_path($school->logo)) ? public_path($school->logo) : null;
    $prevName = $report['previous']?->name_en ?? 'last year';
    $sessionName = $report['session']->name_en;
    $columns = [
        'prev' => "Students<br>{$prevName}",
        'prev_dropout' => "Dropout<br>{$prevName}",
        'available' => 'Available<br>students',
        'seat' => 'Seat<br>confirmation',
        'forms' => "Form sale<br>{$sessionName}",
        'fresh' => "New admitted<br>{$sessionName}",
        'total' => 'Re-admitted<br>&amp; new',
        'dropout' => "Dropout<br>{$sessionName}",
        'other_left' => 'Other<br>left',
        'present' => 'Present total<br>students',
    ];
    $tint = ['prev_dropout' => 'wa', 'dropout' => 'wa', 'seat' => 'hi', 'total' => 'hi'];
    $cell = fn ($value) => $value === null ? '—' : ($value === 0 ? '' : number_format($value));
@endphp
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { color: #0f172a; font-family: Arial, sans-serif; font-size: 11px; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .logo { height: 54px; width: 54px; }
        .school { font-size: 18px; font-weight: bold; margin: 0; }
        .muted { color: #334155; }
        .title { font-size: 14px; font-weight: bold; margin-top: 4px; }
        table.grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .grid th, .grid td { border: 1px solid #94a3b8; padding: 4px 5px; text-align: center; }
        .grid th { background: #f1f5f9; font-size: 10px; }
        .grid td.l, .grid th.l { text-align: left; }
        .hi { background: #e7f3ec; }
        .wa { background: #fef3c7; }
        .total td { font-weight: bold; background: #f1f5f9; }
        .footer { width: 100%; margin-top: 18px; font-size: 10px; color: #475569; border-collapse: collapse; }
    </style>
</head>
<body>
    <table class="header"><tr>
        <td style="width:64px">@if($logoPath)<img class="logo" src="{{ $logoPath }}" alt="">@endif</td>
        <td style="text-align:center">
            <p class="school">{{ $school->name ?? config('app.name') }}</p>
            <div class="muted">{{ $school->address ?? '' }}</div>
            <div class="title">Student Strength Report · Session {{ $sessionName }} · As of {{ $report['as_of']->format('d/m/Y') }}</div>
        </td>
        <td style="width:64px"></td>
    </tr></table>

    <table class="grid">
        <thead>
            <tr>
                {{-- Fixed widths: mPDF otherwise sizes columns by content and one can take most of the page. --}}
                <th width="4%">No.</th>
                <th class="l" width="10%">Class</th>
                @foreach($columns as $key => $label)
                    <th class="{{ $tint[$key] ?? '' }}" width="8.6%">{!! $label !!}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="l">{{ $row['name'] }}</td>
                    @foreach(array_keys($columns) as $key)
                        <td class="{{ $tint[$key] ?? '' }}" @if($key === 'present') style="font-weight:bold" @endif>{{ $key === 'present' ? number_format($row[$key]) : $cell($row[$key]) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 2 }}">No students or form sales in this session yet.</td></tr>
            @endforelse
            <tr class="total">
                <td></td>
                <td class="l">Total</td>
                @foreach(array_keys($columns) as $key)
                    <td>{{ $report['totals'][$key] === null ? '—' : number_format($report['totals'][$key]) }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>

    <table class="footer"><tr>
        <td>Printed {{ now()->format('d/m/Y h:i A') }}</td>
        <td style="text-align:right">Prepared by ____________________ &nbsp;&nbsp;&nbsp; Principal ____________________</td>
    </tr></table>
</body>
</html>
