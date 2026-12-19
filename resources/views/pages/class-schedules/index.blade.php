@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $kinds = ['teaching' => __('Class Period'), 'assembly' => __('Assembly'), 'tiffin' => __('Tiffin Time'), 'prayer' => __('Prayer Time')];
    $tabs = ['all' => __('All'), 'active' => __('Active'), 'inactive' => __('Inactive')];
    $hasFilters = $search !== '' || $kind !== null;
    $user = auth()->user();
@endphp

<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Time Schedule') }}</div>
            <h1 class="ds-page-header__title">{{ __('Time Schedule') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Time slots (filtered)') : __('Time slots') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            @if($user?->hasPermission('create_routines'))
                <a href="{{ route('class-schedules.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add schedule') }}</a>
            @endif
        </div>
    </header>

    <x-flash />
    @if($errors->any())
        <div class="alert alert-danger" role="alert" style="margin-bottom: var(--sp-3);">{{ $errors->first() }}</div>
    @endif

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search schedules') }}" placeholder="{{ __('Search by schedule name') }}">
            <select name="kind" class="ds-input" aria-label="{{ __('Type') }}">
                <option value="">{{ __('All types') }}</option>
                @foreach($kinds as $value => $label)
                    <option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('class-schedules.index', $status === 'all' ? [] : ['status' => $status]) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Schedule') }}</th>
                        <th>{{ __('Time') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-num">{{ __('Routines') }}</th>
                        <th class="ds-num">{{ __('Order') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $schedule)
                        @php
                            $canEdit = $user?->hasPermission('edit_routines');
                            $canDelete = $user?->hasPermission('delete_routines') && $schedule->routines_count === 0;
                            $minutes = intdiv(strtotime($schedule->end_time) - strtotime($schedule->start_time), 60);
                        @endphp
                        <tr>
                            <td style="min-width: 180px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $schedule->name }}</span>
                                <span class="ds-sub">{{ $kinds[$schedule->kind] ?? ucfirst($schedule->kind) }}</span>
                            </td>
                            <td class="ds-nowrap" style="font-variant-numeric: tabular-nums;">
                                {{ $schedule->formatted_start_time }} – {{ $schedule->formatted_end_time }}
                                <span class="ds-sub">{{ __(':count min', ['count' => $minutes]) }}</span>
                            </td>
                            <td><span class="ds-tag {{ $schedule->is_active ? 'ds-tag--success' : '' }}">{{ $schedule->is_active ? __('Active') : __('Inactive') }}</span></td>
                            <td class="ds-num {{ $schedule->routines_count > 0 ? '' : 'ds-muted' }}">{{ number_format($schedule->routines_count) }}</td>
                            <td class="ds-num">{{ $schedule->sort_order }}</td>
                            <td class="ds-actions">
                                @if($canEdit)
                                    <a href="{{ route('class-schedules.edit', $schedule->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                @endif
                                @if($canDelete)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $schedule->name])">
                                        <x-row-actions.item :action="route('class-schedules.delete', $schedule->id)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete this schedule?')" :confirm-action="__('Delete schedule')" :confirm-cancel="__('Keep schedule')">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                {{ $hasFilters || $status !== 'all' ? __('No time slots match these filters.') : __('No time slots yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($schedules->hasPages())
            <div class="ds-pager-row">{{ $schedules->links() }}</div>
        @endif
    </div>
</div>
@endsection
