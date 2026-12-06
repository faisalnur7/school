{{-- Session picker plus the survey dates every report is counted on. Needs $sessions, $session, $survey, $action. --}}
@php use App\Support\Banbeis\Num; @endphp
<form method="GET" action="{{ $action }}" class="ds-toolbar">
    <select name="academic_session_id" class="ds-input" aria-label="{{ __('Session') }}">
        @foreach($sessions as $s)
            <option value="{{ $s->id }}" @selected($session && $session->id === $s->id)>{{ __('Session') }} {{ $s->name_en }}</option>
        @endforeach
    </select>
    @isset($showEmpty)
        <input type="hidden" name="show_empty" value="0">
        <label class="d-inline-flex align-items-center mb-0" style="gap: 6px; font-size: var(--fs-sm);">
            <input type="checkbox" name="show_empty" value="1" @checked($showEmpty)> {{ __('Show classes with no students') }}
        </label>
    @endisset
    <button class="ds-btn ds-btn--primary" type="submit">{{ __('Show') }}</button>
    @if($survey)
        <span class="ds-toolbar__note">
            {{ __('Reference date') }} <strong>{{ Num::digits($survey->reference_date->format('d M Y')) }}</strong>
            · {{ __('Age reference date') }} <strong>{{ Num::digits($survey->age_reference_date->format('d M Y')) }}</strong>
            @if(auth()->user()?->hasPermission('manage_banbeis_settings'))
                · <a href="{{ route('banbeis.surveys.index') }}">{{ __('Change') }}</a>
            @endif
        </span>
    @endif
</form>
@if($session && ! $survey)
    <div class="ds-table__empty">
        <p class="mb-2"><strong>{{ __('Set up the BANBEIS survey for this session') }}</strong></p>
        <p class="ds-muted mb-3">{{ __('The reports count students as they stood on the survey reference date, so each session needs its survey dates first.') }}</p>
        @if(auth()->user()?->hasPermission('manage_banbeis_settings'))
            <form method="POST" action="{{ route('banbeis.surveys.store') }}" class="d-inline">
                @csrf
                <input type="hidden" name="academic_session_id" value="{{ $session->id }}">
                <input type="hidden" name="return_to" value="{{ request()->fullUrl() }}">
                <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Set up with 15 September and 1 January') }}</button>
            </form>
            <a href="{{ route('banbeis.surveys.index') }}" class="ds-btn ds-btn--secondary">{{ __('Choose the dates') }}</a>
        @else
            <p class="ds-muted mb-0">{{ __('Ask an administrator to set up the BANBEIS survey dates.') }}</p>
        @endif
    </div>
@elseif(! $session)
    <div class="ds-table__empty">{{ __('Create an academic session to see this report.') }}</div>
@endif
