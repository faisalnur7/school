@php
    $hasFilters = request()->hasAny(['search', 'school_class_id', 'group_id', 'type', 'is_active']);
@endphp
<form method="GET" action="{{ route('subjects.index') }}" class="ds-toolbar subject-filter-form" role="search">
    <input type="hidden" name="view" value="{{ request('view', 'classwise') }}">
    <input type="search" name="search" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search') }}" placeholder="{{ __('Search name or code') }}" value="{{ request('search') }}">
    <select name="school_class_id" id="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
        <option value="">{{ __('All classes') }}</option>
        @foreach ($classes as $classId => $class)
            @php
                $optionValue = is_object($class) ? $class->id : $classId;
                $optionLabel = is_object($class)
                    ? ($class->name ?? $class->name_en ?? $class->title ?? $class->class_name ?? 'Unnamed Class')
                    : $class;
            @endphp
            <option value="{{ $optionValue }}" @selected((string) request('school_class_id') === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    <select name="group_id" id="group_id" class="ds-input" aria-label="{{ __('Group') }}">
        <option value="">{{ __('All groups') }}</option>
        @foreach ($groups as $groupId => $group)
            @php
                $groupOptionValue = is_object($group) ? $group->id : $groupId;
                $groupOptionLabel = is_object($group)
                    ? ($group->name ?? $group->name_en ?? $group->title ?? 'Unnamed Group')
                    : $group;
            @endphp
            <option value="{{ $groupOptionValue }}" @selected((string) request('group_id') === (string) $groupOptionValue)>{{ $groupOptionLabel }}</option>
        @endforeach
    </select>
    <select name="type" class="ds-input" aria-label="{{ __('Type') }}">
        <option value="">{{ __('All types') }}</option>
        <option value="mandatory" @selected(request('type') == 'mandatory')>{{ __('Mandatory') }}</option>
        <option value="optional" @selected(request('type') == 'optional')>{{ __('Optional') }}</option>
    </select>
    <select name="is_active" class="ds-input" aria-label="{{ __('Status') }}">
        <option value="">{{ __('All status') }}</option>
        <option value="1" @selected(request('is_active') == '1')>{{ __('Active') }}</option>
        <option value="0" @selected(request('is_active') == '0')>{{ __('Inactive') }}</option>
    </select>
    <button type="submit" class="ds-btn ds-btn--primary">{{ __('Filter') }}</button>
    @if($hasFilters)<a href="{{ route('subjects.index', ['view' => request('view', 'classwise')]) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
</form>
