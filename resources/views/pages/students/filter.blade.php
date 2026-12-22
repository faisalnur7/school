{{-- Search and filters. The whole form is one GET form; the status tab is kept as a hidden field. --}}
@php
    $statusTab = request('status') === '0' ? 'inactive' : 'active';
    $filterKeys = ['search', 'school_class_id', 'section_id', 'group_id', 'phone', 'gender', 'religion', 'shift_id', 'version_id', 'is_ethnic_minority', 'disable', 'is_repeater', 'present_division_id', 'present_district_id', 'present_police_station_id', 'present_post_office_id'];
    $hasFilters = collect(request()->only($filterKeys))->contains(fn ($value) => $value !== null && $value !== '');
@endphp

<form action="{{ route('students.index') }}" method="GET" role="search" class="students-filter-form">
    @if($statusTab === 'inactive')<input type="hidden" name="status" value="0">@endif

    <div class="ds-toolbar ds-toolbar--one-row">
        <input type="search" name="search" value="{{ request('search') }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search students') }}" placeholder="{{ __('Search by name, roll, CID, phone number, birth certificate…') }}">

        <select name="academic_session_id" aria-label="{{ __('Academic session') }}" class="ds-input">
            {{-- Opens on the current session; "all" is kept in the URL so paging keeps it. --}}
            <option value="all" {{ empty($sessionFilterId) ? 'selected' : '' }}>{{ __('All Sessions') }}</option>
            @foreach ($academicSessions as $session)
                <option value="{{ $session->id }}" {{ (int) ($sessionFilterId ?? 0) === (int) $session->id ? 'selected' : '' }}>{{ __('Session') }} {{ $session->name_en }}</option>
            @endforeach
        </select>

        <select name="school_class_id" id="classSelect" aria-label="{{ __('Class') }}" class="ds-input">
            <option value="">{{ __('All Classes') }}</option>
            @foreach ($classes as $class)
                <option value="{{ $class->id }}" {{ request('school_class_id') == $class->id ? 'selected' : '' }}>{{ $class->name_en }}</option>
            @endforeach
        </select>

        <select name="section_id" id="sectionSelect" aria-label="{{ __('Section') }}" class="ds-input">
            <option value="">{{ __('All Sections') }}</option>
            @foreach ($sections as $section)
                <option value="{{ $section->id }}" {{ request('section_id') == $section->id ? 'selected' : '' }}>{{ $section->name_en }}</option>
            @endforeach
        </select>

        <select name="group_id" id="groupSelect" class="ds-input" aria-label="{{ __('Group') }}">
            <option value="">{{ __('All Groups') }}</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>{{ $group->name_en }}</option>
            @endforeach
        </select>

        <select name="gender" id="students-gender-filter" class="ds-input" aria-label="{{ __('Gender') }}">
            <option value="">{{ __('All Genders') }}</option>
            @foreach (\App\Models\Student::GENDERS as $key => $value)
                <option value="{{ $key }}" {{ request('gender') == $key ? 'selected' : '' }}>{{ $value }}</option>
            @endforeach
        </select>

        <select name="religion" id="students-religion-filter" class="ds-input" aria-label="{{ __('Religion') }}">
            <option value="">{{ __('All Religions') }}</option>
            @foreach (\App\Models\Student::RELIGIONS as $key => $value)
                <option value="{{ $key }}" @selected((string) request('religion') === (string) $key)>{{ __($value) }}</option>
            @endforeach
        </select>

        <select name="per_page" aria-label="{{ __('Rows per page') }}" class="ds-input" onchange="this.form.submit()">
            @foreach ([10, 20, 30, 40, 50] as $size)
                <option value="{{ $size }}" {{ (int) $perPage === $size ? 'selected' : '' }}>{{ __(':count / page', ['count' => $size]) }}</option>
            @endforeach
        </select>

        <button type="submit" class="ds-btn ds-btn--primary">{{ __('Filter') }}</button>
        @if($hasFilters)<a href="{{ route('students.index', array_filter(['status' => $statusTab === 'inactive' ? 0 : null], fn ($v) => $v !== null)) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
    </div>

</form>
