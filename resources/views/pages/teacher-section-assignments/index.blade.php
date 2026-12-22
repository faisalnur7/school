@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Teacher assignments') }}</div>
            <h1 class="ds-page-header__title">{{ __('Assign teachers to sections') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Matching') : __('Assignments') }} <strong>{{ number_format($counts['assignments']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Teachers') }} <strong>{{ number_format($counts['teachers']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Sections') }} <strong>{{ number_format($counts['sections']) }}</strong></span>
        </div>
    </header>

    @include('hr._alerts')

    <div class="ds-card">
        {{-- Assign: one row. A teacher has one section per session, so assigning again moves them. --}}
        <form method="POST" action="{{ route('teacher-section-assignments.store') }}" class="ds-toolbar" id="assignForm">
            @csrf
            <select name="user_id" class="ds-input" aria-label="{{ __('Teacher') }}" required>
                <option value="">{{ __('Select teacher') }}</option>
                @foreach($teachers as $t)
                    <option value="{{ $t->id }}" @selected(old('user_id') == $t->id)>{{ $t->name }}@if($t->email) ({{ $t->email }})@endif</option>
                @endforeach
            </select>
            <select name="session_id" class="ds-input" aria-label="{{ __('Session') }}" required>
                <option value="">{{ __('Select session') }}</option>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected((old('session_id') ?? $currentSessionId) == $session->id)>{{ $session->name_en }}</option>
                @endforeach
            </select>
            <select name="class_id" id="classSelect" class="ds-input" aria-label="{{ __('Class') }}" required>
                <option value="">{{ __('Select class') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <select name="section_id" id="sectionSelect" class="ds-input" aria-label="{{ __('Section') }}" required>
                <option value="">{{ __('Select section') }}</option>
            </select>
            <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-check" aria-hidden="true"></i>{{ __('Assign') }}</button>
            <span class="ds-toolbar__note">{{ __('One section per teacher in a session: assigning again moves them.') }}</span>
        </form>

        <form method="GET" class="ds-toolbar" role="search">
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search') }}" placeholder="{{ __('Search teacher name or email') }}">
            <select name="session_id" class="ds-input" aria-label="{{ __('Session') }}">
                <option value="" @selected($sessionFilter === '')>{{ __('All sessions') }}</option>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected((string) $sessionFilter === (string) $session->id)>{{ $session->name_en }}</option>
                @endforeach
            </select>
            <select name="class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId === $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--secondary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)<a href="{{ route('teacher-section-assignments.index') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Teacher') }}</th>
                        <th>{{ __('Class') }}</th>
                        <th>{{ __('Section') }}</th>
                        <th>{{ __('Session') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $a)
                        @php $name = $a->user?->name ?? 'User#'.$a->user_id; @endphp
                        <tr>
                            <td>
                                <div class="ds-person">
                                    <span class="ds-avatar">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                                    <div>
                                        <span class="ds-person__name">{{ $name }}</span>
                                        @if($a->user?->email)<span class="ds-sub">{{ $a->user->email }}</span>@endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="ds-tag">{{ $a->schoolClass?->name_en ?? 'Class#'.$a->class_id }}</span></td>
                            <td>
                                <span style="font-weight: var(--fw-semibold)">{{ $a->section?->name_en ?? 'Section#'.$a->section_id }}</span>
                                @if($a->section?->name_bn)<span class="ds-sub">{{ $a->section->name_bn }}</span>@endif
                            </td>
                            <td>{{ $a->session?->name_en ?? 'Session#'.$a->session_id }}</td>
                            <td class="ds-actions">
                                <x-row-actions :label="__('Actions for :name', ['name' => $name])">
                                    <x-row-actions.item :action="route('teacher-section-assignments.destroy', $a)" method="DELETE" icon="fa-trash" danger
                                        :confirm="__('Remove this assignment?')" :confirm-action="__('Remove assignment')" :confirm-cancel="__('Keep assignment')">{{ __('Remove') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="ds-table__empty">{{ $hasFilters ? __('No assignments match these filters.') : __('No assignments yet. Pick a teacher and a section above.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($assignments->hasPages())
            <div class="ds-pager-row">{{ $assignments->links() }}</div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        const $section = $('#sectionSelect');
        const placeholder = '<option value="">' + @json(__('Select section')) + '</option>';
        const oldSection = @json((string) old('section_id'));

        function loadSections(classId, selected) {
            $section.html(placeholder);
            if (window.refreshSelect2) window.refreshSelect2($section);
            if (!classId) return;

            $.getJSON(@json(route('load_section_groups')), { school_class_id: classId })
                .done(function (data) {
                    ((data && Array.isArray(data.sections)) ? data.sections : []).forEach(function (s) {
                        $section.append($('<option>').val(s.id).text(s.name_en));
                    });
                    if (selected) $section.val(selected);
                    if (window.refreshSelect2) window.refreshSelect2($section);
                })
                .fail(function () {
                    $section.html(placeholder);
                    if (window.refreshSelect2) window.refreshSelect2($section);
                });
        }

        $('#classSelect').on('change', function () { loadSections($(this).val(), null); });
        // The form came back with an error: bring the section list back with the old choice.
        if ($('#classSelect').val()) loadSections($('#classSelect').val(), oldSection);
    });
</script>
@endsection
