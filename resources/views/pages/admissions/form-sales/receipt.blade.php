@php
    $logoPath = ! empty($school->logo) && file_exists(public_path($school->logo)) ? public_path($school->logo) : null;
@endphp
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { color: #0f172a; font-family: Arial, sans-serif; font-size: 11px; }
        .header { border-bottom: 2px solid #0b6b3a; padding-bottom: 8px; width: 100%; border-collapse: collapse; }
        .logo { height: 44px; width: 44px; }
        .school { font-size: 16px; font-weight: bold; margin: 0; }
        .muted { color: #475569; }
        .title { color: #0b6b3a; font-size: 14px; font-weight: bold; }
        .meta { width: 100%; margin: 10px 0 8px; border-collapse: collapse; }
        .details { width: 100%; border-collapse: collapse; }
        .details td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .details td.k { background: #f8fafc; color: #334155; width: 34%; }
        .note { color: #334155; font-size: 10px; margin-top: 8px; }
        .footer { width: 100%; margin-top: 28px; border-collapse: collapse; }
        .sign { border-top: 1px solid #475569; padding-top: 4px; text-align: center; width: 180px; }
    </style>
</head>
<body>
    <table class="header"><tr>
        <td style="width:54px">@if($logoPath)<img class="logo" src="{{ $logoPath }}" alt="">@endif</td>
        <td>
            <p class="school">{{ $school->name ?? config('app.name') }}</p>
            <span class="muted">{{ $school->address ?? '' }}</span>
        </td>
        <td style="text-align:right">
            <div class="title">Admission Form Receipt</div>
            <span class="muted">Session {{ $sale->academicSession?->name_en }}</span>
        </td>
    </tr></table>

    <table class="meta"><tr>
        <td>Form no. <strong style="font-size:14px">{{ $sale->form_number }}</strong></td>
        <td style="text-align:right">Date: {{ $sale->sold_at->format('d/m/Y h:i A') }}</td>
    </tr></table>

    <table class="details">
        <tr><td class="k">Class applied for</td><td><strong>{{ $sale->schoolClass?->name_en }}</strong></td></tr>
        <tr><td class="k">Buyer</td><td>{{ collect([$sale->buyer_name, $sale->buyer_phone])->filter()->implode(' · ') ?: '—' }}</td></tr>
        <tr><td class="k">Form fee</td><td>৳{{ number_format((float) $sale->gross_amount, 2) }}</td></tr>
        <tr><td class="k">Discount</td><td>৳{{ number_format((float) $sale->discount_amount, 2) }}</td></tr>
        <tr><td class="k">Paid (cash)</td><td><strong>৳{{ number_format((float) $sale->amount, 2) }}</strong> — {{ $amountInWords }}</td></tr>
    </table>

    @if($sale->exam)
        <p class="note">
            Bring the filled form back with this receipt.
            @if($sale->exam->exam_date) Admission test: {{ $sale->exam->exam_date->format('d/m/Y') }}@if($sale->exam->reporting_time), {{ $sale->exam->reporting_time }}@endif.@endif
            @if($sale->exam->venue) Venue: {{ $sale->exam->venue }}.@endif
        </p>
    @endif

    <table class="footer"><tr>
        <td class="muted">Received by: {{ $sale->seller?->name ?? '—' }}</td>
        <td style="text-align:right"><div class="sign" style="margin-left:auto">Signature &amp; seal</div></td>
    </tr></table>
</body>
</html>
