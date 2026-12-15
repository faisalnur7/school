@php
    $isUpdate = (bool) $attendance;
    $action = $isUpdate ? route('attendance.update', $attendance) : route('attendance.store');
    $presentCount = $students->filter(fn ($info) => ($statusByStudentId[$info->student->id] ?? 'present') === 'present')->count();
@endphp

@if($students->isEmpty())
    <div class="ds-att__note">{{ __('No students matched the selected session, class and section.') }}</div>
@else
    <form method="POST" action="{{ $action }}">
        @csrf
        @if($isUpdate)
            @method('PATCH')
        @endif

        <input type="hidden" name="session_id" value="{{ $sessionId }}">
        <input type="hidden" name="class_id" value="{{ $classId }}">
        <input type="hidden" name="section_id" value="{{ $sectionId }}">
        <input type="hidden" name="date" value="{{ $date }}">

        <div class="ds-att__list">
            <div class="ds-att__row ds-att__row--head" aria-hidden="true">
                <span></span>
                <span>{{ __('Roll') }}</span>
                <span>{{ __('CID') }}</span>
                <span>{{ __('Name') }}</span>
            </div>
            @foreach($students as $info)
                @php
                    $student = $info->student;
                    $checked = ($statusByStudentId[$student->id] ?? 'present') === 'present';
                @endphp
                <label class="ds-att__row ds-att__student">
                    <input type="hidden" name="student_ids[]" value="{{ $student->id }}">
                    <input type="checkbox" name="present_ids[]" value="{{ $student->id }}" @checked($checked)>
                    <span class="ds-att__roll">{{ $info->roll ?? '—' }}</span>
                    <span class="ds-att__cid">{{ $student->student_cid ?? '—' }}</span>
                    <span class="ds-att__who">
                        <span class="ds-att__name">{{ $student->full_name_en }}</span>
                        @if($student->full_name_bn)
                            <span class="ds-att__bn">{{ $student->full_name_bn }}</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>

        <div class="ds-att__bar">
            <label class="ds-att__all">
                <input type="checkbox" id="attendanceSelectAll">
                {{ __('All present') }}
            </label>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Present') }} <strong id="attPresentCount">{{ $presentCount }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Absent') }} <strong id="attAbsentCount">{{ $students->count() - $presentCount }}</strong></span>
            <span class="ds-muted ds-att__hint">{{ __('Tap a student to mark absent.') }}</span>
            @if($isUpdate)
                <span class="ds-tag ds-tag--info">{{ __('Already saved') }}</span>
            @endif
            <button type="submit" class="ds-btn ds-btn--primary ds-att__save">{{ $isUpdate ? __('Update') : __('Save') }}</button>
        </div>
    </form>
@endif
