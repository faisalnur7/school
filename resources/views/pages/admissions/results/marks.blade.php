@extends('layouts.master')

@section('contents')
{{-- Compact list page with class tabs: see docs/design/compact-admin-ui.md --}}
@php
    $totalMark = (int) ($selectedSetting?->total_mark ?? 100);
    $passMark = (int) ($selectedSetting?->pass_mark ?? 0);
    $doneCount = $applications->filter(fn ($application) => $application->total_marks !== null || $application->admitCard?->attendance_status === 'absent')->count();
    $emptyCount = $applications->count() - $doneCount;
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / <a href="{{ route('admissions.exams') }}">{{ __('Exams') }}</a> / <a href="{{ route('admissions.exams.details', $exam) }}">{{ $exam->name }}</a> / {{ __('Marks') }}</div>
            <h1 class="ds-page-header__title">{{ __('Enter marks') }}</h1>
        </div>
        <div class="ds-page-header__actions">
            <a href="{{ route('admissions.results', ['exam_id' => $exam->id, 'school_class_id' => $selectedClassId]) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('View merit list') }}</a>
        </div>
    </header>

    @if($classSettings->isEmpty())
        <div class="ds-card"><div class="ds-table__empty">{{ __('No classes are set up for this exam. Edit the exam to add classwise marks.') }}</div></div>
    @else
        <div class="ds-card">
            <nav class="ds-tabs" aria-label="{{ __('Class') }}">
                @foreach($classSettings as $setting)
                    @php
                        $stats = $classStats->get($setting->school_class_id);
                        $applicants = (int) ($stats?->applicants_count ?? 0);
                        $marked = (int) ($stats?->marked_count ?? 0);
                        $isSelected = (int) $selectedClassId === (int) $setting->school_class_id;
                    @endphp
                    <a href="{{ route('admissions.marks', ['exam' => $exam, 'school_class_id' => $setting->school_class_id]) }}"
                        class="ds-tab {{ $isSelected ? 'is-active' : '' }} {{ $applicants === 0 ? 'ds-tab--empty' : '' }}" @if($isSelected) aria-current="page" @endif>
                        {{ $setting->schoolClass?->name_en ?? __('Unnamed class') }}
                        <span class="ds-tab__count {{ $applicants > 0 && $marked >= $applicants && ! $isSelected ? 'ds-tab__count--done' : '' }}" title="{{ __(':marked of :total entered', ['marked' => $marked, 'total' => $applicants]) }}">{{ $marked }}/{{ $applicants }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="ds-toolbar">
                <span class="ds-muted">{{ __('Total marks') }} <strong style="color:var(--c-text)">{{ $totalMark }}</strong></span>
                <span class="ds-muted">{{ __('Pass mark') }} <strong style="color:var(--c-text)">{{ $passMark }}</strong></span>
                <span class="ds-muted">{{ __('Entered') }} <strong style="color:var(--c-text)" data-done-count>{{ $doneCount }}</strong> {{ __('of :total', ['total' => $applications->count()]) }}</span>
                <span class="ds-toolbar__note">{{ __('Tab moves to the next row. Results update as you type.') }}</span>
            </div>

            <form id="batchMarksForm" method="POST" action="{{ route('admissions.marks.batch', $exam) }}" data-pass-mark="{{ $passMark }}">
                @csrf
                <input type="hidden" name="school_class_id" value="{{ $selectedClassId }}">
                <div class="ds-table-wrap">
                    <table class="ds-table ds-table--compact">
                        <thead>
                            <tr>
                                <th>{{ __('Roll') }}</th>
                                <th>{{ __('Applicant') }}</th>
                                <th>{{ __('Marks') }}</th>
                                <th class="text-center">{{ __('Absent') }}</th>
                                <th>{{ __('Result') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($applications as $application)
                                @php
                                    $isAbsent = $application->admitCard?->attendance_status === 'absent';
                                    $name = $application->applicant_data['full_name_en'] ?? $application->full_name_en ?? '-';
                                @endphp
                                <tr>
                                    <td>@if($application->admitCard?->roll_number)<span class="ds-code">{{ $application->admitCard->roll_number }}</span>@else<span class="ds-muted">—</span>@endif</td>
                                    <td><strong>{{ $name }}</strong> <span class="ds-muted">{{ $application->application_number }}</span></td>
                                    <td>
                                        <input type="number" min="0" max="{{ $totalMark }}" step="1" name="marks[{{ $application->id }}]"
                                            value="{{ $application->total_marks !== null ? (int) $application->total_marks : '' }}"
                                            class="ds-input marks-input" style="width:90px;text-align:right;min-height:32px"
                                            aria-label="{{ __('Marks for :name', ['name' => $name]) }}" @disabled($isAbsent)>
                                    </td>
                                    <td class="text-center ds-check" style="width:auto">
                                        <input type="checkbox" name="absent[]" value="{{ $application->id }}" @checked($isAbsent) class="absent-toggle" aria-label="{{ __(':name was absent', ['name' => $name]) }}">
                                    </td>
                                    <td data-result>
                                        @if($isAbsent) <span class="ds-tag ds-tag--danger">{{ __('Absent') }}</span>
                                        @elseif($application->result_status === 'passed') <span class="ds-tag ds-tag--success">{{ __('Passed') }}</span>
                                        @elseif($application->result_status === 'failed') <span class="ds-tag ds-tag--danger">{{ __('Failed') }}</span>
                                        @else <span class="ds-tag">{{ __('Not entered') }}</span> @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="ds-table__empty">{{ __('No paid applicants in this class yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="ds-pager-row">
                    <span data-empty-note>@if($applications->isNotEmpty()){{ $emptyCount > 0 ? trans_choice(':count row is still empty|:count rows are still empty', $emptyCount, ['count' => $emptyCount]) : __('Every row has marks or is marked absent.') }}@endif</span>
                    <button type="submit" class="ds-btn ds-btn--primary" @disabled($applications->isEmpty())>
                        <i class="fas fa-save" aria-hidden="true"></i>{{ __('Save :class marks', ['class' => $selectedClass?->name_en]) }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>

<script>
(function () {
    var form = document.getElementById('batchMarksForm');
    if (!form) { return; }
    var passMark = parseInt(form.dataset.passMark, 10) || 0;
    var labels = {
        absent: @json(__('Absent')), passed: @json(__('Passed')), failed: @json(__('Failed')), empty: @json(__('Not entered')),
        oneEmpty: @json(__(':count row is still empty')), manyEmpty: @json(__(':count rows are still empty')), allDone: @json(__('Every row has marks or is marked absent.'))
    };
    var rows = Array.prototype.slice.call(form.querySelectorAll('tbody tr')).filter(function (row) { return row.querySelector('.marks-input'); });

    function tag(text, tone) { return '<span class="ds-tag ' + (tone ? 'ds-tag--' + tone : '') + '">' + text + '</span>'; }

    // Show the result each row will get, and keep the "entered" counts in step with what is typed.
    function refresh() {
        var done = 0;
        rows.forEach(function (row) {
            var input = row.querySelector('.marks-input');
            var absent = row.querySelector('.absent-toggle').checked;
            var cell = row.querySelector('[data-result]');
            if (absent) { cell.innerHTML = tag(labels.absent, 'danger'); done++; return; }
            if (input.value === '') { cell.innerHTML = tag(labels.empty, ''); return; }
            done++;
            cell.innerHTML = parseInt(input.value, 10) >= passMark ? tag(labels.passed, 'success') : tag(labels.failed, 'danger');
        });
        var empty = rows.length - done;
        var countEl = document.querySelector('[data-done-count]');
        if (countEl) { countEl.textContent = done; }
        var note = form.querySelector('[data-empty-note]');
        if (note && rows.length) { note.textContent = empty === 0 ? labels.allDone : (empty === 1 ? labels.oneEmpty : labels.manyEmpty).replace(':count', empty); }
    }

    rows.forEach(function (row) {
        var input = row.querySelector('.marks-input');
        var toggle = row.querySelector('.absent-toggle');
        input.addEventListener('input', refresh);
        // An absent applicant has no marks: clear and lock the row's marks input while Absent is ticked.
        toggle.addEventListener('change', function () {
            if (toggle.checked) { input.value = ''; }
            input.disabled = toggle.checked;
            refresh();
        });
    });
})();
</script>
@endsection
