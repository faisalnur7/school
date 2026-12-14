@extends('layouts.master')

@section('contents')
{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Certificates') }}</div>
            <h1 class="ds-page-header__title">{{ __('Certificate Hub') }}</h1>
        </div>
        <a href="{{ route('certificates.index') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-cog mr-1" aria-hidden="true"></i> {{ __('Manage certificate types') }}</a>
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('students.certificates') }}" class="ds-toolbar" role="search">
            <input id="lifecycle-certificates-search" type="search" name="search" value="{{ request('search') }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search student by name or student ID') }}" placeholder="{{ __('Search by name or full student ID…') }}" autofocus>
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
                                        <span><span class="ds-person__name">{{ $student->full_name_en }}</span><span class="ds-sub">{{ $student->student_cid }}</span></span>
                                    </div>
                                </td>
                                <td>{{ $latest?->schoolClass?->name_en ?? '—' }}<span class="ds-sub">{{ $latest?->academicSession?->name_en }}</span></td>
                                <td class="ds-actions">
                                    {{-- One click to preview each certificate; PDFs are in the menu. --}}
                                    @foreach($certificates as $certificate)
                                        <a class="ds-btn ds-btn--secondary ds-btn--sm" target="_blank" href="{{ route('students.certificate.preview', ['student' => $student, 'certificate' => $certificate]) }}">{{ $certificate->name }}</a>
                                    @endforeach
                                    <x-row-actions :label="__('Certificates for :name', ['name' => $student->full_name_en])">
                                        @foreach($certificates as $certificate)
                                            <x-row-actions.item href="{{ route('students.certificate.pdf', ['student' => $student, 'certificate' => $certificate]) }}" icon="fa-file-pdf" target="_blank">{{ __(':name — PDF', ['name' => $certificate->name]) }}</x-row-actions.item>
                                        @endforeach
                                    </x-row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif(request()->filled('search'))
            <div class="ds-table__empty">{{ __('No matching students. Try a different name or the full student ID.') }}</div>
        @else
            <div class="ds-table__empty">{{ __('Search for a student, then choose the certificate to preview or print.') }}</div>
        @endif
    </div>
</div>
@endsection
