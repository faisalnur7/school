@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'teacher' => __('Teacher'),
        'staff' => __('Staff'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('hr.hub') }}">{{ __('HR') }}</a> / {{ __('Departments') }}</div>
            <h1 class="ds-page-header__title">{{ __('Departments') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $search !== '' ? __('Departments (filtered)') : __('Departments') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            @if($inactiveCount > 0)
                <span class="ds-stat-chip">{{ __('Inactive') }} <strong>{{ number_format($inactiveCount) }}</strong></span>
            @endif
            <a href="{{ route('hr.departments.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add department') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Employee type') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['employee_type' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $type === $key ? 'is-active' : '' }}" @if($type === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($type !== 'all')<input type="hidden" name="employee_type" value="{{ $type }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search departments') }}" placeholder="{{ __('Search by name') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Search') }}</button>
            @if($search !== '')
                <a href="{{ route('hr.departments.index', $type !== 'all' ? ['employee_type' => $type] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Name') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th class="ds-num">{{ __('Employees') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departments as $row)
                        <tr>
                            <td style="font-weight: var(--fw-semibold); min-width: 180px;">{{ $row->name }}</td>
                            <td><span class="ds-tag">{{ ucfirst($row->employee_type) }}</span></td>
                            <td class="ds-num">
                                @if($row->employees_count > 0)
                                    <a href="{{ route('hr.employees.index', ['department_id' => $row->id]) }}">{{ number_format($row->employees_count) }}</a>
                                    @if($row->active_employees_count < $row->employees_count)
                                        <span class="ds-sub">{{ __(':n active', ['n' => number_format($row->active_employees_count)]) }}</span>
                                    @endif
                                @else
                                    <span class="ds-muted">0</span>
                                @endif
                            </td>
                            <td>
                                @if($row->status === 'active')
                                    <span class="ds-tag ds-tag--success">{{ __('Active') }}</span>
                                @else
                                    <span class="ds-tag">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('hr.departments.edit', $row) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                @if($row->employees_count === 0)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $row->name])">
                                        <x-row-actions.item action="{{ route('hr.departments.destroy', $row) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this department?') }}" confirm-action="{{ __('Delete department') }}" confirm-cancel="{{ __('Keep department') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="ds-table__empty">
                                @if($search !== '' || $type !== 'all')
                                    {{ __('No departments match these filters.') }}
                                @else
                                    {{ __('No departments yet.') }} <a href="{{ route('hr.departments.create') }}">{{ __('Add a department') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($departments->hasPages())
            <div class="ds-pager-row">{{ $departments->links() }}</div>
        @endif
    </div>
</div>
@endsection
