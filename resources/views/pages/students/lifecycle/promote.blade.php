@extends('layouts.master')

@section('contents')
@php
    $errors = $errors ?? new \Illuminate\Support\MessageBag();
    $filters = $filters ?? [];
    $mode = old('promotion_mode', $filters['promotion_mode'] ?? request('promotion_mode', 'final_term_merit_list'));
    $sourceSession = old('source_session_id', $filters['source_session_id'] ?? request('source_session_id', request('academic_session_id')));
    $sourceClass = old('source_class_id', $filters['source_class_id'] ?? request('source_class_id', request('school_class_id')));
    $targetSession = old('target_session_id', $filters['target_session_id'] ?? request('target_session_id'));
    $targetClass = old('target_class_id', $filters['target_class_id'] ?? request('target_class_id'));
    $studentId = old('student_id', $filters['student_id'] ?? request('student_id', request('student_cid')));
    $failThreshold = old('fail_threshold', $filters['fail_threshold'] ?? request('fail_threshold', 1));

    $sourceReady = filled($sourceSession) && filled($sourceClass);
    $targetReady = filled($targetSession) && filled($targetClass);
    $classLookup = $classes->keyBy('id');
    $sessionLookup = $sessions->keyBy('id');
    $targetClassName = $targetReady ? ($classLookup->get((int) $targetClass)?->name_en ?? '—') : '—';
    $targetSessionName = $targetReady ? ($sessionLookup->get((int) $targetSession)?->name_en ?? '—') : '—';

    $hasTarget = $targetReady;
    $rollEnabled = (bool) (session()->hasOldInput() ? old('target_roll_enabled') : $mode === 'custom');
    $canRepeat = $canRepeat ?? false;
    $sourceClassName = $classLookup->get((int) $sourceClass)?->name_en ?? '—';
    $failedCount = $students->filter(fn ($row) => (data_get($row, 'failed_subjects') ?? 0) > 0)->count();
@endphp

