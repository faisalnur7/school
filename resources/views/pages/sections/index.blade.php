@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    @php
        $canCreate = auth()->user()?->hasPermission('create_sections');
        $canEdit = auth()->user()?->hasPermission('edit_sections');
        $canDelete = auth()->user()?->hasPermission('delete_sections');
        $hasFilters = $classId || $search !== '';
    @endphp
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Sections') }}</div>
            <h1 class="ds-page-header__title">{{ __('Sections') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Matching') : __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($tabCounts['active']) }}</strong></span>
            @if($canCreate)
                <a href="{{ route('sections.create') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add section') }}</a>
            @endif
        </div>
    </header>

    @include('hr._alerts')

    <div class="ds-card">
        @include('pages.academics._status-tabs')

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search') }}" placeholder="{{ __('Search section name') }}">
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId === $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)<a href="{{ route('sections.index', array_filter(['status' => $status === 'all' ? null : $status])) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Class') }}</th>
                        <th data-stack-title>{{ __('Section') }}</th>
                        <th>{{ __('Shift') }}</th>
                        <th>{{ __('Version') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sections as $section)
                        <tr>
                            <td><span class="ds-tag">{{ $section->schoolClass?->name_en ?? '—' }}</span></td>
                            <td>
                                <span style="font-weight: var(--fw-semibold)">{{ $section->name_en }}</span>
                                @if($section->name_bn)<span class="ds-sub">{{ $section->name_bn }}</span>@endif
                            </td>
                            <td class="{{ $section->shift ? '' : 'ds-muted' }}">{{ $section->shift?->label() ?? '—' }}</td>
                            <td class="{{ $section->version ? '' : 'ds-muted' }}">{{ $section->version?->label() ?? '—' }}</td>
                            <td>
                                @include('pages.academics._status-switch', [
                                    'route' => route('sections.toggle-status', $section->id),
                                    'switchId' => 'statusSwitch'.$section->id,
                                    'active' => (bool) $section->status,
                                    'canEdit' => $canEdit,
                                ])
                            </td>
                            <td class="ds-actions">
                                @if($canEdit)
                                    <a href="{{ route('sections.edit', $section->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                @endif
                                @if($canDelete)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $section->name_en])">
                                        <x-row-actions.item :action="route('sections.delete', $section->id)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete section “:name”?', ['name' => $section->schoolClass?->name_en . ' · ' . $section->name_en])" :confirm-action="__('Delete section')" :confirm-cancel="__('Keep section')">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="ds-table__empty">{{ $hasFilters ? __('No sections match these filters.') : ($status === 'all' ? __('No sections yet.') : __('No sections in this tab.')) }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
