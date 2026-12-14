@extends('layouts.master')

@section('contents')
{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    @if(session('success'))
        <div class="ds-alert-inline" role="status" style="margin-bottom: var(--sp-3); background: var(--c-success-soft); color: var(--c-success);">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="ds-alert-inline" role="alert" style="margin-bottom: var(--sp-3);">
            @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Correction') }}</div>
            <h1 class="ds-page-header__title">{{ __('Mid-Year Correction') }}</h1>
        </div>
        @if($students->isNotEmpty())
            <div class="ds-stat-chips"><span class="ds-stat-chip">{{ __('Students') }} <strong>{{ number_format($students->count()) }}</strong></span></div>
        @endif
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('students.correction') }}" class="ds-toolbar">
            <select id="lifecycle-correction-academic-session-id" name="academic_session_id" class="ds-input" aria-label="{{ __('Session') }}">
                <option value="">{{ __('Select Session') }}</option>
                @foreach($sessions as $s)
                    <option value="{{ $s->id }}" @selected(request('academic_session_id') == $s->id)>{{ $s->name_en }}</option>
                @endforeach
            </select>
            <select id="lifecycle-correction-school-class-id" name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('Select Class') }}</option>
                @foreach($classes as $c)
                    <option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>{{ $c->name_en }}</option>
                @endforeach
            </select>
            <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-search mr-1" aria-hidden="true"></i> {{ __('Load Students') }}</button>
            @if($students->isNotEmpty())
                <input type="search" id="correctionQuickFind" class="ds-input ds-toolbar__grow" aria-label="{{ __('Find in this list') }}" placeholder="{{ __('Find in this list: name, ID or roll') }}">
            @endif
            <span class="ds-toolbar__note">{{ __('Changes class, section, group or roll within the same session.') }}</span>
        </form>

        @forelse($students as $rec)
            <div class="correction-item" data-find="{{ mb_strtolower($rec->student->full_name_en . ' ' . $rec->student->student_cid . ' ' . $rec->roll) }}" style="border-bottom: 1px solid var(--c-border);">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: var(--sp-3); padding: 7px var(--sp-3);">
                    <div class="ds-person">
                        <span class="ds-avatar">{{ mb_strtoupper(mb_substr($rec->student->full_name_en, 0, 1)) }}</span>
                        <span><span class="ds-person__name">{{ $rec->student->full_name_en }}</span><span class="ds-sub">{{ $rec->student->student_cid }}</span></span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: var(--sp-3);">
                        <span class="ds-muted" style="font-size: var(--fs-sm);">{{ __('Roll') }} <strong>{{ $rec->roll ?: '—' }}</strong> · {{ $rec->section->name_en ?? '—' }}{{ $rec->group ? ' · ' . $rec->group->name_en : '' }}</span>
                        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" aria-controls="edit-{{ $rec->id }}" onclick="toggleEdit({{ $rec->id }})"><i class="fas fa-pen mr-1" aria-hidden="true"></i> {{ __('Edit') }}</button>
                    </div>
                </div>
                <div id="edit-{{ $rec->id }}" class="d-none ds-section" style="background: var(--c-surface-muted);">
                    <form method="POST" action="{{ route('students.correction.update', $rec->id) }}" class="correction-form">
                        @csrf
                        <div class="ds-form-grid">
                            <div class="ds-field">
                                <label class="ds-field__label">{{ __('Class') }}</label>
                                <select name="school_class_id" class="ds-input correction-class" required>
                                    @foreach($classes as $c)
                                        <option value="{{ $c->id }}" @selected($c->id == $rec->school_class_id)>{{ $c->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ds-field">
                                <label class="ds-field__label">{{ __('Section') }}</label>
                                <select name="section_id" class="ds-input correction-section" required>
                                    @foreach($sections as $s)
                                        @if($s->school_class_id == $rec->school_class_id || $s->id == $rec->section_id)
                                            <option value="{{ $s->id }}" @selected($s->id == $rec->section_id)>{{ $s->name_en }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="ds-field">
                                <label class="ds-field__label">{{ __('Group') }}</label>
                                <select name="group_id" class="ds-input">
                                    <option value="">{{ __('Common') }}</option>
                                    @foreach($groups as $g)
                                        <option value="{{ $g->id }}" @selected($g->id == $rec->group_id)>{{ $g->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ds-field">
                                <label class="ds-field__label">{{ __('Roll') }}</label>
                                <input type="text" name="roll" value="{{ $rec->roll }}" class="ds-input">
                            </div>
                        </div>
                        <div class="d-flex justify-content-end" style="gap: var(--sp-2); margin-top: var(--sp-3);">
                            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" onclick="toggleEdit({{ $rec->id }})">{{ __('Cancel') }}</button>
                            <button type="submit" class="ds-btn ds-btn--primary ds-btn--sm">{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="ds-table__empty">
                {{ request()->hasAny(['academic_session_id', 'school_class_id']) ? __('No students found for the selected filters.') : __('Choose a session and class, then load students.') }}
            </div>
        @endforelse
    </div>
</div>
@endsection

@section('scripts')
<script>
function toggleEdit(id) {
    document.getElementById('edit-' + id).classList.toggle('d-none');
}

(function () {
    const find = document.getElementById('correctionQuickFind');
    find?.addEventListener('input', () => {
        const term = find.value.trim().toLowerCase();
        document.querySelectorAll('.correction-item').forEach(item => item.classList.toggle('d-none', !item.dataset.find.includes(term)));
    });

    // Sections belong to one class, so offer only the chosen class's sections.
    const sections = @json($students->isNotEmpty() ? $sections->map(fn ($s) => ['id' => $s->id, 'class' => $s->school_class_id, 'name' => $s->name_en])->values() : []);
    $(document).on('change', '.correction-class', function () {
        const section = $(this).closest('form').find('.correction-section');
        const options = sections.filter(s => s.class == this.value).map(s => new Option(s.name, s.id));
        section.empty().append(options).trigger('change');
    });
})();
</script>
@endsection
