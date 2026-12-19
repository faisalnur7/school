@php
    $routineViews = [
        'timetable' => ['Timetable', 'fa-table'],
        'teacherwise' => ['Teacherwise', 'fa-user-tie'],
        'teacherwise-playground' => ['Teacherwise playground', 'fa-users-cog'],
    ];
@endphp
<nav class="ds-tabs" aria-label="{{ __('Routine view') }}">
    @foreach($routineViews as $key => [$label, $icon])
        <a href="{{ request()->fullUrlWithQuery(['view' => $key]) }}" class="ds-tab {{ $viewType === $key ? 'is-active' : '' }}" @if($viewType === $key) aria-current="page" @endif>
            <i class="fas {{ $icon }}" aria-hidden="true"></i>{{ __($label) }}
        </a>
    @endforeach
</nav>