{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    @if(session('success'))
        <div class="ds-alert-inline" role="status" style="margin-bottom: var(--sp-3); background: var(--c-success-soft); color: var(--c-success);">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="ds-alert-inline" role="alert" style="margin-bottom: var(--sp-3);">
            @foreach($errors->all() as $e)
                <div>{{ $e }}</div>
            @endforeach
        </div>
    @endif

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Promotion') }}</div>
            <h1 class="ds-page-header__title">{{ __('Promote Students') }}</h1>
        </div>
        @if($students->isNotEmpty())
            <div class="ds-stat-chips">
                <span class="ds-stat-chip">{{ __('Loaded') }} <strong>{{ number_format($students->count()) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--danger">{{ __('With fails') }} <strong>{{ number_format($failedCount) }}</strong></span>
            </div>
        @endif
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('students.promote') }}" id="promotion-filter-form">
            @if(!empty($filters['subject_settings_applied']))
                <input type="hidden" name="subject_settings_applied" value="1">
                @foreach($filters['subject_ids'] ?? [] as $subjectId)
                    <input type="hidden" name="subject_ids[]" value="{{ $subjectId }}">
                @endforeach
            @endif
            <div class="ds-section">
                <div class="ds-form-grid">
                    <div class="ds-field">
                        <label class="ds-field__label" for="lifecycle-promote-source-session-id">{{ __('Source Session') }} <b>*</b></label>
                        <select id="lifecycle-promote-source-session-id" name="source_session_id" class="ds-input" required>
                            <option value="">{{ __('Select Session') }}</option>
                            @foreach($sessions as $item)
                                <option value="{{ $item->id }}" @selected((string) $sourceSession === (string) $item->id)>{{ $item->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="lifecycle-promote-source-class-id">{{ __('Source Class') }} <b>*</b></label>
                        <select id="lifecycle-promote-source-class-id" name="source_class_id" class="ds-input" required>
                            <option value="">{{ __('Select Class') }}</option>
                            @foreach($classes as $item)
                                <option value="{{ $item->id }}" @selected((string) $sourceClass === (string) $item->id)>{{ $item->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="lifecycle-promote-target-session-id">{{ __('Target Session') }}</label>
                        <select id="lifecycle-promote-target-session-id" name="target_session_id" class="ds-input">
                            <option value="">{{ __('Select Target Session') }}</option>
                            @foreach($sessions as $item)
                                <option value="{{ $item->id }}" @selected((string) $targetSession === (string) $item->id)>{{ $item->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="lifecycle-promote-target-class-id">{{ __('Target Class') }}</label>
                        <select id="lifecycle-promote-target-class-id" name="target_class_id" class="ds-input">
                            <option value="">{{ __('Select Target Class') }}</option>
                            @foreach($classes as $item)
                                <option value="{{ $item->id }}" @selected((string) $targetClass === (string) $item->id)>{{ $item->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="lifecycle-promote-student-id">{{ __('Student ID') }}</label>
                        <input id="lifecycle-promote-student-id" type="text" name="student_id" value="{{ $studentId }}" class="ds-input" placeholder="{{ __('CID or numeric ID') }}">
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="promotion_mode">{{ __('Promotion Mode') }}</label>
                        <select name="promotion_mode" class="ds-input" id="promotion_mode">
                            @foreach($promotionModes as $value => $label)
                                <option value="{{ $value }}" @selected((string) $mode === (string) $value)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ds-field {{ $mode === 'n_subjects_fail' ? '' : 'd-none' }}" id="fail-threshold-wrap">
                        <label class="ds-field__label" for="lifecycle-promote-fail-threshold">{{ __('Fail Threshold') }}</label>
                        <input id="lifecycle-promote-fail-threshold" type="number" min="1" step="1" name="fail_threshold" value="{{ $failThreshold }}" class="ds-input">
                        <p class="ds-field__hint">{{ __('2 means failed in 2 or more subjects.') }}</p>
                    </div>
                    <div class="ds-field d-flex flex-row flex-wrap align-items-end justify-content-end" style="gap: var(--sp-2); grid-column: -3 / -1;">
                    @if($sourceReady && $availableSubjects->isNotEmpty())
                        <button type="button" class="ds-btn ds-btn--secondary" data-toggle="modal" data-target="#meritSubjectSettingsModal">
                            <i class="fas fa-cog mr-1"></i> {{ __('Subjects') }}
                        </button>
                    @endif
                    <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-search mr-1"></i> {{ __('Load Students') }}</button>
                    </div>
                </div>
            </div>
        </form>

        @if($students->isNotEmpty())
            <form method="POST" action="{{ route('students.promote.store') }}" id="promotion-store-form">
                @csrf

                <input type="hidden" name="source_session_id" value="{{ $sourceSession }}">
                <input type="hidden" name="source_class_id" value="{{ $sourceClass }}">
                <input type="hidden" name="target_session_id" value="{{ $targetSession }}">
                <input type="hidden" name="target_class_id" value="{{ $targetClass }}">
                <input type="hidden" name="student_id" value="{{ $studentId }}">
                <input type="hidden" name="promotion_mode" value="{{ $mode }}">
                <input type="hidden" name="fail_threshold" value="{{ $failThreshold }}">

                <div class="ds-selection">
                    <span><strong id="selectedCount">{{ $students->count() }}</strong> {{ __('of :total selected', ['total' => $students->count()]) }}</span>
                    @if($hasTarget)
                        <span>{{ __('Promoting to') }} <strong>{{ $targetClassName }}, {{ $targetSessionName }}</strong></span>
                        @if($canRepeat)
                            <span><strong id="repeatCount">0</strong> {{ __('repeating :class', ['class' => $sourceClassName]) }}</span>
                            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" id="repeatFailed">{{ __('Repeat all failed') }}</button>
                        @endif
                        <label class="ds-check-row ml-auto" style="margin-top: 0; margin-bottom: 0;">
                            <input type="checkbox" id="targetRollToggle" name="target_roll_enabled" value="1" @checked($rollEnabled)>
                            {{ __('Enable Target Roll') }}
                        </label>
                    @else
                        <span>{{ __('Select a target session and class to set rolls and promote.') }}</span>
                    @endif
                </div>

                <div class="ds-table-wrap">
                    <table class="ds-table ds-table--compact">
                        <thead>
                            <tr>
                                <th class="ds-check"><input type="checkbox" id="selectAll" aria-label="{{ __('Select all students') }}" checked></th>
                                <th data-stack-title>{{ __('Student') }}</th>
                                <th class="ds-num">{{ __('Source Roll') }}</th>
                                <th class="ds-num">{{ __('Merit Rank') }}</th>
                                <th class="ds-num">{{ __('Fail Count') }}</th>
                                <th>{{ __('Source Status') }}</th>
                                @if($canRepeat)
                                    <th>{{ __('Repeat') }}</th>
                                @endif
                                <th>{{ __('Target Roll') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $index => $row)
                                @php
                                    $student = data_get($row, 'student');
                                    $academicInfo = data_get($row, 'academic_info');
                                    $targetRoll = data_get($row, 'target_roll');
                                    $name = data_get($student, 'full_name_en', '—');
                                    $placement = collect([data_get($academicInfo, 'section.name_en'), data_get($academicInfo, 'group.name_en')])->filter()->implode(' · ');
                                    $failed = (int) data_get($row, 'failed_subjects', 0);
                                    $status = data_get($row, 'source_fail_status', '—');
                                    $rank = data_get($row, 'source_rank');
                                    $selected = session()->hasOldInput() ? (bool) old('promotions.' . $index . '.selected') : true;
                                @endphp
                                <tr class="promotion-row" data-bucket="{{ data_get($row, 'target_section_id') }}:{{ data_get($row, 'target_group_id') }}"
                                    data-failed="{{ $failed }}" data-repeat-bucket="{{ data_get($row, 'repeat_bucket') }}" data-repeat-base="{{ data_get($row, 'repeat_base', 0) }}">
                                    <td class="ds-check">
                                        <input type="checkbox" name="promotions[{{ $index }}][selected]" value="1" class="row-check" aria-label="{{ __('Select :name', ['name' => $name]) }}" @checked($selected)>
                                        <input type="hidden" name="promotions[{{ $index }}][source_academic_information_id]" value="{{ data_get($academicInfo, 'id') }}">
                                        <input type="hidden" name="promotions[{{ $index }}][student_id]" value="{{ data_get($student, 'id') }}">
                                        <input type="hidden" name="promotions[{{ $index }}][target_section_id]" value="{{ data_get($row, 'target_section_id') }}">
                                        <input type="hidden" name="promotions[{{ $index }}][target_group_id]" value="{{ data_get($row, 'target_group_id') }}">
                                    </td>
                                    <td>
                                        <strong>{{ $name }}</strong>
                                        <span class="ds-sub">{{ collect([data_get($student, 'student_cid'), $placement])->filter()->implode(' · ') }}</span>
                                    </td>
                                    <td class="ds-num">{{ data_get($academicInfo, 'roll', '—') }}</td>
                                    <td class="ds-num">@if($rank)<span class="ds-rank {{ $rank <= 3 ? 'ds-rank--top' : '' }}">{{ $rank }}</span>@else — @endif</td>
                                    <td class="ds-num">{{ $failed }}</td>
                                    <td><span class="ds-tag {{ $failed > 0 ? 'ds-tag--danger' : ($status === 'Passed' ? 'ds-tag--success' : '') }}">{{ __($status) }}</span></td>
                                    @if($canRepeat)
                                        <td>
                                            <input type="checkbox" name="promotions[{{ $index }}][repeat]" value="1" class="row-repeat"
                                                   aria-label="{{ __(':name repeats :class', ['name' => $name, 'class' => $sourceClassName]) }}" @checked(old('promotions.' . $index . '.repeat'))>
                                        </td>
                                    @endif
                                    <td>
                                        @if($hasTarget)
                                            <input type="number" min="1" step="1"
                                                   name="promotions[{{ $index }}][target_roll]"
                                                   value="{{ old('promotions.' . $index . '.target_roll', $targetRoll) }}"
                                                   class="ds-input target-roll" style="width: 90px; min-height: 32px;"
                                                   aria-label="{{ __('Target roll for :name', ['name' => $name]) }}"
                                                   @readonly(! $rollEnabled)>
                                        @else
                                            <span class="ds-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($existingStudents->isNotEmpty())
                    <div class="ds-selection">
                        <span><strong>{{ __('Already in :class', ['class' => $targetClassName]) }}</strong> · {{ __('These students move to the rolls after the promoted ones.') }}</span>
                    </div>
                    <div class="ds-table-wrap">
                        <table class="ds-table ds-table--compact">
                            <thead>
                                <tr>
                                    <th data-stack-title>{{ __('Student') }}</th>
                                    <th class="ds-num">{{ __('Current Roll') }}</th>
                                    <th class="ds-num">{{ __('New Roll') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($existingStudents as $existing)
                                    @php $info = $existing['academic_info']; @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $info->student?->full_name_en ?? '—' }}</strong>
                                            <span class="ds-sub">{{ collect([$info->student?->student_cid, $info->section?->name_en, $info->group?->name_en])->filter()->implode(' · ') }}</span>
                                        </td>
                                        <td class="ds-num">{{ $info->roll ?: '—' }}</td>
                                        <td class="ds-num"><strong class="existing-roll" data-bucket="{{ $existing['bucket'] }}" data-current="{{ $info->roll ?: '—' }}">{{ $existing['new_roll'] }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="ds-pager-row d-flex justify-content-end">
                    <button type="submit" class="ds-btn ds-btn--primary" @disabled(! $targetReady)>
                        <i class="fas fa-arrow-up mr-1"></i> {{ __('Promote Selected') }}
                    </button>
                </div>
            </form>
        @elseif($sourceReady)
            <div class="ds-table__empty">{{ __('No active students found for the selected source filters.') }}</div>
        @else
            <div class="ds-table__empty">{{ __('Choose a source session and class, then load students.') }}</div>
        @endif
    </div>

    @if($sourceReady && $availableSubjects->isNotEmpty())
        @php
            $subjectChecked = fn ($subject) => !($filters['subject_settings_applied'] ?? false) || in_array((int) $subject->id, $filters['subject_ids'] ?? [], true);
        @endphp
        <div class="modal fade" id="meritSubjectSettingsModal" tabindex="-1" role="dialog" aria-labelledby="meritSubjectSettingsTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                <form method="GET" action="{{ route('students.promote') }}" class="modal-content ds-card">
                    <div class="ds-card__header">
                        <div>
                            <h2 class="ds-card__title" id="meritSubjectSettingsTitle">{{ __('Merit List Subjects') }}</h2>
                            <span class="ds-sub">{{ __('Unticked subjects are left out of totals, fails, GPA and rank.') }}</span>
                        </div>
                        <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>

                    @foreach(['source_session_id', 'source_class_id', 'target_session_id', 'target_class_id', 'student_id', 'promotion_mode', 'fail_threshold'] as $filterKey)
                        <input type="hidden" name="{{ $filterKey }}" value="{{ $filters[$filterKey] ?? '' }}">
                    @endforeach
                    <input type="hidden" name="subject_settings_applied" value="1">

                    <div class="ds-selection" style="justify-content: space-between;">
                        <span><strong id="meritSubjectCount">{{ $availableSubjects->filter($subjectChecked)->count() }}</strong> {{ __('of :total subjects selected', ['total' => $availableSubjects->count()]) }}</span>
                        <span>
                            <button type="button" class="ds-btn ds-btn--ghost ds-btn--sm" id="meritSubjectsSelectAll">{{ __('Select all') }}</button>
                            <button type="button" class="ds-btn ds-btn--ghost ds-btn--sm" id="meritSubjectsClearAll">{{ __('Clear') }}</button>
                        </span>
                    </div>

                    <div class="modal-body ds-choice-grid">
                        @foreach($availableSubjects as $subject)
                            <label class="ds-check-row">
                                <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" class="merit-subject-check" @checked($subjectChecked($subject))>
                                <span>{{ $subject->name }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="ds-card__footer d-flex justify-content-end" style="gap: var(--sp-2);">
                        <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="ds-btn ds-btn--primary">{{ __('Apply Subjects') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
(function () {
    const selectAll = document.getElementById('selectAll');
    const rowChecks = document.querySelectorAll('.row-check');
    const selectedCount = document.getElementById('selectedCount');
    const rollToggle = document.getElementById('targetRollToggle');
    const repeats = row => !!row.querySelector('.row-repeat')?.checked;

    const updateCount = () => {
        const checked = document.querySelectorAll('.row-check:checked').length;
        if (selectedCount) selectedCount.textContent = checked;
        const repeatCount = document.getElementById('repeatCount');
        if (repeatCount) {
            repeatCount.textContent = Array.from(document.querySelectorAll('.promotion-row'))
                .filter(row => row.querySelector('.row-check').checked && repeats(row)).length;
        }
        if (selectAll) {
            selectAll.checked = checked === rowChecks.length;
            selectAll.indeterminate = checked > 0 && checked < rowChecks.length;
        }
    };

    // Ticked students take rolls 1, 2, 3… (unless rolls are typed by hand); existing students follow them.
    // Repeaters stay in their own class and are numbered after its last roll.
    const updateRolls = () => {
        const last = {};
        const lastRepeat = {};
        document.querySelectorAll('.promotion-row').forEach(row => {
            const input = row.querySelector('.target-roll');
            if (!input) return;
            const bucket = row.dataset.bucket;
            const selected = row.querySelector('.row-check').checked;
            const repeating = repeats(row);
            input.readOnly = repeating || !rollToggle?.checked;
            if (repeating) {
                if (!('typed' in input.dataset)) input.dataset.typed = input.value;
                const own = row.dataset.repeatBucket;
                if (selected) lastRepeat[own] = (lastRepeat[own] ?? Number(row.dataset.repeatBase)) + 1;
                input.value = selected ? lastRepeat[own] : '';
                return;
            }
            if ('typed' in input.dataset) {
                input.value = input.dataset.typed;
                delete input.dataset.typed;
            }
            if (!rollToggle?.checked) input.value = selected ? (last[bucket] || 0) + 1 : '';
            if (selected) last[bucket] = Math.max(last[bucket] || 0, Number(input.value) || 0);
        });
        document.querySelectorAll('.existing-roll').forEach(cell => {
            const bucket = cell.dataset.bucket;
            // Nobody joining this section and group means its rolls stay as they are.
            if (!last[bucket]) {
                cell.textContent = cell.dataset.current;
                return;
            }
            last[bucket] += 1;
            cell.textContent = last[bucket];
        });
    };
    const refresh = () => {
        updateCount();
        updateRolls();
    };

    selectAll?.addEventListener('change', function () {
        rowChecks.forEach(cb => cb.checked = this.checked);
        refresh();
    });
    rowChecks.forEach(cb => cb.addEventListener('change', refresh));
    document.querySelectorAll('.row-repeat').forEach(cb => cb.addEventListener('change', refresh));
    document.getElementById('repeatFailed')?.addEventListener('click', () => {
        document.querySelectorAll('.promotion-row').forEach(row => {
            if (Number(row.dataset.failed) === 0) return;
            row.querySelector('.row-check').checked = true;
            row.querySelector('.row-repeat').checked = true;
        });
        refresh();
    });
    document.querySelectorAll('.target-roll').forEach(input => input.addEventListener('input', updateRolls));
    refresh();

    // Disabled rolls are read-only rather than disabled, so they are still submitted.
    rollToggle?.addEventListener('change', updateRolls);

    // Bound with jQuery because Select2 does not fire native change events.
    $('#promotion_mode').on('change', function () {
        $('#fail-threshold-wrap').toggleClass('d-none', this.value !== 'n_subjects_fail');
    });

    const subjectChecks = document.querySelectorAll('.merit-subject-check');
    const updateSubjectCount = () => {
        const count = document.getElementById('meritSubjectCount');
        if (count) count.textContent = document.querySelectorAll('.merit-subject-check:checked').length;
    };
    const setSubjects = checked => {
        subjectChecks.forEach(input => input.checked = checked);
        updateSubjectCount();
    };

    subjectChecks.forEach(input => input.addEventListener('change', updateSubjectCount));
    document.getElementById('meritSubjectsSelectAll')?.addEventListener('click', () => setSubjects(true));
    document.getElementById('meritSubjectsClearAll')?.addEventListener('click', () => setSubjects(false));
})();
</script>
@endsection
