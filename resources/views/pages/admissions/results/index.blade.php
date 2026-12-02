@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php
    $hasFilters = $search !== '' || $classId || $sessionId || $examId || $review !== '';
    $pdfQuery = request()->query();
    $pdfQuery['columns'] = $selectedColumns;
    $trimMark = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    $show = fn ($column) => in_array($column, $selectedColumns, true);
    $tabs = [
        '' => [__('All'), $stats['all']],
        'passed' => [__('Passed'), $stats['passed']],
        'failed' => [__('Failed'), $stats['failed']],
    ];
    $reviewTags = ['approved' => 'ds-tag--success', 'rejected' => 'ds-tag--danger', 'pending' => ''];
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / {{ __('Merit & results') }}</div>
            <h1 class="ds-page-header__title">{{ __('Merit & results') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Passed') }} <strong>{{ number_format($stats['passed']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Failed') }} <strong>{{ number_format($stats['failed']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Not reviewed') }} <strong>{{ number_format($stats['not_reviewed']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Average') }} <strong>{{ $stats['average'] !== null ? number_format($stats['average'], 1) : '—' }}</strong></span>
            <div class="dropdown">
                <button class="ds-btn ds-btn--secondary ds-btn--sm" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-columns" aria-hidden="true"></i>{{ __('Columns') }}
                </button>
                <div class="dropdown-menu dropdown-menu-right p-3" style="min-width: 190px;">
                    <div class="ds-field__label mb-2">{{ __('Show columns') }}</div>
                    @foreach($resultColumnOptions as $columnKey => $columnLabel)
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input result-column-toggle" id="result-column-{{ $columnKey }}" data-column="{{ $columnKey }}" @checked($show($columnKey))>
                            <label class="custom-control-label" for="result-column-{{ $columnKey }}">{{ __($columnLabel) }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('admissions.results.pdf', $pdfQuery) }}" class="ds-btn ds-btn--secondary ds-btn--sm" data-results-pdf><i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('Export PDF') }}</a>
            <a href="{{ $examId ? route('admissions.marks', $examId) : route('admissions.exams') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Enter marks') }}</a>
        </div>
    </header>

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Result') }}">
            @foreach($tabs as $key => [$label, $count])
                <a href="{{ request()->fullUrlWithQuery(['result_status' => $key ?: null]) }}"
                    class="ds-tab {{ $resultStatus === $key ? 'is-active' : '' }}" @if($resultStatus === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($count) }}</span>
                </a>
            @endforeach
        </nav>

        <form id="resultsFilterForm" method="GET" action="{{ route('admissions.results') }}" class="ds-toolbar" role="search">
            @if($resultStatus !== '')<input type="hidden" name="result_status" value="{{ $resultStatus }}">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow"
                aria-label="{{ __('Search results') }}" placeholder="{{ __('Name or application no.') }}">
            <select name="exam_id" class="ds-input" aria-label="{{ __('Exam') }}">
                <option value="">{{ __('All exams') }}</option>
                @foreach($exams as $exam)
                    <option value="{{ $exam->id }}" @selected($examId == $exam->id)>{{ $exam->name }}</option>
                @endforeach
            </select>
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <select name="academic_session_id" class="ds-input" aria-label="{{ __('Academic session') }}">
                <option value="">{{ __('All sessions') }}</option>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected($sessionId == $session->id)>{{ $session->name_en }}</option>
                @endforeach
            </select>
            <select name="review" class="ds-input" aria-label="{{ __('Review') }}">
                <option value="">{{ __('Any review') }}</option>
                <option value="pending" @selected($review === 'pending')>{{ __('Not reviewed') }}</option>
                <option value="approved" @selected($review === 'approved')>{{ __('Approved') }}</option>
                <option value="rejected" @selected($review === 'rejected')>{{ __('Rejected') }}</option>
            </select>
            <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-search" aria-hidden="true"></i>{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('admissions.results', $resultStatus !== '' ? ['result_status' => $resultStatus] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
            @unless($classId)
                <span class="ds-toolbar__note">{{ __('Pick a class to rank applicants within one class') }}</span>
            @endunless
        </form>

        {{-- Row checkboxes point at this form with form="bulkReviewForm". --}}
        <form id="bulkReviewForm" method="POST" action="{{ route('admissions.applications.bulk-review') }}" class="ds-selection" data-bulk-review>
            @csrf
            <input type="hidden" name="school_class_id" value="{{ $classId }}">
            <input type="hidden" name="academic_session_id" value="{{ $sessionId }}">
            <input type="hidden" name="exam_id" value="{{ $examId }}">
            <input type="hidden" name="search" value="{{ $search }}">
            <input type="hidden" name="review" value="{{ $review }}">
            <input type="hidden" name="result_status" value="{{ $resultStatus }}">
            <input type="hidden" name="decision" id="bulkReviewDecision">
            <span data-bulk-count>{{ __('Select applicants to review several at once') }}</span>
            <label for="bulkReviewNotes" class="sr-only">{{ __('Admin note') }}</label>
            <input type="text" id="bulkReviewNotes" name="notes" value="{{ old('notes') }}" maxlength="1000"
                class="ds-input @error('notes') is-invalid @enderror" style="flex: 1 1 260px; min-height: 32px; font-size: var(--fs-sm);"
                placeholder="{{ __('Admin note (required to approve applicants who did not pass)') }}">
            <button type="button" class="ds-btn ds-btn--primary ds-btn--sm bulk-review-action" data-decision="approved" disabled><i class="fas fa-check" aria-hidden="true"></i>{{ __('Approve') }}</button>
            <button type="button" class="ds-btn ds-btn--danger ds-btn--sm bulk-review-action" data-decision="rejected" disabled><i class="fas fa-times" aria-hidden="true"></i>{{ __('Reject') }}</button>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm bulk-review-action" data-decision="pending" disabled>{{ __('Mark pending') }}</button>
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact" data-results-table>
                <thead>
                    <tr>
                        <th class="ds-check"><input type="checkbox" id="selectAllResults" aria-label="{{ __('Select all results') }}" @disabled($applications->isEmpty())></th>
                        <th>{{ __('Rank') }}</th>
                        <th data-result-column="applicant" @unless($show('applicant')) style="display:none" @endunless>{{ __('Applicant') }}</th>
                        <th data-result-column="class" @unless($show('class')) style="display:none" @endunless>{{ __('Class') }}</th>
                        <th data-result-column="session" @unless($show('session')) style="display:none" @endunless>{{ __('Session') }}</th>
                        <th data-result-column="total_mark" @unless($show('total_mark')) style="display:none" @endunless>{{ __('Marks') }}</th>
                        <th data-result-column="pass_mark" @unless($show('pass_mark')) style="display:none" @endunless>{{ __('Pass mark') }}</th>
                        <th data-result-column="status" @unless($show('status')) style="display:none" @endunless>{{ __('Result') }}</th>
                        <th>{{ __('Review') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $application)
                        @php
                            $name = $application->applicant_data['full_name_en'] ?? $application->full_name_en ?? '-';
                            $isAbsent = $application->admitCard?->attendance_status === 'absent';
                            $passed = $application->result_status === 'passed';
                            $fullMark = (float) ($application->full_mark ?: 100);
                            $markPct = $application->total_marks !== null ? max(0, min(100, (float) $application->total_marks / $fullMark * 100)) : 0;
                            $passPct = $application->pass_mark_snapshot !== null ? max(0, min(100, (float) $application->pass_mark_snapshot / $fullMark * 100)) : null;
                        @endphp
                        <tr>
                            <td class="ds-check"><input type="checkbox" name="application_ids[]" value="{{ $application->id }}" form="bulkReviewForm" class="result-row-select" aria-label="{{ __('Select :name', ['name' => $name]) }}"></td>
                            <td><span class="ds-rank {{ $application->merit_rank <= 3 && ! $isAbsent ? 'ds-rank--top' : '' }}">{{ $application->merit_rank }}</span></td>
                            <td data-result-column="applicant" @unless($show('applicant')) style="display:none" @endunless>
                                <a href="{{ route('admissions.applications.show', $application) }}" class="ds-person__name">{{ $name }}</a>
                                <span class="ds-sub">{{ $application->application_number }}</span>
                            </td>
                            <td data-result-column="class" @unless($show('class')) style="display:none" @endunless>{{ $application->schoolClass?->name_en ?? __('Unassigned') }}</td>
                            <td data-result-column="session" @unless($show('session')) style="display:none" @endunless>{{ $application->academicSession?->name_en ?? '—' }}</td>
                            <td data-result-column="total_mark" class="ds-nowrap" @unless($show('total_mark')) style="display:none" @endunless>
                                @if($isAbsent)
                                    <span class="ds-muted">{{ __('Absent') }}</span>
                                @else
                                    <span class="ds-meter" aria-hidden="true"><span class="ds-meter__fill {{ $passed ? '' : 'ds-meter__fill--low' }}" style="width: {{ $markPct }}%"></span>@if($passPct !== null)<span class="ds-meter__mark" style="left: {{ $passPct }}%"></span>@endif</span>
                                    <strong>{{ $trimMark($application->total_marks) }}</strong><span class="ds-muted">/{{ $trimMark($fullMark) }}</span>
                                @endif
                            </td>
                            <td data-result-column="pass_mark" class="ds-muted" @unless($show('pass_mark')) style="display:none" @endunless>{{ $application->pass_mark_snapshot !== null ? $trimMark($application->pass_mark_snapshot) : '—' }}</td>
                            <td data-result-column="status" @unless($show('status')) style="display:none" @endunless>
                                <span class="ds-tag {{ $passed ? 'ds-tag--success' : 'ds-tag--danger' }}">{{ $isAbsent ? __('Absent') : ($passed ? __('Passed') : __('Failed')) }}</span>
                            </td>
                            <td><span class="ds-tag {{ $reviewTags[$application->review_status] ?? '' }}">{{ $application->review_status === 'pending' ? __('Not reviewed') : __(ucfirst($application->review_status)) }}</span></td>
                            <td class="ds-actions">
                                <a href="{{ route('admissions.applications.show', $application) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Review') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="ds-table__empty">{{ $hasFilters || $resultStatus !== '' ? __('No results match these filters.') : __('No results yet. Enter marks for an exam to build the merit list.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($applications->isNotEmpty())
            <div class="ds-pager-row">
                <span>{{ trans_choice(':count ranked result|:count ranked results', $applications->count(), ['count' => number_format($applications->count())]) }}</span>
                <span>{{ __('Highest marks first. The line on each bar is the pass mark.') }}</span>
            </div>
        @endif
    </div>
</div>

<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
(function () {
    // Column picker: remembered per browser, and passed on to filters and the PDF export.
    var storageKey = 'admission-results-columns';
    var table = document.querySelector('[data-results-table]');
    var toggles = Array.prototype.slice.call(document.querySelectorAll('.result-column-toggle'));
    var pdfLink = document.querySelector('[data-results-pdf]');
    var filterForm = document.getElementById('resultsFilterForm');
    var selectedColumns = function () { return toggles.filter(function (t) { return t.checked; }).map(function (t) { return t.dataset.column; }); };
    var applyColumns = function () {
        var columns = selectedColumns();
        if (!columns.length && toggles.length) { toggles[0].checked = true; columns = selectedColumns(); }
        if (table) {
            table.querySelectorAll('[data-result-column]').forEach(function (cell) {
                cell.style.display = columns.indexOf(cell.dataset.resultColumn) !== -1 ? '' : 'none';
            });
        }
        try { localStorage.setItem(storageKey, JSON.stringify(columns)); } catch (e) {}
        if (pdfLink) {
            var url = new URL(pdfLink.href, window.location.origin);
            Array.from(url.searchParams.keys()).filter(function (key) { return key.indexOf('columns[') === 0; })
                .forEach(function (key) { url.searchParams.delete(key); });
            columns.forEach(function (column) { url.searchParams.append('columns[]', column); });
            pdfLink.href = url.toString();
        }
    };
    var saved = null;
    try { saved = JSON.parse(localStorage.getItem(storageKey) || 'null'); } catch (e) {}
    if (Array.isArray(saved) && !new URLSearchParams(window.location.search).has('columns[]')) {
        toggles.forEach(function (t) { t.checked = saved.indexOf(t.dataset.column) !== -1; });
    }
    toggles.forEach(function (t) { t.addEventListener('change', applyColumns); });
    if (filterForm) {
        filterForm.addEventListener('submit', function () {
            filterForm.querySelectorAll('input[name="columns[]"]').forEach(function (input) { input.remove(); });
            selectedColumns().forEach(function (column) {
                var input = document.createElement('input');
                input.type = 'hidden'; input.name = 'columns[]'; input.value = column;
                filterForm.appendChild(input);
            });
        });
    }
    applyColumns();

    // Bulk review.
    var bulkForm = document.getElementById('bulkReviewForm');
    var selectAll = document.getElementById('selectAllResults');
    var rows = Array.prototype.slice.call(document.querySelectorAll('.result-row-select'));
    var buttons = Array.prototype.slice.call(document.querySelectorAll('.bulk-review-action'));
    var countLabel = bulkForm.querySelector('[data-bulk-count]');
    var idle = countLabel.textContent;
    var selectedCount = function () { return rows.filter(function (row) { return row.checked; }).length; };
    var sync = function () {
        var count = selectedCount();
        countLabel.textContent = count ? @json(__(':count selected')).replace(':count', count) : idle;
        buttons.forEach(function (button) { button.disabled = count === 0; });
        bulkForm.classList.toggle('is-active', count > 0);
        if (selectAll) {
            selectAll.checked = rows.length > 0 && count === rows.length;
            selectAll.indeterminate = count > 0 && count < rows.length;
        }
    };
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rows.forEach(function (row) { row.checked = selectAll.checked; });
            sync();
        });
    }
    rows.forEach(function (row) { row.addEventListener('change', sync); });
    var labels = { approved: @json(__('approved')), rejected: @json(__('rejected')), pending: @json(__('pending')) };
    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            var decision = button.dataset.decision;
            var count = selectedCount();
            if (!count) { return; }
            Swal.fire({
                title: @json(__('Confirm bulk review')),
                text: @json(__('Mark :count selected applications as :decision?')).replace(':count', count).replace(':decision', labels[decision]),
                icon: decision === 'approved' ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonText: @json(__('Yes, continue')),
                cancelButtonText: @json(__('Cancel')),
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {
                if (!result.isConfirmed) { return; }
                document.getElementById('bulkReviewDecision').value = decision;
                bulkForm.submit();
            });
        });
    });
    sync();
})();
</script>
@endsection
