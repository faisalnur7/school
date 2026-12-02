@extends('admissions.public.layout')

@section('styles')
    @include('admissions.public._theme')
    <style>
        .adr-layout { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; }
        .adr-main { flex: 999 1 600px; min-width: 0; overflow: hidden; }
        .adr-side { flex: 1 1 300px; display: flex; flex-direction: column; gap: 16px; }
        .adr-fee { display: flex; justify-content: space-between; align-items: baseline; padding: 12px 0; margin: 12px 0 16px; border-top: 1px solid #eef2f0; border-bottom: 1px solid #eef2f0; }
        .adr-check { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 14px; font-size: 14px; cursor: pointer; }
        .adr-check input { flex: none; width: 20px; height: 20px; margin-top: 1px; accent-color: var(--g); }
        .adr-actions { display: flex; flex-direction: column; gap: 8px; }
        .adr-actions__edit { display: none; }
        @media (max-width: 767.98px) {
            .public-site-main { padding-bottom: 10rem !important; }
            .adr-title { font-size: 22px !important; }
            .adr-confirm { position: fixed; left: 0; right: 0; bottom: 0; z-index: 30; margin: 0; padding: 10px 16px 14px; border-radius: 0; border-width: 1px 0 0; box-shadow: 0 -6px 18px rgba(15, 23, 42, .06); }
            .adr-confirm .adr-confirm__intro, .adr-confirm .adr-fee, .adr-confirm .adr-back { display: none; }
            .adr-check { margin-bottom: 10px; }
            .adr-actions { flex-direction: row; }
            .adr-actions__edit { display: inline-flex; flex: 0 0 auto; }
            .adr-actions .adx-btn--primary { flex: 1; min-height: 50px; }
            .adr-actions__edit { min-height: 50px; }
        }
    </style>
@endsection

@section('content')
@php
    $data = $draft->applicant_data ?? [];
    $exam = $draft->exam;
    $fee = number_format((float) $exam?->form_fee, 0);
    $editUrl = fn (int $step) => route('public.admission.form', ['draft' => $token, 'step' => $step]);
@endphp
<div class="adx">
    @include('admissions.public._steps', ['current' => 2])
    <div style="font-size:13px;font-weight:600;color:var(--g)" class="adx-bars-label">Step 2 of 3 · Review</div>
    <h1 class="adr-title" style="margin:2px 0 6px;font-size:30px;font-weight:700;letter-spacing:-.02em">Check your application</h1>
    <p class="adx-hint" style="margin:0 0 20px;font-size:15px;max-width:720px">Make sure everything is right. Use Edit to change anything. Nothing is saved to the admission record until you confirm.</p>

    <div class="adr-layout">
        <div class="adx-card adr-main">
            <div class="adx-person">
                @if($draft->image_path && file_exists(public_path($draft->image_path)))
                    <img src="{{ asset($draft->image_path) }}" alt="Applicant photo" class="adx-photo">
                @else
                    <span class="adx-photo" role="img" aria-label="No photo added">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#0b6b3a" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="9" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
                    </span>
                @endif
                <div>
                    <div style="font-size:21px;font-weight:700;line-height:1.25">{{ $data['full_name_en'] ?? '—' }}</div>
                    <div class="adx-hint" style="font-size:14.5px">Applying for {{ $draft->schoolClass?->name_en ?? '—' }} · {{ $exam?->name }}</div>
                    @if(! $draft->image_path)<a href="{{ $editUrl(1) }}" class="adx-edit" style="padding:0;margin-top:2px">Add a photo</a>@endif
                </div>
            </div>
            @include('admissions.public._details', ['data' => $data, 'editUrl' => $editUrl])
        </div>

        <aside class="adr-side">
            <form method="POST" action="{{ route('public.admission.confirm', $token) }}" class="adx-card adr-confirm" style="padding:22px" data-confirm-form>
                @csrf
                <div class="adr-confirm__intro">
                    <h2 style="margin:0 0 4px;font-size:18px;font-weight:700">{{ $exam?->name }}</h2>
                    <div class="adx-hint">
                        {{ collect([
                            $exam?->exam_date ? 'Exam on ' . $exam->exam_date->format('d M Y') : null,
                            $exam?->reporting_time ? 'report by ' . $exam->reporting_time : null,
                            $exam?->venue,
                        ])->filter()->implode(', ') }}
                    </div>
                </div>
                <div class="adr-fee"><span>Form fee</span><strong style="font-size:20px">৳ {{ $fee }}</strong></div>
                <label class="adr-check"><input type="checkbox" required data-confirm-check><span>I confirm the information is correct.</span></label>
                <div class="adr-actions">
                    <a href="{{ route('public.admission.form', ['draft' => $token]) }}" class="adx-btn adr-actions__edit">Edit</a>
                    <button type="submit" class="adx-btn adx-btn--primary adx-btn--block" data-confirm-submit>Confirm and submit</button>
                    <a href="{{ route('public.admission.form', ['draft' => $token]) }}" class="adx-btn adx-btn--block adr-back">Back to the form</a>
                </div>
            </form>

            <div class="adx-card" style="padding:20px 22px">
                <h2 style="margin:0 0 12px;font-size:16px;font-weight:700">What happens next</h2>
                <div style="display:flex;flex-direction:column;gap:12px;font-size:14px">
                    <div style="display:flex;gap:10px"><span class="adx-next__n" style="flex-basis:26px;width:26px;height:26px;background:var(--g-soft);color:var(--g)">1</span><span>You get an application number. Save it, or download the application PDF.</span></div>
                    <div style="display:flex;gap:10px"><span class="adx-next__n" style="flex-basis:26px;width:26px;height:26px;background:var(--g-soft);color:var(--g)">2</span><span>Pay the ৳ {{ $fee }} form fee at the school office.</span></div>
                    <div style="display:flex;gap:10px"><span class="adx-next__n" style="flex-basis:26px;width:26px;height:26px;background:var(--g-soft);color:var(--g)">3</span><span>After payment, download the admit card from "Search Application".</span></div>
                </div>
            </div>
        </aside>
    </div>
</div>
<script>
(function () {
    var form = document.querySelector('[data-confirm-form]');
    if (!form) { return; }
    var check = form.querySelector('[data-confirm-check]');
    var submit = form.querySelector('[data-confirm-submit]');
    form.addEventListener('submit', function (event) {
        if (!check.checked) {
            event.preventDefault();
            check.setCustomValidity('Please tick this box to confirm the information is correct.');
            check.reportValidity();
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Submitting…';
    });
    check.addEventListener('change', function () { check.setCustomValidity(''); });
})();
</script>
@endsection
