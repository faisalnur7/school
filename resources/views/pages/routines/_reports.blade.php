{{-- Timetable and Teacherwise routine views in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $hasContext = request()->filled('school_class_id') && request()->filled('section_id');
    $filtered = request()->filled('search') || request()->filled('school_class_id') || request()->filled('section_id') || request()->filled('day') || request()->filled('academic_session_id');
    $exportQuery = request()->only(['academic_session_id', 'school_class_id', 'section_id']);
    $exportQuery['view'] = $viewType;
    $titles = ['timetable' => __('Timetable'), 'teacherwise' => __('Teacherwise routine')];
    $total = $routines->count();
@endphp
<div class="container-fluid py-3 cp-page">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Class Routine') }}</div>
            <h1 class="ds-page-header__title">{{ $titles[$viewType] ?? __('Class routines') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $filtered ? __('Matching') : __('Total') }} <strong>{{ number_format($total) }}</strong></span>
            @if($viewType === 'teacherwise')
                <span class="ds-stat-chip">{{ __('Teachers') }} <strong>{{ count($teacherwiseRows) }}</strong></span>
            @endif
        </div>
    </header>

    @include('hr._alerts')

    <div class="ds-card">
        @include('pages.routines._view-tabs')

        <form method="GET" class="ds-toolbar" role="search">
            <input type="hidden" name="view" value="{{ $viewType }}">
            <input type="search" name="search" class="ds-input" value="{{ request('search') }}" placeholder="{{ __('Search class, section, subject, teacher') }}" aria-label="{{ __('Search') }}" style="max-width: 280px;">
            <select name="academic_session_id" class="ds-input" aria-label="{{ __('Academic session') }}">
                <option value="">{{ __('All academic sessions') }}</option>
                @foreach ($academicSessions as $academicSession)
                    <option value="{{ $academicSession->id }}" @selected((string) $selectedAcademicSessionId === (string) $academicSession->id)>{{ $academicSession->name_en }}</option>
                @endforeach
            </select>
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) request('school_class_id') === (string) $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <select name="section_id" id="routine-section-filter" class="ds-input" aria-label="{{ __('Section') }}" @disabled(!request()->filled('school_class_id'))>
                <option value="">{{ request()->filled('school_class_id') ? __('Loading sections...') : __('Choose a class first') }}</option>
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if(request()->hasAny(['search', 'academic_session_id', 'school_class_id', 'section_id', 'day']))
                <a href="{{ route('routines.index', ['view' => $viewType]) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
                <div class="tw-actions">
                    <a href="{{ route('routines.print', $exportQuery) }}" target="_blank" rel="noopener" class="ds-btn ds-btn--secondary routine-export-link"><i class="fas fa-print" aria-hidden="true"></i>{{ __('Print') }}</a>
                    <a href="{{ route('routines.pdf', $exportQuery) }}" class="ds-btn ds-btn--secondary routine-export-link"><i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('PDF') }}</a>
                </div>
        </form>

        @if($viewType === 'timetable')
            <div class="cp-board-scroll">
                <table class="cp-board rr-board">
                    <thead>
                        <tr>
                            <th class="cp-head-day">{{ __('Day') }}</th>
                            @foreach($periods as $period)
                                <th class="cp-head-period"><span>{{ $period->name }}</span><small>{{ substr($period->start_time, 0, 5) }} – {{ substr($period->end_time, 0, 5) }}</small></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($days as $day)
                            <tr>
                                <th class="cp-day-cell" scope="row">{{ $day }}</th>
                                @foreach($periods as $period)
                                    @php
                                        $periodRoutines = $routines->filter(fn ($r) => $r->day === $day && ((int) $r->time_schedule_id === (int) $period->id || (! $r->time_schedule_id && $r->start_time === $period->start_time)));
                                    @endphp
                                    <td class="rr-cell">
                                        @forelse($periodRoutines as $routine)
                                            <div class="rr-entry">
                                                <strong>{{ $routine->subject?->name ?? '—' }}</strong>
                                                <span>{{ $routine->teacher?->name ?? '—' }}</span>
                                                @unless($hasContext)
                                                    <small>{{ $routine->schoolClass?->name_en ?? '—' }} - {{ $routine->section?->name_en ?? '—' }}</small>
                                                @endunless
                                            </div>
                                        @empty
                                            <span class="rr-none">—</span>
                                        @endforelse
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ $periods->count() + 1 }}" class="ds-table__empty">{{ __('No working days configured.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            @php $maxClasses = max(1, collect($teacherwiseRows)->max('class_count') ?? 1); @endphp
            <div class="cp-board-scroll">
                <table class="tw-board rr-board">
                    <thead>
                        <tr>
                            <th class="tw-head-teacher">{{ __('Teacher') }}</th>
                            @foreach($periods as $period)
                                <th class="tw-head-period"><span>{{ $period->name }}</span><small>{{ substr($period->start_time, 0, 5) }} – {{ substr($period->end_time, 0, 5) }}</small></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($teacherwiseRows as $row)
                            <tr>
                                <th class="tw-teacher-cell" scope="row">
                                    <div class="tw-teacher">
                                        <span class="ds-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::of($row['teacher'])->explode(' ')->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span>
                                        <span class="tw-teacher-info">
                                            <span class="tw-teacher-name" title="{{ $row['teacher'] }}">{{ $row['teacher'] }}</span>
                                            <span class="ds-sub">{{ $row['class_count'] }} {{ $row['class_count'] === 1 ? __('class') : __('classes') }}</span>
                                        </span>
                                    </div>
                                </th>
                                @foreach($periods as $period)
                                    @php
                                        $periodKey = $period->id ? 'id:' . $period->id : 'start:' . $period->start_time;
                                        $lessons = $row['periods'][$periodKey] ?? [];
                                    @endphp
                                    <td class="rr-cell">
                                        @forelse($lessons as $lesson)
                                            @php $routine = $lesson['routine']; @endphp
                                            <div class="rr-entry">
                                                <strong>{{ $routine->subject?->name ?? '—' }}</strong>
                                                <span>{{ $routine->schoolClass?->name_en ?? '—' }} - {{ $routine->section?->name_en ?? '—' }}</span>
                                                <small>{{ $lesson['day_range'] }}</small>
                                            </div>
                                        @empty
                                            <span class="rr-none">—</span>
                                        @endforelse
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ $periods->count() + 1 }}" class="ds-table__empty">{{ $filtered ? __('No teacher routines match these filters.') : __('No teacher routines found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
