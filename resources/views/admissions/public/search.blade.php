@extends('admissions.public.layout')

{{--
    Applicant status page. Right after confirming (flashed admission_confirmed_id) it shows the
    "Application submitted" view; otherwise it is the search + result page.
    Download links are short-lived signed URLs (AdmissionController::publicLinks).
--}}

@section('styles')
    @include('admissions.public._theme')
    <style>
        .ads-search { padding: 22px 24px; margin-bottom: 20px; }
        .ads-search form { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr) auto; gap: 10px; margin-top: 14px; }
        .ads-in { width: 100%; min-height: 46px; padding: 0 14px; border: 1px solid var(--field); border-radius: 10px; background: #fff; font: inherit; font-size: 15px; color: var(--ink); }
        .ads-in:focus { outline: none; border-color: var(--g); box-shadow: 0 0 0 3px rgba(11, 107, 58, .18); }
        .ads-hero { display: flex; flex-wrap: wrap; gap: 24px; align-items: center; padding: 26px; margin-bottom: 20px; }
        .ads-hero__main { flex: 999 1 420px; min-width: 0; }
        .ads-number { flex: 1 1 250px; padding: 18px 20px; border: 2px dashed #b6c7bd; border-radius: 14px; background: #fafcfb; text-align: center; }
        .ads-number__label { font-size: 12.5px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
        .ads-number__value { margin: 4px 0; font-size: 42px; font-weight: 700; letter-spacing: .12em; font-variant-numeric: tabular-nums; line-height: 1.15; }
        .ads-tick { flex: none; width: 44px; height: 44px; border-radius: 50%; background: var(--g-soft); display: inline-flex; align-items: center; justify-content: center; }
        .ads-layout { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; }
        .ads-main { flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 20px; }
        .ads-side { flex: 1 1 290px; }
        .ads-summary dl { display: grid; grid-template-columns: auto 1fr; gap: 8px 16px; margin: 0; font-size: 14px; }
        .ads-summary dt { color: var(--muted); font-weight: 400; }
        .ads-summary dd { margin: 0; font-weight: 600; }
        .ads-qr { width: 104px; height: 104px; padding: 6px; border: 1px solid var(--line); border-radius: 12px; background: #fff; }
        .ads-full > summary { list-style: none; display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; font-size: 17px; font-weight: 700; cursor: pointer; }
        .ads-full > summary::-webkit-details-marker { display: none; }
        .ads-full > summary::after { content: '+'; font-size: 22px; color: var(--muted); }
        .ads-full[open] > summary::after { content: '\2212'; }
        .ads-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        @media (max-width: 767.98px) {
            .ads-search { padding: 16px; }
            .ads-search form { grid-template-columns: 1fr; }
            .ads-search h1 { font-size: 22px !important; }
            .ads-hero { padding: 20px 16px; text-align: center; justify-content: center; }
            .ads-hero__head { flex-direction: column; }
            .ads-hero__main p { margin-left: auto !important; margin-right: auto !important; }
            .ads-number__value { font-size: 38px; }
            .ads-actions { display: flex; flex-direction: column; width: 100%; }
            .ads-actions .adx-btn { width: 100%; min-height: 48px; }
            .ads-full > summary { padding: 14px 16px; }
        }
        @media print {
            .ads-hero, .ads-search, .ads-side { display: none !important; }
            .ads-full > summary::after { display: none; }
        }
    </style>
@endsection

@section('content')
@php
    $data = $application?->applicant_data ?? [];
    $justConfirmed = $application && ((int) session('admission_confirmed_id') === (int) $application->id || ! empty($confirmation));
    $exam = $application?->exam;
    $isPaid = $application?->payment_status === 'paid';
    $name = $data['full_name_en'] ?? $application?->full_name_en ?? '—';
    $photo = $application ? ($application->image ?? ($data['image'] ?? null)) : null;
    $photo = $photo && file_exists(public_path($photo)) ? asset($photo) : null;
    $fee = number_format((float) ($application?->payment?->amount ?? $exam?->form_fee ?? 0), 0);
    $examLine = collect([
        $exam?->exam_date?->format('d M Y'),
        $exam?->reporting_time ? 'report by ' . $exam->reporting_time : null,
        $exam?->venue,
    ])->filter()->implode(', ');
    $status = $application ? ucfirst(str_replace('_', ' ', $application->application_status ?: ($application->status ?: 'received'))) : null;
@endphp
<div class="adx">
    @if($justConfirmed)
        @include('admissions.public._steps', ['current' => 3])
        <div style="font-size:13px;font-weight:600;color:var(--g)" class="adx-bars-label">Step 3 of 3 · Confirmed</div>
    @else
        <section class="adx-card ads-search">
            <h1 style="margin:0;font-size:26px;font-weight:700;letter-spacing:-.02em">Check your application</h1>
            <p class="adx-hint" style="margin:4px 0 0;font-size:15px">Enter the application number and a mobile number given in the application.</p>
            <form method="GET" action="{{ route('public.admission.search') }}" role="search">
                <label class="sr-only" for="searchNumber">Application number</label>
                <input id="searchNumber" name="application_number" class="ads-in" required placeholder="Application number, e.g. 0472" value="{{ $searchTerm ?? '' }}" inputmode="numeric" autocomplete="off">
                <label class="sr-only" for="searchPhone">Mobile number</label>
                <input id="searchPhone" name="phone" type="tel" class="ads-in" required placeholder="Father's, mother's or guardian's mobile" value="{{ $phone ?? '' }}" inputmode="tel">
                <button class="adx-btn adx-btn--primary" style="min-height:46px">Search</button>
            </form>
            @if(($searchErrors ?? null)?->any())
                <div class="adx-note" style="margin-top:12px;background:#fef2f2;color:#991b1b">
                    @foreach($searchErrors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif
            @if(($searchTerm ?? '') !== '' && ! $application && ! (($searchErrors ?? null)?->any()))
                <div class="adx-note" style="margin-top:12px;background:#fef2f2;color:#991b1b">No application matched both the application number and phone number. Check both and try again.</div>
            @endif
        </section>
    @endif

    @if($application)
        @if($justConfirmed)
            <section class="adx-card ads-hero">
                <div class="ads-hero__main">
                    <div class="ads-hero__head" style="display:flex;align-items:center;gap:12px;margin-bottom:8px">
                        <span class="ads-tick" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0b6b3a" stroke-width="2.6" stroke-linecap="round"><path d="M5 12l5 5L20 7"/></svg></span>
                        <h1 style="margin:0;font-size:28px;font-weight:700;letter-spacing:-.02em">Application submitted</h1>
                    </div>
                    <p style="margin:0;color:var(--muted);max-width:560px">
                        Thank you. {{ $name }}'s application for {{ $application->schoolClass?->name_en ?? 'admission' }} has been received.
                        @if(! empty($phone))We'll send updates to <b style="color:var(--ink)">{{ $phone }}</b>.@endif
                    </p>
                    <div class="ads-actions adx-noprint" style="margin-top:16px">
                        <a href="{{ $links['pdf'] }}" class="adx-btn adx-btn--primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>Download application PDF
                        </a>
                        <button type="button" class="adx-btn" data-print>Print</button>
                    </div>
                </div>
                <div class="ads-number">
                    <div class="ads-number__label">Application number</div>
                    <div class="ads-number__value" data-app-number>{{ $application->application_number }}</div>
                    <div class="ads-actions adx-noprint" style="justify-content:center">
                        <button type="button" class="adx-btn adx-btn--sm" data-copy-number>Copy number</button>
                        <button type="button" class="adx-btn adx-btn--sm" data-share hidden>Share</button>
                    </div>
                    <div class="adx-hint" style="margin-top:8px">Save it. You need it with a mobile number to check your status.</div>
                </div>
            </section>
        @endif

        <div class="ads-layout">
            <div class="ads-main">
                @unless($justConfirmed)
                    <section class="adx-card" style="padding:22px 24px;display:flex;flex-wrap:wrap;gap:18px;align-items:center">
                        <div style="flex:999 1 300px;min-width:0">
                            <div class="ads-number__label">Application {{ $application->application_number }}</div>
                            <h2 style="margin:4px 0 2px;font-size:24px;font-weight:700">{{ $name }}</h2>
                            <div class="adx-hint" style="font-size:14.5px">{{ $application->schoolClass?->name_en ?? '—' }} · {{ $exam?->name }}</div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:10px">
                                <span class="adx-tag adx-tag--ok">{{ $status }}</span>
                                <span class="adx-tag {{ $isPaid ? 'adx-tag--ok' : 'adx-tag--warn' }}">Payment: {{ ucfirst(str_replace('_', ' ', $application->payment_status)) }}</span>
                            </div>
                            <div class="ads-actions adx-noprint" style="margin-top:14px">
                                <a href="{{ $links['pdf'] }}" class="adx-btn adx-btn--primary adx-btn--sm">Download application PDF</a>
                                <button type="button" class="adx-btn adx-btn--sm" data-print>Print</button>
                            </div>
                        </div>
                        <div style="display:flex;gap:14px;align-items:center">
                            @if(! empty($qrDataUri))
                                <figure style="margin:0;text-align:center"><img src="{{ $qrDataUri }}" alt="QR code for this application" class="ads-qr"><figcaption class="adx-hint" style="font-size:12px">Scan for details</figcaption></figure>
                            @endif
                            @if($photo)<img src="{{ $photo }}" alt="Applicant photo" class="adx-photo" style="flex-basis:80px;width:80px;height:120px">@endif
                        </div>
                    </section>
                @endunless

                <section class="adx-card adx-noprint">
                    <h2 style="margin:18px 24px 0;font-size:18px;font-weight:700">{{ $justConfirmed ? 'What to do next' : 'Next steps' }}</h2>
                    <div class="adx-next">
                        <div class="adx-next__item {{ $isPaid ? 'is-done' : 'is-now' }}">
                            <span class="adx-next__n">@if($isPaid)&#10003;@else 1 @endif</span>
                            <div style="flex:1;min-width:0">
                                <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                                    <h3>{{ $isPaid ? 'Form fee paid' : 'Pay the ৳ ' . $fee . ' form fee' }}</h3>
                                    <span class="adx-tag {{ $isPaid ? 'adx-tag--ok' : 'adx-tag--warn' }}">{{ $isPaid ? 'Paid' : 'Payment pending' }}</span>
                                </div>
                                @if($isPaid)
                                    <p>Received ৳ {{ $fee }}@if($application->payment?->payment_reference) · Ref {{ $application->payment->payment_reference }}@endif.</p>
                                @else
                                    <p>Pay in cash at the school office. Tell them application number <b style="color:var(--ink)">{{ $application->application_number }}</b>.</p>
                                @endif
                            </div>
                        </div>
                        <div class="adx-next__item {{ $isPaid ? 'is-now' : '' }}">
                            <span class="adx-next__n">2</span>
                            <div style="flex:1;min-width:0">
                                <h3>Download the admit card</h3>
                                @if($isPaid && $application->admitCard)
                                    <p>Your admit card is ready. Print it and bring it to the exam.</p>
                                    <a class="adx-btn adx-btn--primary adx-btn--sm" style="margin-top:10px" href="{{ $links['admitCard'] }}">Download Admit Card</a>
                                @elseif($isPaid)
                                    <p>Your payment has been received. The admit card will appear here once it is ready.</p>
                                @else
                                    <p>Ready after payment. Come back to this page with your application number and mobile.</p>
                                    <span class="adx-btn adx-btn--sm" aria-disabled="true" style="margin-top:10px">Admit card (after payment)</span>
                                @endif
                            </div>
                        </div>
                        <div class="adx-next__item">
                            <span class="adx-next__n">3</span>
                            <div style="flex:1;min-width:0">
                                <h3>Come to the exam</h3>
                                <p>{{ $examLine ?: 'The exam date will be announced.' }}. Bring the printed admit card.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <details class="adx-card ads-full" @unless($justConfirmed) open @endunless data-full-application>
                    <summary>{{ $justConfirmed ? 'See full application' : 'Application details' }}</summary>
                    @include('admissions.public._details', ['data' => $data + ['full_name_en' => $name]])
                </details>
            </div>

            <aside class="adx-card ads-side ads-summary" style="padding:20px 22px">
                <div style="display:flex;gap:14px;align-items:center;margin-bottom:14px">
                    @if($photo)
                        <img src="{{ $photo }}" alt="Applicant photo" class="adx-photo" style="flex-basis:52px;width:52px;height:78px">
                    @else
                        <span class="adx-photo" style="flex-basis:52px;width:52px;height:78px" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0b6b3a" stroke-width="1.6" stroke-linecap="round"><circle cx="12" cy="9" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg></span>
                    @endif
                    <div style="min-width:0"><div style="font-weight:700;font-size:17px">{{ $name }}</div><div class="adx-hint">{{ $application->schoolClass?->name_en }}</div></div>
                </div>
                <dl>
                    <dt>Application</dt><dd>{{ $application->application_number }}</dd>
                    <dt>Exam</dt><dd>{{ $exam?->name ?? '—' }}</dd>
                    @if($application->created_at)<dt>Submitted</dt><dd>{{ $application->created_at->format('d M Y') }}</dd>@endif
                    <dt>Status</dt><dd><span class="adx-tag adx-tag--ok">{{ $status }}</span></dd>
                    <dt>Payment</dt><dd><span class="adx-tag {{ $isPaid ? 'adx-tag--ok' : 'adx-tag--warn' }}">{{ $isPaid ? 'Paid' : ucfirst(str_replace('_', ' ', $application->payment_status)) }}</span></dd>
                </dl>
                @if($justConfirmed)
                    <a href="{{ route('public.admission.search') }}" class="adx-btn adx-btn--block adx-noprint" style="margin-top:16px">Check another application</a>
                @endif
            </aside>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
(function () {
    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });
    // Print the full application even when it is folded away.
    var full = document.querySelector('[data-full-application]');
    var wasOpen = null;
    window.addEventListener('beforeprint', function () { if (full) { wasOpen = full.open; full.open = true; } });
    window.addEventListener('afterprint', function () { if (full && wasOpen === false) { full.open = false; } });

    var numberEl = document.querySelector('[data-app-number]');
    var copy = document.querySelector('[data-copy-number]');
    if (numberEl && copy) {
        copy.addEventListener('click', function () {
            var number = numberEl.textContent.trim();
            var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy number'; }, 1800); };
            if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(number).then(done).catch(function () {}); return; }
            var input = document.createElement('textarea');
            input.value = number; input.style.position = 'fixed'; input.style.opacity = '0';
            document.body.appendChild(input); input.select();
            try { if (document.execCommand('copy')) { done(); } } catch (e) {}
            input.remove();
        });
    }
    var share = document.querySelector('[data-share]');
    if (numberEl && share && navigator.share) {
        share.hidden = false;
        share.addEventListener('click', function () {
            navigator.share({ title: 'Admission application', text: 'Admission application number: ' + numberEl.textContent.trim() }).catch(function () {});
        });
    }
})();
</script>
@endsection
