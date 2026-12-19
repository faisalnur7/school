{{-- Teacherwise playground in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $shortDays = ['Saturday' => 'Sat', 'Sunday' => 'Sun', 'Monday' => 'Mon', 'Tuesday' => 'Tue', 'Wednesday' => 'Wed', 'Thursday' => 'Thu'];
    $canEdit = auth()->user()?->hasPermission('edit_routines');
    $visibleRows = collect($teacherwisePlaygroundRows)->reject(fn ($row) => ! empty($row['hidden']));
    $lessonTotal = (int) $visibleRows->sum(fn ($row) => $row['class_count'] ?? 0);
    $busiest = max(1, (int) $visibleRows->max(fn ($row) => $row['class_count'] ?? 0));
@endphp
<div class="container-fluid py-3 tw-page">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / <a href="{{ route('routines.index') }}">{{ __('Class Routine') }}</a> / {{ __('Teacherwise playground') }}</div>
            <h1 class="ds-page-header__title">{{ __('Teacherwise playground') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Teachers') }} <strong>{{ number_format($visibleRows->count()) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Classes') }} <strong id="tw-lesson-count">{{ number_format($lessonTotal) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--warning" id="tw-unsaved-chip" hidden>{{ __('Unsaved') }} <strong id="tw-unsaved-count">0</strong></span>
        </div>
    </header>

    @include('hr._alerts')

    <div class="ds-card">
        @include('pages.routines._view-tabs')

        <form method="GET" class="ds-toolbar" role="search">
            <input type="hidden" name="view" value="teacherwise-playground">
            <label class="tw-label" for="teacherwise-session-select">{{ __('Session') }}</label>
            <select name="academic_session_id" id="teacherwise-session-select" class="ds-input" aria-label="{{ __('Academic session') }}">
                @foreach ($academicSessions as $academicSession)
                    <option value="{{ $academicSession->id }}" @selected((string) $selectedAcademicSessionId === (string) $academicSession->id)>{{ $academicSession->name_en }}</option>
                @endforeach
            </select>
            <span class="ds-toolbar__note" title="{{ __('Every class and section in this session is shown. Drag a lesson to another teacher or period, or drag (or tap) a subject in from the strip below, then save.') }}">
                <i class="fas fa-info-circle" aria-hidden="true"></i><span>{{ __('All classes & sections · drag to rearrange') }}</span>
            </span>
            <div class="tw-actions">
                @if($canEdit)
                    <button type="button" class="ds-btn ds-btn--secondary" id="teacherwise-teachers-btn" data-toggle="modal" data-target="#teacherwise-teachers-modal"><i class="fas fa-user-cog" aria-hidden="true"></i>{{ __('Teachers') }}</button>
                @endif
                <x-row-actions :label="__('Print or download routines')" class="tw-print-menu">
                    <x-row-actions.item :href="route('routines.print', ['academic_session_id' => $selectedAcademicSessionId, 'view' => 'teacherwise'])" icon="fa-print" target="_blank" rel="noopener">{{ __('Teacherwise routine: print') }}</x-row-actions.item>
                    <x-row-actions.item :href="route('routines.pdf', ['academic_session_id' => $selectedAcademicSessionId, 'view' => 'teacherwise'])" icon="fa-file-pdf">{{ __('Teacherwise routine: PDF') }}</x-row-actions.item>
                    <x-row-actions.item href="#" icon="fa-print" target="_blank" rel="noopener" id="tw-class-print" data-route="{{ route('routines.print') }}" aria-disabled="true">{{ __('Class routine: print') }}</x-row-actions.item>
                    <x-row-actions.item href="#" icon="fa-file-pdf" id="tw-class-pdf" data-route="{{ route('routines.pdf') }}" aria-disabled="true">{{ __('Class routine: PDF') }}</x-row-actions.item>
                </x-row-actions>
                <button type="button" class="ds-btn ds-btn--secondary" id="teacherwise-reset-btn"><i class="fas fa-undo" aria-hidden="true"></i>{{ __('Reset') }}</button>
                @if($canEdit)
                    <button type="button" class="ds-btn ds-btn--primary" id="teacherwise-save-btn"><i class="fas fa-check" aria-hidden="true"></i>{{ __('Save changes') }} <span class="tw-badge" id="tw-save-count" hidden>0</span></button>
                @endif
            </div>
        </form>

        <div class="teacherwise-subject-palette" id="teacherwise-subject-palette">
            <div class="tw-palette-row tw-palette-row-scope">
                <span class="teacherwise-palette-label">Class</span>
                <div class="teacherwise-palette-tabs" role="tablist" aria-label="Classes">
                    @foreach($teacherwisePalette as $classId => $assignments)
                        @php $paletteClass = $assignments->first()?->schoolClass; @endphp
                        @if($paletteClass)
                            <div class="tw-class-item" data-class-id="{{ $classId }}">
                                <button type="button" class="teacherwise-class-tab" data-class-id="{{ $classId }}" aria-selected="false">{{ $paletteClass->name_en }}</button>
                                <div class="teacherwise-section-options" data-class-id="{{ $classId }}" role="group" aria-label="{{ $paletteClass->name_en }} sections" hidden>
                                    @forelse($teacherwiseSections->where('school_class_id', $classId) as $section)
                                        <button type="button" class="teacherwise-section-tab" data-class-id="{{ $classId }}" data-section-id="{{ $section->id }}">{{ $section->name_en }}</button>
                                    @empty
                                        <span class="tw-no-sections">No sections</span>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="tw-subject-panel">
                <div class="tw-subject-head">
                    <span class="tw-subject-title"><i class="fas fa-book-open" aria-hidden="true"></i>{{ __('Subjects') }}</span>
                    <span class="tw-subject-hint">{{ __('Drag or tap a subject, then choose a teacher\'s period') }}</span>
                </div>
                @foreach($teacherwisePalette as $classId => $assignments)
                    @php
                        $categories = $assignments
                            ->filter(fn ($assignment) => $assignment->subject)
                            ->groupBy(function ($assignment) {
                                if ($assignment->group_id) return 'group-' . $assignment->group_id;
                                return ($assignment->religion ?? 'all') !== 'all' ? 'religion' : 'core';
                            })
                            ->map(function ($items, $key) {
                                $groupName = $items->first()->group?->name_en;
                                $lower = strtolower((string) $groupName);
                                $tone = $key === 'core' ? 'core' : ($key === 'religion' ? 'religion' : (str_contains($lower, 'science') ? 'science' : (str_contains($lower, 'human') ? 'humanities' : (str_contains($lower, 'business') ? 'business' : 'other'))));
                                return [
                                    'label' => $key === 'core' ? __('Core subjects') : ($key === 'religion' ? __('Religion') : ($groupName ?: __('Group'))),
                                    'tone' => $tone,
                                    'order' => $key === 'core' ? 0 : ($key === 'religion' ? 1 : 2),
                                    'items' => $items->unique('subject_id')->sortBy(fn ($assignment) => $assignment->subject->name),
                                ];
                            })
                            ->sortBy(fn ($category) => sprintf('%d-%s', $category['order'], $category['label']));
                    @endphp
                    <div class="teacherwise-subject-options" data-class-id="{{ $classId }}" hidden>
                        @foreach($categories as $category)
                            <div class="tw-cat tw-cat--{{ $category['tone'] }}">
                                <div class="tw-cat-label"><span class="tw-cat-dot" aria-hidden="true"></span>{{ $category['label'] }} <small>{{ $category['items']->count() }}</small></div>
                                <div class="tw-cat-chips">
                                    @foreach($category['items'] as $assignment)
                                        <div class="teacherwise-subject-source" draggable="true" data-class-id="{{ $classId }}" data-class-name="{{ $assignment->schoolClass?->name_en }}" data-subject-id="{{ $assignment->subject_id }}" data-subject-name="{{ $assignment->subject?->name }}">
                                            <i class="fas fa-grip-vertical" aria-hidden="true"></i>
                                            <strong>{{ $assignment->subject?->name ?? 'Subject' }}</strong>
                                            @if($assignment->is_optional)<em class="tw-opt">{{ __('Optional') }}</em>@endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <div class="teacherwise-palette-empty" id="teacherwise-palette-empty"><i class="fas fa-hand-point-up" aria-hidden="true"></i>{{ __('Pick a class, then a section, to load its subjects.') }}</div>
            </div>
        </div>

        <div class="tw-armed" id="tw-armed-bar" role="status" hidden>
            <i class="fas fa-hand-pointer" aria-hidden="true"></i>
            <span><span id="tw-armed-verb" data-place="{{ __('Tap a period to place') }}" data-move="{{ __('Tap a period to move') }}">{{ __('Tap a period to place') }}</span> <strong id="tw-armed-name"></strong></span>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" id="tw-armed-cancel">{{ __('Cancel') }}</button>
        </div>
        <div class="teacherwise-playground-scroll" id="teacherwise-playground" data-save-url="{{ route('routines.teacherwise-playground.save') }}" data-session-id="{{ $selectedAcademicSessionId }}">
            <table class="tw-board teacherwise-playground-board">
                <thead>
                    <tr>
                        <th class="tw-head-teacher">{{ __('Teacher') }}</th>
                        @foreach($periods as $period)
                            <th class="tw-head-period"><span>{{ $period->name }}</span><small>{{ substr($period->start_time, 0, 5) }} – {{ substr($period->end_time, 0, 5) }}</small></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($teacherwisePlaygroundRows as $row)
                        @php
                            $lessons = (int) ($row['class_count'] ?? 0);
                            $initials = \Illuminate\Support\Str::of($row['teacher'])->explode(' ')->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                        @endphp
                        <tr class="teacherwise-playground-row" draggable="true" data-teacher-id="{{ $row['teacher_id'] }}" aria-label="Reorder {{ $row['teacher'] }}"@if(!empty($row['hidden'])) hidden @endif>
                            <th class="tw-teacher-cell" scope="row">
                                <div class="tw-teacher">
                                    <span class="ds-avatar" aria-hidden="true">{{ $initials }}</span>
                                    <span class="tw-teacher-info">
                                        <span class="tw-teacher-name">{{ $row['teacher'] }}</span>
                                        <span class="teacherwise-teacher-class-count" data-tw-lessons>{{ $lessons }} {{ $lessons === 1 ? 'class' : 'classes' }}</span>
                                        <span class="ds-meter"><span class="ds-meter__fill" data-tw-load style="width: {{ round($lessons / $busiest * 100) }}%"></span></span>
                                        <span class="tw-row-move">
                                            <button type="button" class="tw-row-btn" data-step="-1" aria-label="{{ __('Move :name up', ['name' => $row['teacher']]) }}" title="{{ __('Move up') }}"><i class="fas fa-chevron-up" aria-hidden="true"></i></button>
                                            <button type="button" class="tw-row-btn" data-step="1" aria-label="{{ __('Move :name down', ['name' => $row['teacher']]) }}" title="{{ __('Move down') }}"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                                        </span>
                                    </span>
                                </div>
                            </th>
                            @foreach($periods as $period)
                                @php $periodKey = $period->id ? 'id:' . $period->id : 'start:' . $period->start_time; $cellRoutines = $row['periods'][$periodKey] ?? []; @endphp
                                <td class="teacherwise-playground-dropzone" data-teacher-id="{{ $row['teacher_id'] }}" data-period-id="{{ $period->id }}">
                                    <div class="teacherwise-playground-cell-grid">
                                        @foreach(collect($cellRoutines)->groupBy(fn ($routine) => $routine->subject_id . '-' . $routine->school_class_id . '-' . $routine->section_id) as $group)
                                            @php
                                                $first = $group->first();
                                                $sectionLabel = ($first->schoolClass?->name_en ?? '—') . ' - ' . ($first->section?->name_en ?? '—');
                                            @endphp
                                            <div class="tw-group" data-subject-id="{{ $first->subject_id }}" data-class-id="{{ $first->school_class_id }}" data-section-id="{{ $first->section_id }}">
                                                <div class="tw-group-head"><strong>{{ $first->subject?->name ?? '—' }}</strong><span>{{ $sectionLabel }}</span></div>
                                                <div class="tw-days">
                                                    @foreach($group->sortBy(fn ($routine) => array_search($routine->day, collect($days)->values()->all(), true)) as $routine)
                                                        <div class="teacherwise-playground-card" draggable="true" data-routine-id="{{ $routine->id }}" data-day="{{ $routine->day }}" data-period-id="{{ $period->id }}" data-subject-id="{{ $routine->subject_id }}" data-class-id="{{ $routine->school_class_id }}" data-section-id="{{ $routine->section_id }}" data-subject-name="{{ $routine->subject?->name }}" data-section-label="{{ $sectionLabel }}">
                                                            <span class="tw-day-label">{{ $shortDays[$routine->day] ?? substr($routine->day, 0, 3) }}</span>
                                                            <button type="button" class="teacherwise-card-remove" title="Remove lesson" aria-label="Remove {{ $routine->subject?->name ?? 'lesson' }} on {{ $routine->day }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                        <span class="tw-free">{{ __('Free') }}</span>
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ $periods->count() + 1 }}" class="ds-table__empty">{{ __('No routines found for the selected session.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="tw-legend">
            <span><span class="tw-swatch"></span>{{ __('Moved or added, not saved yet') }}</span>
            <span>{{ __('Bar under a name: classes compared with the busiest teacher') }}</span>
        </div>
    </div>
</div>

        @if(auth()->user()?->hasPermission('edit_routines'))
        <div class="modal fade" id="teacherwise-teachers-modal" tabindex="-1" role="dialog" aria-labelledby="teacherwise-teachers-modal-title" aria-hidden="true" data-save-url="{{ route('routines.teacherwise-playground.teachers') }}">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                <div class="modal-content ds-card">
                    <div class="ds-card__header">
                        <div><span class="routine-playground-kicker">Teacherwise playground</span><h2 class="ds-card__title" id="teacherwise-teachers-modal-title">Teachers to show</h2></div>
                        <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>
                    <div class="modal-body ds-section">
                        <p class="ds-muted small mb-2">Unchecked teachers are hidden from this page in every session. Their lessons are kept.</p>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <small class="ds-muted" id="teacherwise-teachers-count"></small>
                            <div>
                                <button type="button" class="ds-btn ds-btn--ghost ds-btn--sm" id="teacherwise-teachers-all">Select all</button>
                                <button type="button" class="ds-btn ds-btn--ghost ds-btn--sm" id="teacherwise-teachers-none">Clear</button>
                            </div>
                        </div>
                        <div class="teacherwise-teacher-list">
                            @forelse($teacherwiseTeacherOptions as $teacher)
                                <div class="custom-control custom-checkbox mb-1">
                                    <input type="checkbox" class="custom-control-input teacherwise-teacher-toggle" id="teacherwise-teacher-{{ $teacher->id }}" value="{{ $teacher->id }}" {{ in_array((int) $teacher->id, $hiddenTeacherIds, true) ? '' : 'checked' }}>
                                    <label class="custom-control-label" for="teacherwise-teacher-{{ $teacher->id }}">{{ $teacher->name }}</label>
                                </div>
                            @empty
                                <p class="ds-muted mb-0">No active teachers found.</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="ds-card__footer ds-modal-footer">
                        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-dismiss="modal">Cancel</button>
                        <button type="button" class="ds-btn ds-btn--primary ds-btn--sm" id="teacherwise-teachers-save">Save</button>
                    </div>
                </div>
            </div>
        </div>
        @endif
        <div class="modal fade" id="teacherwise-subject-modal" tabindex="-1" role="dialog" aria-labelledby="teacherwise-subject-modal-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content ds-card tw-place">
                    <div class="ds-card__header">
                        <div>
                            <h2 class="ds-card__title" id="teacherwise-subject-modal-title">{{ __('Place subject') }}</h2>
                            <span class="ds-sub">{{ __('Choose the days this lesson repeats each week.') }}</span>
                        </div>
                        <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>
                    <div class="modal-body ds-section">
                        <div class="tw-place-summary">
                            <div class="tw-place-subject" id="teacherwise-modal-subject"></div>
                            <dl class="tw-place-meta">
                                <div><dt>{{ __('Teacher') }}</dt><dd id="teacherwise-modal-context"></dd></div>
                                <div><dt>{{ __('Period') }}</dt><dd id="teacherwise-modal-period"></dd></div>
                            </dl>
                        </div>
                        <div class="tw-place-days-head">
                            <span class="tw-label" id="teacherwise-modal-days-label">{{ __('Teaching days') }}</span>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="teacherwise-modal-select-all">
                                <label class="custom-control-label small" for="teacherwise-modal-select-all">{{ __('Select all') }}</label>
                            </div>
                        </div>
                        <div class="tw-place-days" id="teacherwise-modal-days" role="group" aria-labelledby="teacherwise-modal-days-label">
                            @foreach($days as $day)
                                <button type="button" class="tw-day teacherwise-modal-day" data-day="{{ $day }}" aria-pressed="false">{{ substr($day, 0, 3) }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="ds-card__footer ds-modal-footer tw-place-footer">
                        <span class="ds-muted" id="teacherwise-modal-count" aria-live="polite">{{ __('No days selected') }}</span>
                        <div>
                            <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="button" class="ds-btn ds-btn--primary" id="teacherwise-modal-add" disabled><i class="fas fa-check" aria-hidden="true"></i>{{ __('Place subject') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
