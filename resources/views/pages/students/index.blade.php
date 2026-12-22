@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    @php
        $statusTab = request('status') === '0' ? 'inactive' : 'active';
        $filterKeys = ['search', 'school_class_id', 'section_id', 'group_id', 'phone', 'gender', 'religion', 'shift_id', 'version_id', 'is_ethnic_minority', 'disable', 'is_repeater', 'present_division_id', 'present_district_id', 'present_police_station_id', 'present_post_office_id'];
        $hasFilters = collect(request()->only($filterKeys))->contains(fn ($value) => $value !== null && $value !== '');
    @endphp
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Student list') }}</div>
            <h1 class="ds-page-header__title">{{ __('Student Directory') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($statusCounts['active']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Inactive') }} <strong>{{ number_format($statusCounts['inactive']) }}</strong></span>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--icon students-pdf-action" data-toggle="modal" data-target="#studentsPdfModal"
                title="{{ __('Download PDF list') }}" aria-label="{{ __('Download PDF list') }}">
                <i class="fas fa-file-pdf" aria-hidden="true"></i>
            </button>
            <a href="{{ route('students.admission') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add Student') }}</a>
        </div>
    </header>

    @if(session('error'))
        <div class="ds-alert-inline" role="alert" style="margin-bottom: var(--sp-3);">{{ session('error') }}</div>
    @elseif(session('success'))
        <div class="ds-alert-inline" role="status" style="margin-bottom: var(--sp-3); background: var(--c-success-soft); color: var(--c-success);">{{ session('success') }}</div>
    @endif

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Status') }}">
            <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="ds-tab {{ $statusTab === 'active' ? 'is-active' : '' }}" @if($statusTab === 'active') aria-current="page" @endif>
                {{ __('Active') }} <span class="ds-tab__count">{{ number_format($statusCounts['active']) }}</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['status' => 0, 'page' => null]) }}" class="ds-tab {{ $statusTab === 'inactive' ? 'is-active' : '' }}" @if($statusTab === 'inactive') aria-current="page" @endif>
                {{ __('Inactive') }} <span class="ds-tab__count">{{ number_format($statusCounts['inactive']) }}</span>
            </a>
        </nav>

        @include('pages.students.filter')
        @include('pages.students.table')
    </div>
</div>

@include('pages.students._pdf-modal')
@endsection

@section('scripts')
    @include('scripts.student.filter_scripts')
    @include('scripts.common.load_academic_information')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // PDF column picker (modal). The selection is remembered per browser.
            const storageKey = 'students-pdf-columns';
            const toggleAll = document.getElementById('pdf-columns-toggle-all');
            const checkboxes = Array.from(document.querySelectorAll('.pdf-column-checkbox'));

            if (!toggleAll || !checkboxes.length) {
                return;
            }

            try {
                const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
                if (Array.isArray(saved) && saved.length) {
                    checkboxes.forEach((checkbox) => { checkbox.checked = saved.includes(checkbox.value); });
                }
            } catch (error) { /* storage unavailable: keep defaults */ }

            const persist = () => {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(checkboxes.filter((c) => c.checked).map((c) => c.value)));
                } catch (error) { /* ignore */ }
            };

            const syncToggleState = () => {
                toggleAll.checked = checkboxes.every((checkbox) => checkbox.checked);
            };

            toggleAll.addEventListener('change', function () {
                checkboxes.forEach((checkbox) => {
                    checkbox.checked = toggleAll.checked;
                });
                persist();
            });

            checkboxes.forEach((checkbox) => {
                checkbox.addEventListener('change', function () {
                    syncToggleState();
                    persist();
                });
            });

            document.querySelector('[data-students-pdf-form]')?.addEventListener('submit', function () {
                if (window.jQuery) {
                    window.jQuery('#studentsPdfModal').modal('hide');
                }
            });

            syncToggleState();
        });
    </script>
@endsection
