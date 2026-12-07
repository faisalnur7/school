@extends('admissions.public.layout')

{{--
    Public admission form: a five-step wizard over ONE form.
    Field names, values and the POST target are the same as before (AdmissionController::publicStore),
    so validation, drafts and the review → confirm flow are unchanged. Without JavaScript every step
    shows at once and the form still submits.
--}}

@php
    $draftData = $draft?->applicant_data ?? [];
    $val = fn (string $key, $default = '') => old($key, $draftData[$key] ?? $default);

    $dob = old('date_of_birth');
    if ($dob === null && ! empty($draftData['date_of_birth'])) {
        try { $dob = \Carbon\Carbon::parse($draftData['date_of_birth'])->format('d/m/Y'); } catch (\Throwable) { $dob = ''; }
    }

    $examClassIds = $exam ? $exam->classSettings->pluck('school_class_id')->map(fn ($id) => (int) $id) : collect();
    $examClasses = $classes->filter(fn ($class) => $examClassIds->contains((int) $class->id))->values();

    $guardianType = (string) $val('guardian_type', '1');

    // Address dropdowns start with the options for any saved choice (a draft being edited, or a failed submit).
    $locationOptions = function (string $prefix) use ($val, $districts, $policeStations, $postOffices) {
        return [
            'districts' => $val($prefix . '_division_id') ? $districts->where('division_id', (int) $val($prefix . '_division_id')) : collect(),
            'policeStations' => $val($prefix . '_district_id') ? $policeStations->where('district_id', (int) $val($prefix . '_district_id')) : collect(),
            'postOffices' => $val($prefix . '_police_station_id') ? $postOffices->where('police_station_id', (int) $val($prefix . '_police_station_id')) : collect(),
        ];
    };
    $present = $locationOptions('present');
    $permanent = $locationOptions('permanent');
    $addressKeys = ['division_id', 'district_id', 'police_station_id', 'post_office_id', 'address'];
    $sameAddress = collect($addressKeys)->every(fn ($key) => (string) $val('present_' . $key) === (string) $val('permanent_' . $key));

    $steps = [
        1 => ['label' => 'Applicant', 'cheer' => 'About 8 min left', 'fields' => ['school_class_id', 'full_name_en', 'full_name_bn', 'date_of_birth', 'birth_certificate_number', 'gender', 'religion', 'blood_group', 'disable', 'image']],
        2 => ['label' => 'Parents', 'cheer' => 'About 6 min left', 'fields' => ['father_name', 'father_phone', 'fathers_profession_id', 'father_nid_number', 'father_email', 'mother_name', 'mother_phone', 'mothers_profession_id', 'mother_nid_number', 'mother_email', 'annual_income']],
        3 => ['label' => 'Guardian', 'cheer' => 'Halfway there', 'fields' => ['guardian_type', 'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian_profession_id', 'guardian_email', 'guardian_address']],
        4 => ['label' => 'Address', 'cheer' => 'Almost done', 'fields' => ['present_division_id', 'present_district_id', 'present_police_station_id', 'present_post_office_id', 'present_address', 'permanent_division_id', 'permanent_district_id', 'permanent_police_station_id', 'permanent_post_office_id', 'permanent_address']],
        5 => ['label' => 'Previous school', 'cheer' => 'Last step', 'fields' => ['previous_school', 'previous_class_appeared', 'tc_number']],
    ];
    // After a failed submit, open the first step that has an error.
    // Otherwise a review page Edit link can open a given step (?step=3).
    $startStep = collect($steps)->search(fn ($step) => collect($step['fields'])->contains(fn ($field) => $errors->has($field)))
        ?: min(5, max(1, (int) request()->integer('step', 1)));
    // Parents with saved NID/email/profession keep those fields open.
    // A draft being edited keeps its photo unless a new one is chosen (publicStore keeps the old file).
    $draftPhoto = ! empty($draftData['image']) && file_exists(public_path($draftData['image'])) ? asset($draftData['image']) : null;
    $fatherMore = filled($val('father_nid_number')) || filled($val('father_email')) || filled($val('fathers_profession_id')) || $errors->hasAny(['father_nid_number', 'father_email', 'fathers_profession_id']);
    $motherMore = filled($val('mother_nid_number')) || filled($val('mother_email')) || filled($val('mothers_profession_id')) || $errors->hasAny(['mother_nid_number', 'mother_email', 'mothers_profession_id']);
@endphp

