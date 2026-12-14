@extends('layouts.master')

@section('contents')
{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('History') }}</div>
            <h1 class="ds-page-header__title">{{ __('Academic History') }}</h1>
        </div>
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('students.history') }}" class="ds-toolbar" role="search">
            <input id="lifecycle-history-index-search" type="search" name="search" value="{{ request('search') }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search by name or student ID') }}" placeholder="{{ __('Search by name or student ID…') }}" autofocus>
            <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-search mr-1" aria-hidden="true"></i> {{ __('Search') }}</button>
        </form>

        @if($students->isNotEmpty())
            <div class="ds-table-wrap">
                <table class="ds-table ds-table--compact">
                    <thead>
                        <tr><th data-stack-title>{{ __('Student') }}</th><th>{{ __('Latest class') }}</th><th class="ds-actions">{{ __('Actions') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php $latest = $student->latestAcademicInformation; @endphp
                            <tr>
                                <td>
                                    <div class="ds-person">
                                        <span class="ds-avatar">{{ mb_strtoupper(mb_substr($student->full_name_en, 0, 1)) }}</span>
                                        <span><a class="ds-person__name" href="{{ route('students.history.show', $student->id) }}">{{ $student->full_name_en }}</a><span class="ds-sub">{{ $student->student_cid }}</span></span>
                                    </div>
                                </td>
                                <td>{{ $latest?->schoolClass?->name_en ?? '—' }}<span class="ds-sub">{{ $latest?->academicSession?->name_en }}</span></td>
                                <td class="ds-actions"><a class="ds-btn ds-btn--secondary ds-btn--sm" href="{{ route('students.history.show', $student->id) }}">{{ __('View history') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif(request()->filled('search'))
            <div class="ds-table__empty">{{ __('No students found matching ":term".', ['term' => request('search')]) }}</div>
        @else
            <div class="ds-table__empty">{{ __('Search for a student to see their sessions, classes and status changes.') }}</div>
        @endif
    </div>
</div>
@endsection
