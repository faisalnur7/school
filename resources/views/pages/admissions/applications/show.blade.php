@extends('layouts.master')

@section('contents')
{{-- Detail page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $data = $application->applicant_data ?? [];
    $name = $data['full_name_en'] ?? $application->full_name_en ?? '-';
    $image = $application->image ?? ($data['image'] ?? null);
    $imagePath = $image && file_exists(public_path($image)) ? asset($image) : null;
    $field = fn ($key) => ($data[$key] ?? $application->{$key} ?? null) ?: '—';
    $trimMark = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.');

    $isPaid = $application->payment_status === 'paid';
    $hasPassed = $application->result_status === 'passed';
    $isAbsent = $application->admitCard?->attendance_status === 'absent';
    $hasResult = in_array($application->result_status, ['passed', 'failed'], true);
    $isConverted = $application->conversion_status === 'converted' && $application->convertedStudent;
    $selectedDecision = old('decision', $application->review_status);
    $payment = $application->payment;
    $paidAmount = $payment ? (float) ($payment->total_amount ?: $payment->amount) : null;
    $canViewStudents = auth()->user()?->hasAnyPermission(['view_students', 'view_card_add_student']);

    // Progress tracker: each stage is done, the current one, or still to come.
    $stages = [
        ['label' => __('Applied'), 'done' => true, 'value' => $application->created_at?->format('d M Y') ?? '—'],
        ['label' => __('Fee'), 'done' => $isPaid, 'value' => $isPaid ? '৳ ' . number_format($paidAmount ?? 0, 0) . ($payment?->payment_method ? ' · ' . $payment->payment_method : '') : __('Not paid')],
        ['label' => __('Result'), 'done' => $hasResult, 'blocked' => $hasResult && ! $hasPassed,
            'value' => $isAbsent ? __('Absent') : ($hasResult ? ($hasPassed ? __('Passed') : __('Failed')) . ($application->total_marks !== null ? ' · ' . $trimMark($application->total_marks) : '') : __('Not entered'))],
        ['label' => __('Review'), 'done' => $application->review_status === 'approved', 'blocked' => $application->review_status === 'rejected',
            'value' => ['approved' => __('Approved'), 'rejected' => __('Rejected')][$application->review_status] ?? __('Waiting for decision')],
        ['label' => __('Enrolment'), 'done' => (bool) $isConverted, 'value' => $isConverted ? __('ID :id', ['id' => $application->convertedStudent->student_cid]) : __('Not started')],
    ];
    $currentIndex = collect($stages)->search(fn ($stage) => ! $stage['done']);

    // History: newest first.
    $events = collect([['when' => $application->created_at, 'text' => __('Application submitted'), 'tone' => '']]);
    if ($payment?->paid_at) {
        $events->push(['when' => $payment->paid_at, 'text' => __('Form fee received ৳ :amount', ['amount' => number_format($paidAmount ?? 0, 2)]) . ($payment->payment_reference ? ' · ' . $payment->payment_reference : ''), 'tone' => 'success']);
    }
    if ($application->admitCard?->printed_at) {
        $events->push(['when' => $application->admitCard->printed_at, 'text' => __('Admit card printed'), 'tone' => '']);
    }
    foreach ($application->reviews as $review) {
        $events->push(['when' => $review->reviewed_at, 'text' => __('Review: :decision', ['decision' => __(ucfirst($review->decision))]) . ($review->notes ? ' — ' . $review->notes : ''), 'tone' => ['approved' => 'success', 'rejected' => 'danger'][$review->decision] ?? '']);
    }
    $events = $events->filter(fn ($event) => $event['when'])->sortByDesc('when')->values();
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <div class="ds-crumb" style="margin-bottom: 6px;"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / <a href="{{ route('admissions.applications') }}">{{ __('Applications') }}</a> / {{ $application->application_number }}</div>
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div style="display:flex;align-items:center;gap:var(--sp-3)">
            <span class="ds-avatar" style="width:48px;height:56px;flex-basis:48px;font-size:20px;border-radius:8px">@if($imagePath)<img src="{{ $imagePath }}" alt="">@else{{ strtoupper(substr($name, 0, 1)) }}@endif</span>
            <div>
                <h1 class="ds-page-header__title">{{ $name }}</h1>
                <p class="ds-page-header__subtitle" style="margin-top:2px">{{ collect([$application->application_number, $application->schoolClass?->name_en, $application->exam?->name])->filter()->implode(' · ') }}</p>
            </div>
        </div>
        <div class="ds-page-header__actions">
            <a href="{{ route('admissions.applications.download', $application) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('Application PDF') }}</a>
            @if($isPaid)
                <a href="{{ route('admissions.applications.admit-card', $application) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-id-card" aria-hidden="true"></i>{{ __('Admit card') }}</a>
            @else
                <button type="button" class="ds-btn ds-btn--primary ds-btn--sm" data-toggle="modal" data-target="#paymentModal{{ $application->id }}"><i class="fas fa-money-bill-wave" aria-hidden="true"></i>{{ __('Collect fee (৳:fee)', ['fee' => number_format((float) $application->exam?->form_fee, 0)]) }}</button>
            @endif
            @if($isConverted && $canViewStudents)
                <a href="{{ route('students.show', $application->convertedStudent->id) }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-user-graduate" aria-hidden="true"></i>{{ __('Student profile') }}</a>
            @endif
        </div>
    </header>

    <div class="ds-card ds-steps">
        @foreach($stages as $index => $stage)
            @php
                $state = ($stage['blocked'] ?? false) ? 'blocked' : ($stage['done'] ? 'done' : ($index === $currentIndex ? 'current' : 'todo'));
            @endphp
            <div class="ds-step ds-step--{{ $state }}">
                <span class="ds-step__dot" aria-hidden="true">@if($state === 'done')<i class="fas fa-check"></i>@elseif($state === 'blocked')<i class="fas fa-times"></i>@else{{ $index + 1 }}@endif</span>
                <span><span class="ds-step__label">{{ $stage['label'] }}</span><span class="ds-step__value">{{ $stage['value'] }}</span></span>
            </div>
        @endforeach
    </div>

    <div class="ds-split">
        <div class="ds-card ds-split__main">
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Applicant') }}</h2>
                <dl class="ds-dl">
                    <div><dt>{{ __('Name (English)') }}</dt><dd>{{ $name }}</dd></div>
                    <div><dt>{{ __('Name (Bangla)') }}</dt><dd>{{ $field('full_name_bn') }}</dd></div>
                    <div><dt>{{ __('Date of birth') }}</dt><dd>{{ $field('date_of_birth') }}</dd></div>
                    <div><dt>{{ __('Gender') }}</dt><dd>{{ \App\Models\Student::GENDERS[(int) ($data['gender'] ?? $application->gender)] ?? '—' }}</dd></div>
                    <div><dt>{{ __('Religion') }}</dt><dd>{{ \App\Models\Student::RELIGIONS[(int) ($data['religion'] ?? $application->religion)] ?? '—' }}</dd></div>
                    <div><dt>{{ __('Blood group') }}</dt><dd>{{ \App\Models\Student::BLOOD_GROUPS[(int) ($data['blood_group'] ?? $application->blood_group)] ?? '—' }}</dd></div>
                    <div><dt>{{ __('Birth certificate no.') }}</dt><dd>{{ $field('birth_certificate_number') }}</dd></div>
                    <div><dt>{{ __('Previous school') }}</dt><dd>{{ $field('previous_school') }}</dd></div>
                </dl>
            </div>
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Parents & contact') }}</h2>
                <dl class="ds-dl">
                    <div><dt>{{ __('Father') }}</dt><dd>{{ $field('father_name') }}</dd></div>
                    <div><dt>{{ __("Father's mobile") }}</dt><dd>{{ $field('father_phone') }}</dd></div>
                    <div><dt>{{ __("Father's email") }}</dt><dd>{{ $field('father_email') }}</dd></div>
                    <div><dt>{{ __('Mother') }}</dt><dd>{{ $field('mother_name') }}</dd></div>
                    <div><dt>{{ __("Mother's mobile") }}</dt><dd>{{ $field('mother_phone') }}</dd></div>
                    <div><dt>{{ __("Mother's email") }}</dt><dd>{{ $field('mother_email') }}</dd></div>
                    @if(($data['guardian_name'] ?? $application->guardian_name))
                        <div><dt>{{ __('Guardian') }}</dt><dd>{{ $field('guardian_name') }}</dd></div>
                        <div><dt>{{ __("Guardian's mobile") }}</dt><dd>{{ $field('guardian_phone') }}</dd></div>
                    @endif
                </dl>
            </div>
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Address') }}</h2>
                <dl class="ds-dl" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));">
                    <div><dt>{{ __('Present') }}</dt><dd>{{ $field('present_address') }}</dd></div>
                    <div><dt>{{ __('Permanent') }}</dt><dd>{{ $field('permanent_address') }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="ds-split__side">
            @if($application->review_status === 'approved' && ! $isConverted)
                <div class="ds-card" style="border-color: var(--c-primary);">
                    <div class="ds-card__header"><h2 class="ds-card__title">{{ __('Ready to enrol') }}</h2></div>
                    <form method="POST" action="{{ route('admissions.applications.convert', $application) }}" class="ds-section">
                        @csrf
                        <div class="ds-field mb-2">
                            <label class="ds-field__label" for="admissionSection">{{ __('Section') }} <b>*</b></label>
                            <select id="admissionSection" name="section_id" class="ds-input" required>
                                <option value="">{{ __('Select section') }}</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}">{{ $section->name_en }}</option>
                                @endforeach
                            </select>
                            @if($sections->isEmpty())<span class="ds-sub" style="color:var(--c-danger)">{{ __('No section is set up for this class yet.') }}</span>@endif
                        </div>
                        <button class="ds-btn ds-btn--primary" style="width:100%" @disabled($sections->isEmpty())><i class="fas fa-user-plus" aria-hidden="true"></i>{{ __('Enrol as student') }}</button>
                        <span class="ds-sub mt-2">{{ __('Creates the student record, Student ID, roll number and fees.') }}</span>
                    </form>
                </div>
            @endif

            <div class="ds-card">
                <div class="ds-card__header">
                    <h2 class="ds-card__title">{{ __('Review') }}</h2>
                    <span class="ds-tag {{ ['approved' => 'ds-tag--success', 'rejected' => 'ds-tag--danger'][$application->review_status] ?? '' }}" style="margin:0">{{ $application->review_status === 'pending' ? __('Pending') : __(ucfirst($application->review_status)) }}</span>
                </div>
                <form method="POST" action="{{ route('admissions.applications.review', $application) }}" class="ds-section">
                    @csrf
                    <fieldset class="ds-field mb-2">
                        <legend class="ds-field__label" style="font-size:var(--fs-xs)">{{ __('Decision') }}</legend>
                        <div class="ds-seg">
                            <input type="radio" id="decisionApproved" name="decision" value="approved" @checked($selectedDecision === 'approved') @disabled(! $isPaid)>
                            <label for="decisionApproved">{{ __('Approve') }}</label>
                            <input type="radio" id="decisionRejected" name="decision" value="rejected" @checked($selectedDecision === 'rejected')>
                            <label for="decisionRejected">{{ __('Reject') }}</label>
                            <input type="radio" id="decisionPending" name="decision" value="pending" @checked($selectedDecision === 'pending' || ! in_array($selectedDecision, ['approved', 'rejected'], true))>
                            <label for="decisionPending">{{ __('Pending') }}</label>
                        </div>
                        @unless($isPaid)
                            <span class="ds-sub" style="color:var(--c-danger)"><i class="fas fa-lock" aria-hidden="true"></i> {{ __('Collect the form fee before approving.') }}</span>
                        @endunless
                    </fieldset>
                    @if($isPaid && ! $hasPassed)
                        <div class="alert alert-warning small py-2 mb-2">{{ __('This applicant did not pass. Write the reason in the note to approve.') }}</div>
                    @endif
                    <div class="ds-field mb-2">
                        <label class="ds-field__label" for="notes">{{ __('Admin note') }}</label>
                        <textarea id="notes" name="notes" rows="3" class="ds-input @error('notes') is-invalid @enderror" style="width:100%;min-height:72px;padding:var(--sp-2) var(--sp-3)">{{ old('notes', $application->admin_notes) }}</textarea>
                        @error('notes')<span class="ds-sub" style="color:var(--c-danger)">{{ $message }}</span>@enderror
                    </div>
                    <button class="ds-btn ds-btn--primary" style="width:100%"><i class="fas fa-save" aria-hidden="true"></i>{{ __('Save decision') }}</button>
                </form>
            </div>

            <div class="ds-card">
                <div class="ds-card__header"><h2 class="ds-card__title">{{ __('History') }}</h2></div>
                <div class="ds-timeline">
                    @foreach($events as $event)
                        <div class="ds-timeline__item {{ $event['tone'] ? 'ds-timeline__item--' . $event['tone'] : '' }}">
                            <div>{{ $event['text'] }}<span class="ds-sub">{{ $event['when']->format('d M Y, h:i A') }}</span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@unless($isPaid)
    @include('pages.admissions.applications._payment-modal', ['application' => $application])
@endunless
@endsection