@section('styles')
<style>
    .public-site-main { max-width: 68rem !important; padding-top: 1.5rem !important; }
    .adm { --g: #0b6b3a; --g-dark: #08542d; --g-soft: #e7f3ec; --ink: #0f172a; --muted: #475569; --line: #e2e8e5; --field: #cfd8d3;
        color: var(--ink); font-size: 14px; line-height: 1.45; }
    .adm *, .adm *::before, .adm *::after { box-sizing: border-box; }
    .adm label { margin: 0; }
    .adm-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; margin-bottom: 16px; }
    .adm-kicker { font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--g); }
    .adm-title { margin: 2px 0 0; font-size: 28px; font-weight: 700; line-height: 1.2; letter-spacing: -.02em; color: var(--ink); }
    .adm-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .adm-chip { display: inline-flex; gap: 6px; padding: 5px 12px; border: 1px solid var(--line); border-radius: 999px; background: #fff; font-size: 13px; color: #334155; white-space: nowrap; }
    .adm-chip b { color: var(--ink); }
    .adm-card { background: #fff; border: 1px solid var(--line); border-radius: 16px; overflow: hidden; }

    .adm-stepper { display: flex; overflow-x: auto; border-bottom: 1px solid var(--line); background: #fafcfb; scrollbar-width: none; }
    .adm-stepper::-webkit-scrollbar { display: none; }
    .adm-st { flex: 1 1 0; min-width: 132px; display: flex; align-items: center; gap: 10px; padding: 14px 16px; border: 0; border-bottom: 3px solid transparent; background: transparent; font: inherit; font-size: 14px; font-weight: 600; color: var(--muted); text-align: left; cursor: pointer; }
    .adm-st:disabled { cursor: default; opacity: .7; }
    .adm-st[aria-current="step"] { color: var(--g); border-bottom-color: var(--g); background: #fff; }
    .adm-sd { flex: 0 0 26px; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; background: #e9eeeb; color: var(--muted); }
    .adm-st.is-done .adm-sd { background: var(--g); color: #fff; }
    .adm-st[aria-current="step"] .adm-sd { background: #fff; color: var(--g); box-shadow: inset 0 0 0 2px var(--g); }
    .adm-progress { display: none; }

    .adm-step { padding: 24px 28px 8px; }
    .adm-step + .adm-step { border-top: 1px solid var(--line); }
    .adm-js .adm-step { display: none; border-top: 0; }
    .adm-js .adm-step.is-active { display: block; }
    .adm-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 10px; margin-bottom: 18px; }
    .adm-head h2 { margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -.01em; color: var(--ink); }
    .adm-head p { margin: 2px 0 0; color: var(--muted); }
    .adm-cheer { font-size: 13px; font-weight: 600; color: var(--g); background: var(--g-soft); padding: 4px 10px; border-radius: 999px; white-space: nowrap; }

    .adm-g2, .adm-g3, .adm-g4 { display: grid; gap: 14px 16px; }
    .adm-g2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .adm-g3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .adm-g4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .adm-full { grid-column: 1 / -1; }
    .adm-f { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
    .adm-l { font-size: 13px; font-weight: 600; color: #1e293b; }
    .adm-l b { color: #b91c1c; }
    .adm-l .adm-opt-tag, .adm-opt-tag { font-weight: 400; color: var(--muted); }
    .adm-bn { font-family: 'Noto Sans Bengali', sans-serif; font-weight: 400; color: var(--muted); font-size: 12px; margin-left: 4px; }
    .adm-in { width: 100%; min-height: 42px; padding: 0 12px; border: 1px solid var(--field); border-radius: 9px; background: #fff; font: inherit; font-size: 14px; color: var(--ink); }
    textarea.adm-in { min-height: 64px; padding: 10px 12px; resize: vertical; }
    select.adm-in { padding-right: 30px; }
    .adm-in:focus { outline: none; border-color: var(--g); box-shadow: 0 0 0 3px rgba(11, 107, 58, .18); }
    .adm-in.is-invalid, .adm-choices.is-invalid .adm-choice { border-color: #dc2626; }
    .adm-err { font-size: 12.5px; color: #b91c1c; }
    .adm-hint { font-size: 12.5px; color: var(--muted); }

    .adm-choices { display: flex; flex-wrap: wrap; gap: 6px; }
    .adm-choice { position: relative; display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0 14px; border: 1px solid var(--field); border-radius: 9px; background: #fff; font-size: 14px; font-weight: 500; cursor: pointer; user-select: none; }
    .adm-choice input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .adm-choice:has(input:checked) { border-color: var(--g); background: var(--g-soft); color: var(--g); font-weight: 600; }
    .adm-choice:has(input:focus-visible) { box-shadow: 0 0 0 3px rgba(11, 107, 58, .25); }
    .adm-choices--fill .adm-choice { flex: 1 1 0; }

    .adm-basic { display: grid; grid-template-columns: minmax(0, 1fr) 180px; gap: 20px; }
    .adm-photo { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; height: 100%; min-height: 230px; padding: 12px; border: 2px dashed #b6c7bd; border-radius: 12px; background: #fafcfb; text-align: center; overflow: hidden; }
    .adm-photo.is-invalid { border-color: #dc2626; }
    .adm-photo.has-image { border-style: solid; border-color: var(--line); padding: 0; justify-content: flex-end; }
    .adm-photo__img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .adm-photo__empty { display: flex; flex-direction: column; align-items: center; gap: 4px; }
    .adm-photo.has-image .adm-photo__empty { display: none; }
    .adm-photo__actions { position: relative; display: flex; flex-direction: column; gap: 6px; width: 100%; }
    .adm-photo.has-image .adm-photo__actions { flex-direction: row; padding: 8px; background: linear-gradient(transparent, rgba(15, 23, 42, .65)); }
    .adm-photo-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 38px; padding: 0 10px; border: 1px solid var(--field); border-radius: 8px; background: #fff; color: var(--ink); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .adm-photo-btn--primary { border-color: var(--g); background: var(--g); color: #fff; }
    .adm-photo.has-image .adm-photo-btn { flex: 1; min-width: 0; padding: 0 6px; }
    .adm-photo.has-image .adm-photo-btn svg { display: none; }
    .adm-js .adm-photo-native { display: none; }
    .adm:not(.adm-js) .adm-photo { display: none; }

    .adm-dialog { width: min(92vw, 420px); max-height: 92vh; padding: 0; border: 0; border-radius: 16px; box-shadow: 0 24px 60px rgba(15, 23, 42, .35); color: var(--ink); font-family: inherit; }
    .adm-dialog::backdrop { background: rgba(15, 23, 42, .6); }
    .adm-dialog[open]:not([data-native]) { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1000; }
    .adm-dialog__head { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--line); }
    .adm-dialog__head h2 { margin: 0; font-size: 17px; font-weight: 700; }
    .adm-dialog__close { width: 36px; height: 36px; border: 0; border-radius: 8px; background: transparent; font-size: 22px; line-height: 1; color: var(--muted); cursor: pointer; }
    .adm-dialog__body { padding: 16px; display: flex; flex-direction: column; align-items: center; gap: 12px; }
    .adm-dialog__foot { display: flex; justify-content: space-between; gap: 10px; padding: 12px 16px 16px; }
    .adm-dialog__foot .adm-btn { flex: 1; min-height: 46px; padding: 0 12px; }
    .adm-cam { position: relative; width: 100%; aspect-ratio: 3 / 4; border-radius: 12px; overflow: hidden; background: #0f172a; }
    .adm-cam video { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
    .adm-cam__frame { position: absolute; top: 8%; bottom: 8%; left: 50%; aspect-ratio: 2 / 3; transform: translateX(-50%); border: 2px solid rgba(255, 255, 255, .9); border-radius: 10px; box-shadow: 0 0 0 999px rgba(15, 23, 42, .45); pointer-events: none; }
    .adm-cam__face { position: absolute; left: 50%; top: 30%; width: 46%; aspect-ratio: 3 / 4; transform: translate(-50%, -30%); border: 2px dashed rgba(255, 255, 255, .6); border-radius: 50%; }
    .adm-crop { width: 240px; height: 360px; border-radius: 10px; overflow: hidden; background: #e9eeeb; box-shadow: 0 0 0 1px var(--line); }
    .adm-crop canvas { display: block; width: 240px; height: 360px; touch-action: none; cursor: grab; }
    .adm-crop canvas:active { cursor: grabbing; }
    .adm-crop canvas:focus-visible { outline: 3px solid rgba(11, 107, 58, .5); outline-offset: 2px; }
    .adm-zoom { display: flex; align-items: center; gap: 10px; width: 240px; font-size: 13px; color: var(--muted); }
    .adm-zoom input { flex: 1; accent-color: var(--g); }

    .adm-note { display: flex; gap: 8px; align-items: center; padding: 9px 12px; margin-bottom: 14px; border-radius: 9px; background: #fef7e6; color: #78350f; font-size: 13px; }
    .adm-pcard { border: 1px solid var(--line); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 12px; }
    .adm-pcard h3 { margin: 0; font-size: 15px; font-weight: 700; color: var(--ink); }
    .adm-more { align-self: flex-start; padding: 0; border: 0; background: none; font: inherit; font-size: 13px; font-weight: 600; color: var(--g); cursor: pointer; }
    .adm-more-body[hidden] { display: none !important; }

    .adm-gopt { position: relative; display: flex; flex-direction: column; gap: 2px; padding: 14px 16px; border: 1px solid var(--field); border-radius: 12px; background: #fff; cursor: pointer; }
    .adm-gopt input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .adm-gopt strong { font-size: 15px; }
    .adm-gopt span { font-size: 12.5px; color: var(--muted); }
    .adm-gopt:has(input:checked) { border-color: var(--g); background: var(--g-soft); box-shadow: inset 0 0 0 1px var(--g); }
    .adm-gopt:has(input:focus-visible) { box-shadow: 0 0 0 3px rgba(11, 107, 58, .25); }
    .adm-check { display: inline-flex; align-items: center; gap: 10px; min-height: 42px; font-size: 14px; font-weight: 500; cursor: pointer; }
    .adm-check input { width: 18px; height: 18px; accent-color: var(--g); }
    .adm-subhead { margin: 10px 0 8px; font-size: 14px; font-weight: 700; color: #1e293b; }

    .adm-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; padding: 16px 28px; border-top: 1px solid var(--line); background: #fafcfb; }
    .adm-foot__right { display: flex; align-items: center; gap: 14px; }
    .adm-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 0 20px; border: 1px solid var(--field); border-radius: 10px; background: #fff; color: var(--ink); font: inherit; font-size: 15px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .adm-btn--primary { border-color: var(--g); background: var(--g); color: #fff; }
    .adm-btn--primary:hover { background: var(--g-dark); }
    .adm-btn--ghost { border-color: transparent; background: transparent; color: #334155; }
    .adm-btn[hidden] { display: none !important; }
    .adm-after { margin: 14px 0 0; text-align: center; font-size: 12.5px; color: var(--muted); }
    .adm-empty { padding: 32px; text-align: center; }

    /* No JS: show every step and only the submit button. */
    .adm:not(.adm-js) .adm-stepper, .adm:not(.adm-js) [data-step-nav] { display: none; }

    @media (max-width: 767.98px) {
        .public-site-main { padding: .75rem .75rem 6.5rem !important; }
        .adm { font-size: 15px; }
        .adm-title { font-size: 22px; }
        .adm-chips { display: none; }
        .adm-meta { display: block !important; }
        .adm-stepper { display: none !important; }
        .adm-progress { display: block; padding: 14px 14px 0; }
        .adm-bars { display: flex; gap: 4px; }
        .adm-bars span { flex: 1; height: 5px; border-radius: 3px; background: #dfe6e2; }
        .adm-bars span.is-on { background: var(--g); }
        .adm-progress__text { display: flex; justify-content: space-between; margin-top: 6px; font-size: 13px; font-weight: 600; }
        .adm-progress__text span:last-child { color: var(--g); }
        .adm-step { padding: 16px 14px 4px; }
        .adm-head { margin-bottom: 14px; }
        .adm-head h2 { font-size: 18px; }
        .adm-cheer { display: none; }
        .adm-g3, .adm-g4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .adm-g2.adm-g2--stack { grid-template-columns: 1fr; }
        .adm-basic { grid-template-columns: 1fr; }
        .adm-photo { min-height: 0; flex-direction: row; justify-content: flex-start; text-align: left; padding: 12px; gap: 12px; }
        .adm-photo__empty { flex-direction: row; gap: 8px; }
        .adm-photo__empty .adm-photo__tip { display: none; }
        .adm-photo__actions { flex-direction: row; width: auto; margin-left: auto; }
        .adm-photo.has-image { width: 160px; height: 240px; margin: 0 auto; flex-direction: column; }
        .adm-photo.has-image .adm-photo__actions { margin-left: 0; width: 100%; }
        .adm-photo-btn { min-height: 44px; font-size: 14px; }
        .adm-f--wide-sm { grid-column: 1 / -1; }
        .adm-in, .adm-choice { min-height: 46px; font-size: 16px; }
        .adm-foot { position: fixed; left: 0; right: 0; bottom: 0; z-index: 30; margin: 0; padding: 10px 14px 14px; border-top: 1px solid var(--line); background: #fff; }
        .adm-foot__count, .adm-foot__req { display: none; }
        .adm-foot__right { flex: 1; justify-content: flex-end; }
        .adm-foot__right .adm-btn--primary { flex: 1; min-height: 50px; font-size: 16px; }
        .adm-btn--ghost { min-height: 50px; padding: 0 14px; border-color: var(--field); }
        .adm-btn--ghost .adm-btn__text { display: none; }
        .adm-after { margin-bottom: 1rem; }
    }
</style>
@endsection

@section('content')
<div class="adm" data-admission-form data-start-step="{{ $startStep }}">
    <div class="adm-top">
        <div>
            <div class="adm-kicker">{{ $exam ? 'Admission ' . ($exam->academicSession?->name_en ?? '') : 'Admission' }}</div>
            <h1 class="adm-title">{{ $exam?->name ?? 'Apply for admission' }}</h1>
            @if($exam)
                <div class="adm-hint adm-meta" style="display:none;margin-top:2px">
                    {{ collect([$exam->exam_date?->format('d M Y'), $exam->reporting_time, $exam->venue])->filter()->implode(' · ') }} · Fee ৳ {{ number_format((float) $exam->form_fee, 0) }}
                </div>
            @endif
        </div>
        @if($exam)
            <div class="adm-chips">
                <span class="adm-chip">Exam <b>{{ $exam->exam_date?->format('d M Y') }}@if($exam->reporting_time), {{ $exam->reporting_time }}@endif</b></span>
                <span class="adm-chip">Venue <b>{{ $exam->venue ?: 'To be announced' }}</b></span>
                <span class="adm-chip">Form fee <b>৳ {{ number_format((float) $exam->form_fee, 0) }}</b></span>
            </div>
        @endif
    </div>

    @if(! $exam)
        <div class="adm-card adm-empty">
            <h2 style="margin:0 0 6px;font-size:20px">Admission is closed right now</h2>
            <p class="adm-hint" style="margin:0">There is no active admission exam. Please check back later, or <a href="{{ route('public.admission.search') }}">check an application you already sent</a>.</p>
        </div>
    @else
        <form method="POST" action="{{ route('public.admission.store') }}" enctype="multipart/form-data" class="adm-card" novalidate data-wizard>
            @csrf
            <input type="hidden" name="academic_session_id" value="{{ $exam->academic_session_id }}">
            @if(! empty($draftToken))
                <input type="hidden" name="draft_token" value="{{ $draftToken }}">
            @endif

            <nav class="adm-stepper" aria-label="Form steps">
                @foreach($steps as $number => $step)
                    <button type="button" class="adm-st" data-goto="{{ $number }}"><span class="adm-sd">{{ $number }}</span>{{ $step['label'] }}</button>
                @endforeach
            </nav>
            <div class="adm-progress" aria-hidden="true">
                <div class="adm-bars">@foreach($steps as $number => $step)<span data-bar="{{ $number }}"></span>@endforeach</div>
                <div class="adm-progress__text"><span data-progress-label>Step 1 of 5 · Applicant</span><span data-progress-cheer>{{ $steps[1]['cheer'] }}</span></div>
            </div>

            {{-- 1 · Applicant --}}
            <section class="adm-step" data-step="1" aria-labelledby="step1-title">
                <div class="adm-head"><div><h2 id="step1-title">About the applicant</h2><p>Use the name exactly as it is on the birth certificate.</p></div><span class="adm-cheer">{{ $steps[1]['cheer'] }}</span></div>
                <div class="adm-basic">
                    <div class="adm-g3">
                        <div class="adm-f adm-full">
                            <span class="adm-l" id="classLabel">Applying for class <b>*</b></span>
                            <div class="adm-choices @error('school_class_id') is-invalid @enderror" role="radiogroup" aria-labelledby="classLabel">
                                @forelse($examClasses as $class)
                                    <label class="adm-choice"><input type="radio" name="school_class_id" value="{{ $class->id }}" required @checked((string) $val('school_class_id') === (string) $class->id)>{{ $class->name_en }}</label>
                                @empty
                                    <span class="adm-hint">No class is open for admission yet.</span>
                                @endforelse
                            </div>
                            @error('school_class_id')<span class="adm-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="adm-f adm-f--wide-sm">
                            <label class="adm-l" for="full_name_en">Name (English) <b>*</b></label>
                            <input id="full_name_en" name="full_name_en" class="adm-in @error('full_name_en') is-invalid @enderror" value="{{ $val('full_name_en') }}" required autocomplete="name" maxlength="255">
                            @error('full_name_en')<span class="adm-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="adm-f adm-f--wide-sm">
                            <label class="adm-l" for="full_name_bn">Name (Bangla)<span class="adm-bn">নাম</span></label>
                            <input id="full_name_bn" name="full_name_bn" class="adm-in @error('full_name_bn') is-invalid @enderror" value="{{ $val('full_name_bn') }}" maxlength="255" lang="bn">
                            @error('full_name_bn')<span class="adm-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="adm-f">
                            <label class="adm-l" for="date_of_birth">Date of birth</label>
                            <input id="date_of_birth" name="date_of_birth" class="adm-in @error('date_of_birth') is-invalid @enderror" value="{{ $dob }}" placeholder="dd/mm/yyyy" autocomplete="bday" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}" data-datepicker>
                            @error('date_of_birth')<span class="adm-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="adm-f">
                            <span class="adm-l" id="genderLabel">Gender <b>*</b></span>
                            <div class="adm-choices adm-choices--fill @error('gender') is-invalid @enderror" role="radiogroup" aria-labelledby="genderLabel">
                                @foreach(\App\Models\Student::GENDERS as $key => $label)
                                    <label class="adm-choice"><input type="radio" name="gender" value="{{ $key }}" required @checked((string) $val('gender') === (string) $key)>{{ $label }}</label>
                                @endforeach
                            </div>
                            @error('gender')<span class="adm-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="adm-f">
                            <label class="adm-l" for="religion">Religion <b>*</b></label>
                            <select id="religion" name="religion" class="adm-in @error('religion') is-invalid @enderror" required>
                                <option value="">Select</option>
                                @foreach(\App\Models\Student::RELIGIONS as $key => $label)
                                    <option value="{{ $key }}" @selected((string) $val('religion') === (string) $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('religion')<span class="adm-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="adm-f adm-f--wide-sm">
                            <label class="adm-l" for="birth_certificate_number">Birth certificate no.</label>
                            <input id="birth_certificate_number" name="birth_certificate_number" class="adm-in @error('birth_certificate_number') is-invalid @enderror" value="{{ $val('birth_certificate_number') }}" inputmode="numeric" placeholder="{{ __('17 digits. Bangla digits are fine.') }}" maxlength="40">
                            @error('birth_certificate_number')<span class="adm-err">{{ $message }}</span>@enderror
                        </div>
                        <div class="adm-f">
                            <label class="adm-l" for="blood_group">Blood group</label>
                            <select id="blood_group" name="blood_group" class="adm-in @error('blood_group') is-invalid @enderror">
                                <option value="">Don't know</option>
                                @foreach(\App\Models\Student::BLOOD_GROUPS as $key => $label)
                                    <option value="{{ $key }}" @selected((string) $val('blood_group') === (string) $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="adm-f">
                            <label class="adm-l" for="disable">Any disability?</label>
                            <select id="disable" name="disable" class="adm-in">
                                <option value="0" @selected((string) $val('disable', '0') === '0')>No</option>
                                <option value="1" @selected((string) $val('disable') === '1')>Yes</option>
                            </select>
                        </div>
                    </div>
                    <div class="adm-f">
                        <span class="adm-l" id="photoLabel">Photo</span>
                        <div class="adm-photo {{ $draftPhoto ? 'has-image' : '' }} @error('image') is-invalid @enderror" data-photo role="group" aria-labelledby="photoLabel">
                            <img class="adm-photo__img" alt="Selected photo" @if($draftPhoto) src="{{ $draftPhoto }}" @else hidden @endif data-photo-preview>
                            <div class="adm-photo__empty">
                                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#0b6b3a" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="9" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
                                <strong>Add a photo</strong>
                                <span class="adm-hint adm-photo__tip">Face the camera against a plain wall</span>
                            </div>
                            <div class="adm-photo__actions">
                                <button type="button" class="adm-photo-btn adm-photo-btn--primary" data-photo-camera>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg><span data-camera-label>{{ $draftPhoto ? 'Retake' : 'Take photo' }}</span>
                                </button>
                                <button type="button" class="adm-photo-btn" data-photo-upload>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg><span data-upload-label>{{ $draftPhoto ? 'Change' : 'Upload' }}</span>
                                </button>
                            </div>
                        </div>
                        {{-- The field the form sends. The camera and the crop step put a 300 × 450 JPEG here; without JavaScript it is a normal file picker. --}}
                        <input type="file" name="image" class="adm-in adm-photo-native" accept="image/jpeg,image/png,image/webp,image/gif" data-photo-input aria-describedby="photoHint" style="padding-top:9px">
                        <input type="file" accept="image/*" hidden data-photo-pick>
                        <input type="file" accept="image/*" capture="user" hidden data-photo-capture>
                        <span class="adm-hint" id="photoHint">Any photo works: you can crop it next. It's saved as 300 × 450 pixels, under {{ \App\Rules\MaxImageSize::KB }} KB.</span>
                        <span class="adm-err" data-photo-error @if(! $errors->has('image')) hidden @endif>@error('image'){{ $message }}@enderror</span>
                        @if($draftPhoto)
                            <span class="adm-hint">Your saved photo will be kept unless you choose a new one.</span>
                        @endif
                    </div>
                </div>
            </section>

            {{-- 2 · Parents --}}
            <section class="adm-step" data-step="2" aria-labelledby="step2-title">
                <div class="adm-head"><div><h2 id="step2-title">Parents</h2><p>We send exam and result updates by mobile.</p></div><span class="adm-cheer">{{ $steps[2]['cheer'] }}</span></div>
                <div class="adm-note" data-phone-note>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" style="flex:none"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                    <span>Give at least one mobile number, the father's or the mother's.</span>
                </div>
                <div class="adm-g2 adm-g2--stack">
                    @foreach(['father' => ['Father', 'fathers_profession_id', $fatherMore], 'mother' => ['Mother', 'mothers_profession_id', $motherMore]] as $who => [$title, $professionField, $openMore])
                        <div class="adm-pcard">
                            <h3>{{ $title }}</h3>
                            <div class="adm-f">
                                <label class="adm-l" for="{{ $who }}_name">Name <b>*</b></label>
                                <input id="{{ $who }}_name" name="{{ $who }}_name" class="adm-in @error($who . '_name') is-invalid @enderror" value="{{ $val($who . '_name') }}" required maxlength="255">
                                @error($who . '_name')<span class="adm-err">{{ $message }}</span>@enderror
                            </div>
                            <div class="adm-f">
                                <label class="adm-l" for="{{ $who }}_phone">Mobile</label>
                                <input id="{{ $who }}_phone" name="{{ $who }}_phone" type="tel" class="adm-in @error($who . '_phone') is-invalid @enderror" value="{{ $val($who . '_phone') }}" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel" maxlength="50" data-parent-phone>
                                @error($who . '_phone')<span class="adm-err">{{ $message }}</span>@enderror
                            </div>
                            <div class="adm-more-body adm-g2" id="{{ $who }}More" @unless($openMore) hidden @endunless>
                                <div class="adm-f adm-full">
                                    <label class="adm-l" for="{{ $professionField }}">Profession</label>
                                    <select id="{{ $professionField }}" name="{{ $professionField }}" class="adm-in">
                                        <option value="">Select</option>
                                        @foreach($professions as $profession)
                                            <option value="{{ $profession->id }}" @selected((string) $val($professionField) === (string) $profession->id)>{{ $profession->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="adm-f adm-f--wide-sm">
                                    <label class="adm-l" for="{{ $who }}_nid_number">NID number</label>
                                    <input id="{{ $who }}_nid_number" name="{{ $who }}_nid_number" class="adm-in" value="{{ $val($who . '_nid_number') }}" inputmode="numeric" maxlength="255">
                                </div>
                                <div class="adm-f adm-f--wide-sm">
                                    <label class="adm-l" for="{{ $who }}_email">Email</label>
                                    <input id="{{ $who }}_email" name="{{ $who }}_email" type="email" class="adm-in @error($who . '_email') is-invalid @enderror" value="{{ $val($who . '_email') }}" maxlength="255">
                                    @error($who . '_email')<span class="adm-err">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <button type="button" class="adm-more" aria-controls="{{ $who }}More" aria-expanded="{{ $openMore ? 'true' : 'false' }}" data-more data-open-text="− Fewer details" data-closed-text="+ Profession, NID, email (optional)">{{ $openMore ? '− Fewer details' : '+ Profession, NID, email (optional)' }}</button>
                        </div>
                    @endforeach
                </div>
                <div class="adm-g3" style="margin-top:14px">
                    <div class="adm-f">
                        <label class="adm-l" for="annual_income">Family yearly income (৳) <span class="adm-opt-tag">optional</span></label>
                        <input id="annual_income" name="annual_income" class="adm-in" value="{{ $val('annual_income') }}" inputmode="numeric" maxlength="255">
                    </div>
                </div>
            </section>

            {{-- 3 · Guardian --}}
            <section class="adm-step" data-step="3" aria-labelledby="step3-title">
                <div class="adm-head"><div><h2 id="step3-title">Who is the guardian?</h2><p>The person responsible for the applicant at school.</p></div><span class="adm-cheer">{{ $steps[3]['cheer'] }}</span></div>
                <div class="adm-g3" role="radiogroup" aria-labelledby="step3-title">
                    @foreach(['1' => ['Father', "Use the father's details"], '2' => ['Mother', "Use the mother's details"], '3' => ['Someone else', 'Add another person']] as $key => [$label, $text])
                        <label class="adm-gopt adm-f--wide-sm"><input type="radio" name="guardian_type" value="{{ $key }}" @checked($guardianType === $key) data-guardian-type><strong>{{ $label }}</strong><span>{{ $text }}</span></label>
                    @endforeach
                </div>
                <div class="adm-g3" style="margin-top:16px" data-guardian-fields @unless($guardianType === '3') hidden @endunless>
                    <div class="adm-f adm-f--wide-sm">
                        <label class="adm-l" for="guardian_name">Name <b>*</b></label>
                        <input id="guardian_name" name="guardian_name" class="adm-in @error('guardian_name') is-invalid @enderror" value="{{ $val('guardian_name') }}" maxlength="255" data-guardian-required>
                        @error('guardian_name')<span class="adm-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="adm-f">
                        <label class="adm-l" for="guardian_relation">Relation <b>*</b></label>
                        <input id="guardian_relation" name="guardian_relation" class="adm-in @error('guardian_relation') is-invalid @enderror" value="{{ $val('guardian_relation') }}" placeholder="e.g. Uncle" maxlength="255" data-guardian-required>
                        @error('guardian_relation')<span class="adm-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="adm-f">
                        <label class="adm-l" for="guardian_phone">Mobile <b>*</b></label>
                        <input id="guardian_phone" name="guardian_phone" type="tel" class="adm-in @error('guardian_phone') is-invalid @enderror" value="{{ $val('guardian_phone') }}" placeholder="01XXXXXXXXX" inputmode="tel" maxlength="50" data-guardian-required>
                        @error('guardian_phone')<span class="adm-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="adm-f">
                        <label class="adm-l" for="guardian_profession_id">Profession</label>
                        <select id="guardian_profession_id" name="guardian_profession_id" class="adm-in">
                            <option value="">Select</option>
                            @foreach($professions as $profession)
                                <option value="{{ $profession->id }}" @selected((string) $val('guardian_profession_id') === (string) $profession->id)>{{ $profession->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="adm-f">
                        <label class="adm-l" for="guardian_email">Email</label>
                        <input id="guardian_email" name="guardian_email" type="email" class="adm-in @error('guardian_email') is-invalid @enderror" value="{{ $val('guardian_email') }}" maxlength="255">
                        @error('guardian_email')<span class="adm-err">{{ $message }}</span>@enderror
                    </div>
                    <div class="adm-f adm-f--wide-sm">
                        <label class="adm-l" for="guardian_address">Address</label>
                        <input id="guardian_address" name="guardian_address" class="adm-in" value="{{ $val('guardian_address') }}">
                    </div>
                </div>
            </section>

            {{-- 4 · Address --}}
            <section class="adm-step" data-step="4" aria-labelledby="step4-title">
                <div class="adm-head"><div><h2 id="step4-title">Where does the applicant live?</h2><p>Pick from the lists, then add the house or village.</p></div><span class="adm-cheer">{{ $steps[4]['cheer'] }}</span></div>
                @foreach(['present' => $present, 'permanent' => $permanent] as $prefix => $options)
                    <div @if($prefix === 'permanent') data-permanent-address @if($sameAddress) hidden @endif @endif>
                        @if($prefix === 'permanent')<div class="adm-subhead">Permanent address</div>@endif
                        <div class="adm-g4" data-location="{{ $prefix }}">
                            <div class="adm-f">
                                <label class="adm-l" for="{{ $prefix }}_division_id">Division</label>
                                <select id="{{ $prefix }}_division_id" name="{{ $prefix }}_division_id" class="adm-in" data-level="division">
                                    <option value="">Select</option>
                                    @foreach($divisions as $item)<option value="{{ $item->id }}" @selected((string) $val($prefix . '_division_id') === (string) $item->id)>{{ $item->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="adm-f">
                                <label class="adm-l" for="{{ $prefix }}_district_id">District</label>
                                <select id="{{ $prefix }}_district_id" name="{{ $prefix }}_district_id" class="adm-in" data-level="district">
                                    <option value="">Select</option>
                                    @foreach($options['districts'] as $item)<option value="{{ $item->id }}" @selected((string) $val($prefix . '_district_id') === (string) $item->id)>{{ $item->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="adm-f">
                                <label class="adm-l" for="{{ $prefix }}_police_station_id">Police station</label>
                                <select id="{{ $prefix }}_police_station_id" name="{{ $prefix }}_police_station_id" class="adm-in" data-level="police_station">
                                    <option value="">Select</option>
                                    @foreach($options['policeStations'] as $item)<option value="{{ $item->id }}" @selected((string) $val($prefix . '_police_station_id') === (string) $item->id)>{{ $item->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="adm-f">
                                <label class="adm-l" for="{{ $prefix }}_post_office_id">Post office</label>
                                <select id="{{ $prefix }}_post_office_id" name="{{ $prefix }}_post_office_id" class="adm-in" data-level="post_office">
                                    <option value="">Select</option>
                                    @foreach($options['postOffices'] as $item)<option value="{{ $item->id }}" @selected((string) $val($prefix . '_post_office_id') === (string) $item->id)>{{ $item->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="adm-f adm-full">
                                <label class="adm-l" for="{{ $prefix }}_address">House, road, village or area</label>
                                <input id="{{ $prefix }}_address" name="{{ $prefix }}_address" class="adm-in" value="{{ $val($prefix . '_address') }}" autocomplete="street-address">
                            </div>
                        </div>
                    </div>
                    @if($prefix === 'present')
                        <label class="adm-check" style="margin-top:6px"><input type="checkbox" @checked($sameAddress) data-same-address>Permanent address is the same</label>
                    @endif
                @endforeach
            </section>

            {{-- 5 · Previous school --}}
            <section class="adm-step" data-step="5" aria-labelledby="step5-title">
                <div class="adm-head"><div><h2 id="step5-title">Previous school</h2><p>All optional. Skip this if it is the applicant's first school.</p></div><span class="adm-cheer">{{ $steps[5]['cheer'] }}</span></div>
                <div class="adm-g3">
                    <div class="adm-f adm-f--wide-sm">
                        <label class="adm-l" for="previous_school">School name</label>
                        <input id="previous_school" name="previous_school" class="adm-in" value="{{ $val('previous_school') }}" maxlength="255">
                    </div>
                    <div class="adm-f">
                        <label class="adm-l" for="previous_class_appeared">Last class completed</label>
                        <input id="previous_class_appeared" name="previous_class_appeared" class="adm-in" value="{{ $val('previous_class_appeared') }}" placeholder="e.g. Class 6" maxlength="255">
                    </div>
                    <div class="adm-f">
                        <label class="adm-l" for="tc_number">TC number</label>
                        <input id="tc_number" name="tc_number" class="adm-in" value="{{ $val('tc_number') }}" maxlength="255">
                    </div>
                </div>
            </section>

            <div class="adm-foot">
                <button type="button" class="adm-btn adm-btn--ghost" data-step-nav data-back hidden aria-label="Back">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg><span class="adm-btn__text">Back</span>
                </button>
                <span class="adm-hint adm-foot__req" data-required-note>Fields with <b style="color:#b91c1c">*</b> are required.</span>
                <div class="adm-foot__right">
                    <span class="adm-hint adm-foot__count" data-step-nav data-step-count>Step 1 of 5</span>
                    <button type="button" class="adm-btn adm-btn--primary" data-step-nav data-next>
                        <span data-next-label>Next: Parents</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                    <button type="submit" class="adm-btn adm-btn--primary" data-submit>
                        Review application
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </div>
            </div>
        </form>
        <p class="adm-after">Nothing is sent to the school until you confirm on the review page.</p>

        <dialog class="adm-dialog" data-camera-dialog aria-labelledby="cameraTitle">
            <div class="adm-dialog__head"><h2 id="cameraTitle">Take a photo</h2><button type="button" class="adm-dialog__close" data-dialog-close aria-label="Close">&times;</button></div>
            <div class="adm-dialog__body">
                <div class="adm-cam"><video playsinline muted autoplay data-camera-video></video><div class="adm-cam__frame" aria-hidden="true"><div class="adm-cam__face"></div></div></div>
                <p class="adm-hint" style="margin:0;text-align:center">Face the camera against a plain wall, with good light on the face. Keep the head inside the oval.</p>
            </div>
            <div class="adm-dialog__foot">
                <button type="button" class="adm-btn" data-dialog-close>Cancel</button>
                <button type="button" class="adm-btn adm-btn--primary" data-camera-shoot>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4" fill="currentColor"/></svg>Capture
                </button>
            </div>
        </dialog>

        <dialog class="adm-dialog" data-crop-dialog aria-labelledby="cropTitle">
            <div class="adm-dialog__head"><h2 id="cropTitle">Adjust the photo</h2><button type="button" class="adm-dialog__close" data-dialog-close aria-label="Close">&times;</button></div>
            <div class="adm-dialog__body">
                <div class="adm-crop"><canvas width="600" height="900" tabindex="0" aria-label="Photo crop area. Drag, or use the arrow keys, to move the photo." data-crop-canvas></canvas></div>
                <label class="adm-zoom"><span>Zoom</span><input type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom></label>
                <p class="adm-hint" style="margin:0;text-align:center">Drag to move. Keep the face in the middle with a little space above the head.</p>
            </div>
            <div class="adm-dialog__foot">
                <button type="button" class="adm-btn" data-crop-again>Choose another</button>
                <button type="button" class="adm-btn adm-btn--primary" data-crop-use>Use this photo</button>
            </div>
        </dialog>
    @endif
</div>
@endsection

@section('scripts')
<script>
(function () {
    var root = document.querySelector('[data-admission-form]');
    var form = root && root.querySelector('[data-wizard]');
    if (!form) { return; }

    var steps = Array.prototype.slice.call(form.querySelectorAll('[data-step]'));
    var total = steps.length;
    var labels = @json(collect($steps)->pluck('label')->values());
    var cheers = @json(collect($steps)->pluck('cheer')->values());
    var stepButtons = Array.prototype.slice.call(form.querySelectorAll('[data-goto]'));
    var backBtn = form.querySelector('[data-back]');
    var nextBtn = form.querySelector('[data-next]');
    var submitBtn = form.querySelector('[data-submit]');
    var current = parseInt(root.dataset.startStep, 10) || 1;
    var furthest = current;

    root.classList.add('adm-js');

    // ---------- Step navigation ----------
    function show(step, focus) {
        current = Math.max(1, Math.min(total, step));
        furthest = Math.max(furthest, current);
        steps.forEach(function (section) {
            section.classList.toggle('is-active', parseInt(section.dataset.step, 10) === current);
        });
        stepButtons.forEach(function (button) {
            var n = parseInt(button.dataset.goto, 10);
            button.classList.toggle('is-done', n < current);
            button.disabled = n > furthest;
            button.querySelector('.adm-sd').textContent = n < current ? '✓' : String(n);
            if (n === current) { button.setAttribute('aria-current', 'step'); } else { button.removeAttribute('aria-current'); }
        });
        form.querySelectorAll('[data-bar]').forEach(function (bar) { bar.classList.toggle('is-on', parseInt(bar.dataset.bar, 10) <= current); });
        var label = form.querySelector('[data-progress-label]');
        if (label) { label.textContent = 'Step ' + current + ' of ' + total + ' · ' + labels[current - 1]; }
        var cheer = form.querySelector('[data-progress-cheer]');
        if (cheer) { cheer.textContent = cheers[current - 1]; }
        form.querySelector('[data-step-count]').textContent = 'Step ' + current + ' of ' + total;
        backBtn.hidden = current === 1;
        form.querySelector('[data-required-note]').hidden = current !== 1;
        nextBtn.hidden = current === total;
        submitBtn.hidden = current !== total;
        if (current < total) { form.querySelector('[data-next-label]').textContent = 'Next: ' + labels[current]; }
        if (focus) {
            var heading = steps[current - 1].querySelector('h2');
            heading.setAttribute('tabindex', '-1');
            heading.focus({ preventScroll: true });
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    // Check the visible step before moving on; the server checks everything again.
    function stepIsValid(step) {
        var section = steps[step - 1];
        var fields = Array.prototype.slice.call(section.querySelectorAll('input, select, textarea'))
            .filter(function (field) { return !field.disabled && field.type !== 'hidden' && !field.closest('[hidden]'); });
        for (var i = 0; i < fields.length; i++) {
            if (!fields[i].checkValidity()) {
                fields[i].reportValidity();
                return false;
            }
        }
        if (step === 2) {
            var phones = Array.prototype.slice.call(section.querySelectorAll('[data-parent-phone]'));
            if (!phones.some(function (input) { return input.value.trim() !== ''; })) {
                phones[0].setCustomValidity("Give at least one mobile number, the father's or the mother's.");
                phones[0].reportValidity();
                phones[0].addEventListener('input', function clear() { phones[0].setCustomValidity(''); phones[0].removeEventListener('input', clear); });
                return false;
            }
        }
        return true;
    }

    nextBtn.addEventListener('click', function () { if (stepIsValid(current)) { show(current + 1, true); } });
    backBtn.addEventListener('click', function () { show(current - 1, true); });
    stepButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var target = parseInt(button.dataset.goto, 10);
            if (target > current && !stepIsValid(current)) { return; }
            show(target, true);
        });
    });
    // Enter in a text field moves to the next step instead of submitting early.
    form.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.matches('input:not([type=submit]):not([type=checkbox]):not([type=radio])') && current < total) {
            event.preventDefault();
            nextBtn.click();
        }
    });
    form.addEventListener('submit', function (event) {
        for (var s = 1; s <= total; s++) {
            if (!stepIsValid(s)) { event.preventDefault(); show(s, false); stepIsValid(s); return; }
        }
        if (sameAddress && sameAddress.checked) { copyPresentToPermanent(); }
        submitBtn.disabled = true;
        submitBtn.firstChild.textContent = 'Sending… ';
    });

    // ---------- "More details" toggles ----------
    form.querySelectorAll('[data-more]').forEach(function (button) {
        button.addEventListener('click', function () {
            var body = document.getElementById(button.getAttribute('aria-controls'));
            var open = body.hidden;
            body.hidden = !open;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.textContent = open ? button.dataset.openText : button.dataset.closedText;
        });
    });

    // ---------- Guardian ----------
    var guardianFields = form.querySelector('[data-guardian-fields]');
    function syncGuardian() {
        var other = (form.querySelector('[data-guardian-type]:checked') || {}).value === '3';
        guardianFields.hidden = !other;
        guardianFields.querySelectorAll('[data-guardian-required]').forEach(function (input) { input.required = other; });
    }
    form.querySelectorAll('[data-guardian-type]').forEach(function (input) { input.addEventListener('change', syncGuardian); });
    syncGuardian();

    // ---------- Address lookups ----------
    var lookups = {
        division: { url: @json(route('public.admission.districts')), param: 'division_id', key: 'districts', child: 'district' },
        district: { url: @json(route('public.admission.police-stations')), param: 'district_id', key: 'police_stations', child: 'police_station' },
        police_station: { url: @json(route('public.admission.post-offices')), param: 'police_station_id', key: 'post_offices', child: 'post_office' }
    };
    var order = ['division', 'district', 'police_station', 'post_office'];

    function fill(select, items, selected) {
        select.innerHTML = '<option value="">Select</option>';
        items.forEach(function (item) {
            var option = new Option(item.name, item.id);
            if (selected && String(selected) === String(item.id)) { option.selected = true; }
            select.add(option);
        });
    }
    function load(group, level, value, selectedChild) {
        var rule = lookups[level];
        if (!rule) { return Promise.resolve(); }
        var child = group.querySelector('[data-level="' + rule.child + '"]');
        order.slice(order.indexOf(rule.child)).forEach(function (name) { fill(group.querySelector('[data-level="' + name + '"]'), []); });
        if (!value) { return Promise.resolve(); }
        child.disabled = true;
        child.options[0].textContent = 'Loading…';
        return fetch(rule.url + '?' + rule.param + '=' + encodeURIComponent(value), { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.ok ? response.json() : {}; })
            .then(function (data) { fill(child, data[rule.key] || [], selectedChild); })
            .catch(function () { fill(child, []); })
            .finally(function () { child.disabled = false; });
    }
    form.querySelectorAll('[data-location]').forEach(function (group) {
        group.querySelectorAll('[data-level]').forEach(function (select) {
            select.addEventListener('change', function () { load(group, select.dataset.level, select.value); });
        });
    });

    // ---------- Same address ----------
    var sameAddress = form.querySelector('[data-same-address]');
    var permanentBox = form.querySelector('[data-permanent-address]');
    var presentGroup = form.querySelector('[data-location="present"]');
    var permanentGroup = form.querySelector('[data-location="permanent"]');
    function copyPresentToPermanent() {
        // Copy the present address (and its option lists) so the permanent fields are sent with the same values.
        order.forEach(function (level) {
            var from = presentGroup.querySelector('[data-level="' + level + '"]');
            var to = permanentGroup.querySelector('[data-level="' + level + '"]');
            to.innerHTML = from.innerHTML;
            to.value = from.value;
        });
        permanentGroup.querySelector('[name="permanent_address"]').value = presentGroup.querySelector('[name="present_address"]').value;
    }
    if (sameAddress) {
        sameAddress.addEventListener('change', function () {
            if (!sameAddress.checked) { copyPresentToPermanent(); }
            permanentBox.hidden = sameAddress.checked;
        });
    }

    // ---------- Photo: camera, upload, crop ----------
    // Every photo (camera or upload) goes through the crop step and is saved as a 300 × 450 JPEG under
    // MaxImageSize::KB, which is exactly what publicStore() accepts. It is then put into the form's image field.
    var OUT_W = 300, OUT_H = 450, MAX_BYTES = {{ \App\Rules\MaxImageSize::KB - 5 }} * 1024;
    var photo = form.querySelector('[data-photo]');
    var photoInput = form.querySelector('[data-photo-input]');
    var pickInput = form.querySelector('[data-photo-pick]');
    var captureInput = form.querySelector('[data-photo-capture]');
    var preview = form.querySelector('[data-photo-preview]');
    var photoError = form.querySelector('[data-photo-error]');
    var cameraDialog = root.querySelector('[data-camera-dialog]');
    var cropDialog = root.querySelector('[data-crop-dialog]');
    var video = root.querySelector('[data-camera-video]');
    var cropCanvas = root.querySelector('[data-crop-canvas]');
    var zoomInput = root.querySelector('[data-crop-zoom]');
    var stream = null;
    var lastSource = 'upload';
    var crop = null;
    var canSetFiles = typeof DataTransfer === 'function';

    function photoProblem(message) {
        photoError.textContent = message || '';
        photoError.hidden = !message;
        photo.classList.toggle('is-invalid', !!message);
    }
    function openDialog(dialog) {
        if (typeof dialog.showModal === 'function') { dialog.setAttribute('data-native', ''); dialog.showModal(); }
        else { dialog.setAttribute('open', ''); }
    }
    function closeDialog(dialog) {
        if (typeof dialog.close === 'function' && dialog.open) { dialog.close(); } else { dialog.removeAttribute('open'); }
    }
    root.querySelectorAll('[data-dialog-close]').forEach(function (button) {
        button.addEventListener('click', function () { closeDialog(button.closest('dialog')); });
    });

    // Without a way to fill the file field (very old browsers), keep the plain file picker.
    if (!canSetFiles) {
        photo.hidden = true;
        photoInput.style.display = 'block';
    }

    // Camera: phones use their own camera app (better quality, no permission prompt);
    // computers use a live preview here when the page is on HTTPS.
    var isPhone = window.matchMedia('(pointer: coarse)').matches;
    var canLiveCamera = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.isSecureContext);

    function stopCamera() {
        if (stream) { stream.getTracks().forEach(function (track) { track.stop(); }); stream = null; }
        video.srcObject = null;
    }
    cameraDialog.addEventListener('close', stopCamera);

    form.querySelector('[data-photo-camera]').addEventListener('click', function () {
        photoProblem('');
        lastSource = 'camera';
        if (isPhone || !canLiveCamera) { captureInput.click(); return; }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false })
            .then(function (mediaStream) {
                stream = mediaStream;
                video.srcObject = mediaStream;
                openDialog(cameraDialog);
                var playing = video.play();
                if (playing && playing.catch) { playing.catch(function () {}); }
            })
            .catch(function () {
                photoProblem("We couldn't open the camera. Allow camera access in the browser, or use Upload instead.");
            });
    });
    root.querySelector('[data-camera-shoot]').addEventListener('click', function () {
        if (!video.videoWidth) { return; }
        var shot = document.createElement('canvas');
        shot.width = video.videoWidth;
        shot.height = video.videoHeight;
        shot.getContext('2d').drawImage(video, 0, 0);
        closeDialog(cameraDialog);
        startCrop(shot, shot.width, shot.height);
    });

    form.querySelector('[data-photo-upload]').addEventListener('click', function () {
        photoProblem('');
        lastSource = 'upload';
        pickInput.click();
    });
    [pickInput, captureInput].forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files[0];
            input.value = '';
            if (!file) { return; }
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () { startCrop(img, img.naturalWidth, img.naturalHeight); };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                photoProblem("This file can't be opened as a picture. Please choose a JPG or PNG photo.");
            };
            img.src = url;
        });
    });

    // Crop: the frame is the 300 × 450 output; the canvas draws it at 2× for sharpness.
    var ctx = cropCanvas.getContext('2d');
    function clampCrop() {
        var w = crop.sw * crop.base * crop.zoom, h = crop.sh * crop.base * crop.zoom;
        crop.x = Math.min(0, Math.max(OUT_W - w, crop.x));
        crop.y = Math.min(0, Math.max(OUT_H - h, crop.y));
    }
    function drawCrop(context, ratio) {
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, OUT_W, OUT_H);
        context.imageSmoothingQuality = 'high';
        var s = crop.base * crop.zoom;
        context.drawImage(crop.src, crop.x, crop.y, crop.sw * s, crop.sh * s);
    }
    function startCrop(src, sw, sh) {
        var base = Math.max(OUT_W / sw, OUT_H / sh);
        // Start centred, nudged up a little so the face (usually in the upper half) stays in frame.
        crop = { src: src, sw: sw, sh: sh, base: base, zoom: 1, x: (OUT_W - sw * base) / 2, y: (OUT_H - sh * base) / 2.6 };
        clampCrop();
        zoomInput.value = 1;
        drawCrop(ctx, 2);
        openDialog(cropDialog);
        cropCanvas.focus({ preventScroll: true });
    }
    zoomInput.addEventListener('input', function () {
        if (!crop) { return; }
        var oldScale = crop.base * crop.zoom;
        var cx = (OUT_W / 2 - crop.x) / oldScale, cy = (OUT_H / 2 - crop.y) / oldScale;
        crop.zoom = parseFloat(zoomInput.value);
        var newScale = crop.base * crop.zoom;
        crop.x = OUT_W / 2 - cx * newScale;
        crop.y = OUT_H / 2 - cy * newScale;
        clampCrop();
        drawCrop(ctx, 2);
    });
    var drag = null;
    cropCanvas.addEventListener('pointerdown', function (event) {
        if (!crop) { return; }
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY };
        cropCanvas.setPointerCapture(event.pointerId);
    });
    cropCanvas.addEventListener('pointermove', function (event) {
        if (!drag || drag.id !== event.pointerId) { return; }
        var k = OUT_W / cropCanvas.getBoundingClientRect().width;
        crop.x += (event.clientX - drag.x) * k;
        crop.y += (event.clientY - drag.y) * k;
        drag.x = event.clientX; drag.y = event.clientY;
        clampCrop();
        drawCrop(ctx, 2);
    });
    ['pointerup', 'pointercancel'].forEach(function (type) { cropCanvas.addEventListener(type, function () { drag = null; }); });
    cropCanvas.addEventListener('keydown', function (event) {
        var moves = { ArrowLeft: [10, 0], ArrowRight: [-10, 0], ArrowUp: [0, 10], ArrowDown: [0, -10] };
        if (!crop || !moves[event.key]) { return; }
        event.preventDefault();
        crop.x += moves[event.key][0];
        crop.y += moves[event.key][1];
        clampCrop();
        drawCrop(ctx, 2);
    });
    root.querySelector('[data-crop-again]').addEventListener('click', function () {
        closeDialog(cropDialog);
        (lastSource === 'camera' ? form.querySelector('[data-photo-camera]') : pickInput).click();
    });
    root.querySelector('[data-crop-use]').addEventListener('click', function () {
        var out = document.createElement('canvas');
        out.width = OUT_W;
        out.height = OUT_H;
        drawCrop(out.getContext('2d'), 1);
        // Lower the JPEG quality step by step until the file is under the size limit.
        (function encode(quality) {
            out.toBlob(function (blob) {
                if (!blob) { photoProblem("Sorry, this photo couldn't be prepared. Please try another one."); return; }
                if (blob.size > MAX_BYTES && quality > 0.5) { encode(quality - 0.08); return; }
                var file = new File([blob], 'photo.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                var transfer = new DataTransfer();
                transfer.items.add(file);
                photoInput.files = transfer.files;
                if (preview.src && preview.src.indexOf('blob:') === 0) { URL.revokeObjectURL(preview.src); }
                preview.src = URL.createObjectURL(blob);
                preview.hidden = false;
                photo.classList.add('has-image');
                form.querySelector('[data-camera-label]').textContent = 'Retake';
                form.querySelector('[data-upload-label]').textContent = 'Change';
                photoProblem('');
                closeDialog(cropDialog);
            }, 'image/jpeg', quality);
        })(0.92);
    });

    // ---------- Date of birth ----------
    if (window.jQuery && jQuery.fn.datepicker) {
        jQuery(form.querySelector('[data-datepicker]')).datepicker({ format: 'dd/mm/yyyy', autoclose: true, todayHighlight: true, startView: 2, endDate: new Date(), orientation: 'bottom' });
    }

    show(current, false);
})();
</script>
@endsection
