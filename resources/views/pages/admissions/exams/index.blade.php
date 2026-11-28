@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php
    $user = auth()->user();
    $canCreate = $user?->hasPermission('create_admission_exams');
    $canEdit = $user?->hasPermission('edit_admission_exams');
    $canDelete = $user?->hasPermission('delete_admission_exams');
    $canMarks = $user?->hasPermission('enter_admission_marks');
    $activeExams = $exams->where('status', true)->count();
    $formLink = route('public.admission.form');
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / {{ __('Exams') }}</div>
            <h1 class="ds-page-header__title">{{ __('Admission exams') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Exams') }} <strong>{{ number_format($exams->count()) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ $activeExams }}</strong></span>
            <span class="ds-stat-chip">{{ __('Applications') }} <strong>{{ number_format($exams->sum('applications_count')) }}</strong></span>
            <a href="{{ $formLink }}" target="_blank" rel="noopener" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-external-link-alt" aria-hidden="true"></i>{{ __('Admission form') }}</a>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm js-copy-admission-link" data-admission-link="{{ $formLink }}"><i class="fas fa-copy" aria-hidden="true"></i><span>{{ __('Copy link') }}</span></button>
            @if($canCreate)
                <a href="{{ route('admissions.exams.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Create exam') }}</a>
            @endif
        </div>
    </header>

    <div class="ds-card">
        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Exam') }}</th>
                        <th>{{ __('Exam date') }}</th>
                        <th>{{ __('Classes') }}</th>
                        <th class="ds-num">{{ __('Form fee') }}</th>
                        <th class="ds-num">{{ __('Applications') }}</th>
                        <th>{{ __('Fee paid') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($exams as $exam)
                        @php
                            $paidPct = $exam->applications_count ? round($exam->paid_count / $exam->applications_count * 100) : 0;
                            $classNames = $exam->classSettings->map(fn ($setting) => $setting->schoolClass?->name_en)->filter()->sort(SORT_NATURAL)->values();
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admissions.exams.details', $exam) }}" class="ds-person__name">{{ $exam->name }}</a>
                                <span class="ds-sub">{{ __('Session :name', ['name' => $exam->academicSession?->name_en ?? '—']) }}</span>
                            </td>
                            <td class="ds-nowrap">
                                {{ $exam->exam_date?->format('d M Y') ?? '—' }}
                                <span class="ds-sub">{{ collect([$exam->reporting_time, $exam->venue])->filter()->implode(' · ') }}</span>
                            </td>
                            <td>{{ $classNames->isNotEmpty() ? $classNames->implode(', ') : '—' }}</td>
                            <td class="ds-num">৳ {{ number_format((float) $exam->form_fee, 2) }}</td>
                            <td class="ds-num"><strong>{{ number_format($exam->applications_count) }}</strong></td>
                            <td class="ds-nowrap">
                                <span class="ds-meter" aria-hidden="true"><span class="ds-meter__fill" style="width: {{ $paidPct }}%"></span></span>
                                <span class="ds-muted">{{ $paidPct }}% · {{ number_format($exam->paid_count) }}</span>
                            </td>
                            <td><span class="ds-tag {{ $exam->status ? 'ds-tag--success' : '' }}">{{ $exam->status ? __('Active') : __('Inactive') }}</span></td>
                            <td class="ds-actions">
                                <a href="{{ route('admissions.exams.details', $exam) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Details') }}</a>
                                @if($canMarks)
                                    <a href="{{ route('admissions.marks', $exam) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Marks') }}</a>
                                @endif
                                <x-row-actions :label="__('More actions for :name', ['name' => $exam->name])">
                                    @if($canEdit)
                                        <x-row-actions.item :href="route('admissions.exams.edit', $exam)" icon="fa-pen">{{ __('Edit exam') }}</x-row-actions.item>
                                        <x-row-actions.item :action="route('admissions.exams.toggle', $exam)" method="POST" icon="fa-power-off"
                                            :confirm="$exam->status ? __('Deactivate this exam? The public form will stop taking applications for it.') : __('Make this the active exam? Any other active exam is deactivated.')"
                                            confirm-tone="primary">{{ $exam->status ? __('Deactivate') : __('Make active') }}</x-row-actions.item>
                                    @endif
                                    <x-row-actions.item :href="asset('assets/img/admission-form-qr.png')" download="admission-exam-{{ $exam->id }}-qr.png" icon="fa-qrcode">{{ __('Download QR') }}</x-row-actions.item>
                                    @if($canDelete && $exam->applications_count === 0)
                                        <x-row-actions.item :action="route('admissions.exams.delete', $exam)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete :name? This cannot be undone.', ['name' => $exam->name])">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="ds-table__empty">
                                {{ __('No admission exams yet. Create the first one to start taking applications.') }}
                                @if($canCreate)
                                    <div class="mt-2"><a href="{{ route('admissions.exams.create') }}" class="ds-btn ds-btn--primary ds-btn--sm">{{ __('Create exam') }}</a></div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($exams->isNotEmpty())
            <div class="ds-pager-row"><span>{{ __('Only one exam can be active. The public admission form takes applications for the active exam.') }}</span></div>
        @endif
    </div>
</div>

<script>
document.querySelectorAll('.js-copy-admission-link').forEach(function (button) {
    button.addEventListener('click', function () {
        var link = button.dataset.admissionLink;
        var label = button.querySelector('span');
        var done = function () {
            var original = label.textContent;
            label.textContent = @json(__('Copied'));
            setTimeout(function () { label.textContent = original; }, 1800);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(link).then(done).catch(function () {});
            return;
        }
        var input = document.createElement('textarea');
        input.value = link;
        input.setAttribute('readonly', '');
        input.style.position = 'fixed';
        input.style.opacity = '0';
        document.body.appendChild(input);
        input.select();
        try { if (document.execCommand('copy')) { done(); } } catch (e) {}
        input.remove();
    });
});
</script>
@endsection
