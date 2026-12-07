@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Annual Survey') }}</div>
            <h1 class="ds-page-header__title">{{ __('Annual Survey Settings') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Sessions') }} <strong>{{ number_format($sessions->count()) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Set up') }} <strong>{{ number_format($surveys->count()) }}</strong></span>
            @if(Route::has('annual-survey.reports.index') && auth()->user()?->hasPermission('view_annual_survey_reports'))
                <a href="{{ route('annual-survey.reports.index') }}" class="ds-btn ds-btn--secondary"><i class="fas fa-table" aria-hidden="true"></i>{{ __('Annual Survey Reports') }}</a>
            @endif
        </div>
    </header>

    <div class="ds-card">
        <div class="ds-toolbar">
            <span class="ds-muted" style="font-size: var(--fs-sm);">{{ __('Students are counted as they stood on the reference date. Ages are completed years on the age reference date.') }}</span>
            @if(session('success'))<span class="ds-toolbar__note">{{ session('success') }}</span>@endif
        </div>
        @if($errors->any())
            <div class="ds-toolbar" role="alert" style="color: var(--c-danger);">{{ $errors->first() }}</div>
        @endif

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Session') }}</th>
                        <th>{{ __('Reference date') }}</th>
                        <th>{{ __('Age reference date') }}</th>
                        <th>{{ __('Notes') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        @php
                            $survey = $surveys->get($session->id);
                            $defaults = \App\Models\BanbeisSurvey::defaultsFor($session);
                            $formId = 'survey-' . $session->id;
                        @endphp
                        <tr>
                            <td>
                                <span style="font-weight: var(--fw-semibold);">{{ $session->name_en }}</span>
                                <span class="ds-sub">
                                    @if($survey)
                                        {{ __('Reference date') }}: {{ \App\Support\Banbeis\Num::date($survey->reference_date) }}
                                    @else
                                        {{ __('Not set up yet') }}
                                    @endif
                                </span>
                            </td>
                            <td><input form="{{ $formId }}" type="date" name="reference_date" class="ds-input" style="max-width: 170px;" aria-label="{{ __('Reference date') }}" value="{{ $survey?->reference_date->toDateString() ?? $defaults['reference_date'] }}" required></td>
                            <td><input form="{{ $formId }}" type="date" name="age_reference_date" class="ds-input" style="max-width: 170px;" aria-label="{{ __('Age reference date') }}" value="{{ $survey?->age_reference_date->toDateString() ?? $defaults['age_reference_date'] }}" required></td>
                            <td><input form="{{ $formId }}" type="text" name="notes" class="ds-input" maxlength="1000" aria-label="{{ __('Notes') }}" value="{{ $survey?->notes }}"></td>
                            <td class="ds-actions">
                                <form id="{{ $formId }}" method="POST" action="{{ $survey ? route('annual-survey.surveys.update', $survey) : route('annual-survey.surveys.store') }}">
                                    @csrf
                                    @if($survey)
                                        @method('PUT')
                                    @else
                                        <input type="hidden" name="academic_session_id" value="{{ $session->id }}">
                                    @endif
                                    <button type="submit" class="ds-btn ds-btn--secondary ds-btn--sm">
                                        <i class="fas {{ $survey ? 'fa-save' : 'fa-plus' }}" aria-hidden="true"></i>{{ $survey ? __('Save') : __('Set up') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="ds-table__empty">{{ __('Create an academic session first.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
