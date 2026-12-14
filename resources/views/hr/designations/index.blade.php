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
            <div class="ds-crumb"><a href="{{ route('hr.hub') }}">{{ __('HR') }}</a> / {{ __('Designations') }}</div>
            <h1 class="ds-page-header__title">{{ __('Designations') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $search !== '' ? __('Designations (filtered)') : __('Designations') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            @if($inactiveCount > 0)
                <span class="ds-stat-chip">{{ __('Inactive') }} <strong>{{ number_format($inactiveCount) }}</strong></span>
            @endif
            <a href="{{ route('hr.designations.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add designation') }}</a>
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
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search designations') }}" placeholder="{{ __('Search by name') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Search') }}</button>
            @if($search !== '')
                <a href="{{ route('hr.designations.index', $type !== 'all' ? ['employee_type' => $type] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Name') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th class="ds-num" title="{{ __('1 is the most senior') }}">{{ __('Level') }}</th>
                        <th class="ds-num">{{ __('Employees') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($designations as $row)
                        <tr>
                            <td style="font-weight: var(--fw-semibold); min-width: 180px;">{{ $row->name }}</td>
                            <td><span class="ds-tag">{{ ucfirst($row->employee_type) }}</span></td>
                            <td class="ds-num">{{ $row->hierarchy_level }}</td>
                            <td class="ds-num">
                                @if($row->employees_count > 0)
                                    <a href="{{ route('hr.employees.index', ['designation_id' => $row->id]) }}">{{ number_format($row->employees_count) }}</a>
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
                                <a href="{{ route('hr.designations.edit', $row) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $row->name])">
                                    <x-row-actions.item action="{{ route('hr.designations.toggle-status', $row) }}" method="PATCH" icon="{{ $row->status === 'active' ? 'fa-pause' : 'fa-play' }}">{{ $row->status === 'active' ? __('Make inactive') : __('Make active') }}</x-row-actions.item>
                                    @if($row->employees_count === 0)
                                        <x-row-actions.item action="{{ route('hr.designations.destroy', $row) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this designation?') }}" confirm-action="{{ __('Delete designation') }}" confirm-cancel="{{ __('Keep designation') }}">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                @if($search !== '' || $type !== 'all')
                                    {{ __('No designations match these filters.') }}
                                @else
                                    {{ __('No designations yet.') }} <a href="{{ route('hr.designations.create') }}">{{ __('Add a designation') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($designations->hasPages())
            <div class="ds-pager-row">{{ $designations->links() }}</div>
        @endif
    </div>
</div>
@endsection
