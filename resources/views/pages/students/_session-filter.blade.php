{{-- Session switch for the fee, transport and inventory tabs. Needs $sessions and $selectedSession. --}}
<div class="student-session-filter">
    <label for="studentSession{{ $key }}" class="student-session-filter__label">{{ __('Session') }}</label>
    <select id="studentSession{{ $key }}" class="ds-input student-session-select" data-session-switch>
        <option value="">{{ __('All Sessions') }}</option>
        @foreach ($sessions as $session)
            <option value="{{ $session->id }}" @selected($selectedSession?->id === $session->id)>{{ $session->name_en }}</option>
        @endforeach
    </select>
</div>
