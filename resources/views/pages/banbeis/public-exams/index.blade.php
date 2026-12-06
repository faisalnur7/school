@extends('layouts.master')

@section('contents')
@php
    use App\Models\PublicExamCandidate;
    $bn = app()->getLocale() === 'bn';
    $registered = $candidates->where('is_registered', true)->count();
    $appeared = $candidates->where('has_appeared', true)->count();
    $passed = $candidates->where('result_status', 'passed')->count();
    $results = ['passed' => __('Passed'), 'failed' => __('Failed'), 'absent' => __('Absent')];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('BANBEIS') }}</div>
            <h1 class="ds-page-header__title">{{ __('Public Exam Candidates') }}</h1>
        </div>
        @if($class)
            <div class="ds-stat-chips">
                <span class="ds-stat-chip">{{ __('Students') }} <strong>{{ number_format($enrolments->count()) }}</strong></span>
                <span class="ds-stat-chip">{{ __('Registered') }} <strong>{{ number_format($registered) }}</strong></span>
                <span class="ds-stat-chip">{{ __('Appeared') }} <strong>{{ number_format($appeared) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--success">{{ __('Passed') }} <strong>{{ number_format($passed) }}</strong></span>
            </div>
        @endif
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('banbeis.public-exams.index') }}" class="ds-toolbar">
            <select name="academic_session_id" class="ds-input" aria-label="{{ __('Session') }}">
                @foreach($sessions as $s)
                    <option value="{{ $s->id }}" @selected($session && $session->id === $s->id)>{{ __('Session') }} {{ $s->name_en }}</option>
                @endforeach
            </select>
            <select name="exam" class="ds-input" aria-label="{{ __('Exam') }}">
                @foreach(PublicExamCandidate::EXAMS as $option)
                    <option value="{{ $option }}" @selected($exam === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('Choose a class') }}</option>
                @foreach($classes as $c)
                    <option value="{{ $c->id }}" @selected($class && $class->id === $c->id)>{{ $bn && $c->name_bn ? $c->name_bn : $c->name_en }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Load students') }}</button>
            @if(session('success'))<span class="ds-toolbar__note">{{ session('success') }}</span>@endif
        </form>

        @if($errors->any())
            <div class="ds-toolbar" role="alert" style="color: var(--c-danger);">{{ __('Some rows could not be saved. Check the highlighted results.') }} {{ $errors->first('rows') }}</div>
        @endif

        @if(! $class)
            <div class="ds-table__empty">{{ __('Choose the session, exam and class to load its students.') }}</div>
        @else
            <form method="POST" action="{{ route('banbeis.public-exams.save') }}" id="public-exam-form">
                @csrf
                <input type="hidden" name="academic_session_id" value="{{ $session->id }}">
                <input type="hidden" name="exam" value="{{ $exam }}">
                <input type="hidden" name="school_class_id" value="{{ $class->id }}">

                <div class="ds-table-wrap">
                    <table class="ds-table ds-table--compact" data-no-stack>
                        <thead>
                            <tr>
                                <th data-stack-title>{{ __('Student') }}</th>
                                <th>{{ __('Section · Roll') }}</th>
                                <th>{{ __('Group') }}</th>
                                <th class="ds-check">{{ __('Registered') }}</th>
                                <th>{{ __('Registration no.') }}</th>
                                <th>{{ __('Exam roll') }}</th>
                                <th class="ds-check">{{ __('Appeared') }}</th>
                                <th>{{ __('Result') }}</th>
                                <th>{{ __('GPA') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($enrolments as $e)
                                @php
                                    $id = $e->student_id;
                                    $c = $candidates->get($id);
                                    $old = fn ($field, $default = null) => old("rows.{$id}.{$field}", $default);
                                    $error = $errors->first("rows.{$id}.result_status");
                                @endphp
                                <tr data-row @if($error) style="background: var(--c-danger-soft);" @endif>
                                    <td>
                                        <span style="font-weight: var(--fw-semibold);">{{ $bn && $e->student?->full_name_bn ? $e->student->full_name_bn : $e->student?->full_name_en }}</span>
                                        <span class="ds-sub">
                                            {{ $e->student?->student_cid }}
                                            @if($e->academic_status !== 'active')
                                                <span class="ds-tag ds-tag--warning">{{ __('Left the school') }}</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="ds-nowrap">{{ $e->section ? ($bn && $e->section->name_bn ? $e->section->name_bn : $e->section->name_en) : '—' }} · {{ $e->roll ?: '—' }}</td>
                                    <td>{{ $e->group ? ($bn && $e->group->name_bn ? $e->group->name_bn : $e->group->name_en) : '—' }}</td>
                                    <td class="ds-check">
                                        <input type="hidden" name="rows[{{ $id }}][is_registered]" value="0">
                                        <input type="checkbox" name="rows[{{ $id }}][is_registered]" value="1" data-registered aria-label="{{ __('Registered') }}" @checked($old('is_registered', $c?->is_registered))>
                                    </td>
                                    <td><input type="text" name="rows[{{ $id }}][registration_no]" class="ds-input" style="min-width: 120px;" maxlength="50" aria-label="{{ __('Registration no.') }}" value="{{ $old('registration_no', $c?->registration_no) }}"></td>
                                    <td><input type="text" name="rows[{{ $id }}][exam_roll]" class="ds-input" style="min-width: 100px;" maxlength="50" aria-label="{{ __('Exam roll') }}" value="{{ $old('exam_roll', $c?->exam_roll) }}"></td>
                                    <td class="ds-check">
                                        <input type="hidden" name="rows[{{ $id }}][has_appeared]" value="0">
                                        <input type="checkbox" name="rows[{{ $id }}][has_appeared]" value="1" data-appeared aria-label="{{ __('Appeared') }}" @checked($old('has_appeared', $c?->has_appeared))>
                                    </td>
                                    <td>
                                        <select name="rows[{{ $id }}][result_status]" class="ds-input no-select2" data-result aria-label="{{ __('Result') }}" style="min-width: 110px;">
                                            <option value="">—</option>
                                            @foreach($results as $value => $label)
                                                <option value="{{ $value }}" @selected($old('result_status', $c?->result_status) === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @if($error)<span class="ds-sub" style="color: var(--c-danger);">{{ $error }}</span>@endif
                                    </td>
                                    <td><input type="number" name="rows[{{ $id }}][gpa]" class="ds-input" style="width: 80px;" min="0" max="5" step="0.01" aria-label="{{ __('GPA') }}" value="{{ $old('gpa', $c?->gpa) }}"></td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="ds-table__empty">{{ __('No active students in this class.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($enrolments->isNotEmpty())
                    <div class="ds-pager-row" style="justify-content: space-between; flex-wrap: wrap; gap: var(--sp-2);">
                        <span class="ds-muted" style="font-size: var(--fs-sm);">{{ __('Passed needs Appeared. A student who did not appear can only be Absent or have no result. GPA is kept for passed students.') }}</span>
                        <span style="display: inline-flex; gap: var(--sp-2);">
                            <button type="button" class="ds-btn ds-btn--secondary" data-mark-all>{{ __('Mark all registered') }}</button>
                            <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-save" aria-hidden="true"></i>{{ __('Save') }}</button>
                        </span>
                    </div>
                @endif
            </form>
        @endif
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('public-exam-form');
        if (!form) return;
        var markAll = form.querySelector('[data-mark-all]');
        if (markAll) markAll.addEventListener('click', function () {
            form.querySelectorAll('[data-registered]').forEach(function (box) { box.checked = true; });
        });
        // Keep each row consistent while typing: a result of passed/failed means the student appeared;
        // unticking Appeared clears a passed/failed result.
        form.querySelectorAll('[data-row]').forEach(function (row) {
            var appeared = row.querySelector('[data-appeared]');
            var result = row.querySelector('[data-result]');
            result.addEventListener('change', function () {
                if (result.value === 'passed' || result.value === 'failed') appeared.checked = true;
                if (result.value === 'absent') appeared.checked = false;
            });
            appeared.addEventListener('change', function () {
                if (!appeared.checked && (result.value === 'passed' || result.value === 'failed')) result.value = '';
            });
        });
    })();
</script>
@endsection
