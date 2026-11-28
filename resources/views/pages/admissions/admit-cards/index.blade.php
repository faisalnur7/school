@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php
    $hasFilters = $search !== '' || $classId || $sessionId || $examId;
    $tabs = [
        null => [__('All'), $stats['paid']],
        'not_printed' => [__('Not printed'), $stats['not_printed']],
        'printed' => [__('Printed'), $stats['printed']],
    ];
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / {{ __('Admit cards') }}</div>
            <h1 class="ds-page-header__title">{{ __('Admit cards') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Fee paid') }} <strong>{{ number_format($stats['paid']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Printed') }} <strong>{{ number_format($stats['printed']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Not printed') }} <strong>{{ number_format($stats['not_printed']) }}</strong></span>
        </div>
    </header>

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Admit card status') }}">
            @foreach($tabs as $key => [$label, $count])
                @php $key = $key === '' ? null : $key; @endphp
                <a href="{{ request()->fullUrlWithQuery(['card' => $key, 'page' => null]) }}"
                    class="ds-tab {{ $card === $key ? 'is-active' : '' }}" @if($card === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($count) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admissions.admit-cards') }}" class="ds-toolbar" role="search">
            @if($card)<input type="hidden" name="card" value="{{ $card }}">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow"
                aria-label="{{ __('Search applicants') }}"
                placeholder="{{ __('Name, application no., or parent mobile') }}">
            <select name="exam_id" class="ds-input" aria-label="{{ __('Exam') }}">
                <option value="">{{ __('All exams') }}</option>
                @foreach($exams as $exam)
                    <option value="{{ $exam->id }}" @selected($examId == $exam->id)>{{ $exam->name }}</option>
                @endforeach
            </select>
            <select name="academic_session_id" class="ds-input" aria-label="{{ __('Academic session') }}">
                <option value="">{{ __('All sessions') }}</option>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected($sessionId == $session->id)>{{ $session->name_en }}</option>
                @endforeach
            </select>
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-search" aria-hidden="true"></i>{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('admissions.admit-cards', $card ? ['card' => $card] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        {{-- Row checkboxes point at this form with form="admitBulkPrint". --}}
        <form id="admitBulkPrint" method="GET" action="{{ route('admissions.admit-cards.pdf') }}" class="ds-selection" data-bulk-print>
            <span data-bulk-count>{{ __('Select applicants to print several cards at once') }}</span>
            <button type="submit" class="ds-btn ds-btn--primary ds-btn--sm" data-bulk-submit disabled>
                <i class="fas fa-print" aria-hidden="true"></i>{{ __('Print selected') }}
            </button>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-bulk-clear hidden>{{ __('Clear') }}</button>
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th class="ds-check"><input type="checkbox" data-bulk-all aria-label="{{ __('Select all on this page') }}" @disabled($applications->isEmpty())></th>
                        <th>{{ __('Applicant') }}</th>
                        <th>{{ __('Roll') }}</th>
                        <th>{{ __('Class') }}</th>
                        <th>{{ __('Exam') }}</th>
                        <th>{{ __('Card') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $application)
                        @php
                            $name = $application->applicant_data['full_name_en'] ?? $application->full_name_en ?? '-';
                            $image = $application->image ?? ($application->applicant_data['image'] ?? null);
                            $admitCard = $application->admitCard;
                            $printedAt = $admitCard?->printed_at;
                            $exam = $application->exam;
                        @endphp
                        <tr>
                            <td class="ds-check"><input type="checkbox" name="ids[]" value="{{ $application->id }}" form="admitBulkPrint" data-bulk-item aria-label="{{ __('Select :name', ['name' => $name]) }}"></td>
                            <td>
                                <div class="ds-person">
                                    <span class="ds-avatar">@if($image)<img src="{{ asset($image) }}" alt="">@else{{ strtoupper(substr($name, 0, 1)) }}@endif</span>
                                    <span>
                                        <a href="{{ route('admissions.applications.show', $application) }}" class="ds-person__name">{{ $name }}</a>
                                        <span class="ds-sub">{{ $application->application_number }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>@if($admitCard?->roll_number)<span class="ds-code">{{ $admitCard->roll_number }}</span>@else<span class="ds-muted" title="{{ __('Given on first print') }}">—</span>@endif</td>
                            <td>{{ $application->schoolClass?->name_en ?? __('Unassigned') }}</td>
                            <td>
                                {{ $exam?->exam_date?->format('d M Y') ?? '—' }}
                                <span class="ds-sub">{{ collect([$exam?->name, $exam?->venue])->filter()->implode(' · ') }}</span>
                            </td>
                            <td class="ds-nowrap">
                                @if($printedAt)
                                    <span class="ds-tag ds-tag--success">{{ __('Printed') }}</span>
                                    <span class="ds-sub">{{ $printedAt->format('d M Y') }}</span>
                                @else
                                    <span class="ds-tag ds-tag--warning">{{ __('Not printed') }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('admissions.applications.admit-card', $application) }}"
                                    class="ds-btn {{ $printedAt ? 'ds-btn--secondary' : 'ds-btn--primary' }} ds-btn--sm">
                                    <i class="fas fa-print" aria-hidden="true"></i>{{ $printedAt ? __('Reprint') : __('Print') }}
                                </a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $name])">
                                    <x-row-actions.item :href="route('admissions.applications.show', $application)" icon="fa-external-link-alt">{{ __('Open application') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('admissions.applications.download', $application)" icon="fa-file-pdf">{{ __('Application PDF') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                {{ $hasFilters || $card ? __('No applicants match these filters.') : __('No paid applicants yet. Applicants appear here once their form fee is verified.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="ds-pager-row">{{ $applications->links() }}</div>
        @endif
    </div>
</div>

<script>
(function () {
    var form = document.querySelector('[data-bulk-print]');
    if (!form) { return; }
    var all = document.querySelector('[data-bulk-all]');
    var items = Array.prototype.slice.call(document.querySelectorAll('[data-bulk-item]'));
    var count = form.querySelector('[data-bulk-count]');
    var submit = form.querySelector('[data-bulk-submit]');
    var clear = form.querySelector('[data-bulk-clear]');
    var idle = count.textContent;

    function refresh() {
        var selected = items.filter(function (item) { return item.checked; }).length;
        count.textContent = selected ? @json(__(':count selected')).replace(':count', selected) : idle;
        submit.disabled = selected === 0;
        clear.hidden = selected === 0;
        form.classList.toggle('is-active', selected > 0);
        if (all) {
            all.checked = selected > 0 && selected === items.length;
            all.indeterminate = selected > 0 && selected < items.length;
        }
    }

    items.forEach(function (item) { item.addEventListener('change', refresh); });
    if (all) {
        all.addEventListener('change', function () {
            items.forEach(function (item) { item.checked = all.checked; });
            refresh();
        });
    }
    clear.addEventListener('click', function () {
        items.forEach(function (item) { item.checked = false; });
        refresh();
    });
    refresh();
})();
</script>
@endsection
