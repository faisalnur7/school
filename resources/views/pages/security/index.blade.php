@extends('layouts.master')

@section('contents')
@php
    $tabs = ['all' => __('All'), 'created' => __('Created'), 'updated' => __('Changed'), 'deleted' => __('Deleted')];
    $tags = ['created' => ['ds-tag--success', __('Created')], 'updated' => ['ds-tag--info', __('Changed')], 'deleted' => ['ds-tag--danger', __('Deleted')]];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('users.hub') }}">{{ __('Users') }}</a> / {{ __('Audit Trail') }}</div>
            <h1 class="ds-page-header__title">{{ __('Audit Trail') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Changed') }} <strong>{{ number_format($tabCounts['updated']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Deleted') }} <strong>{{ number_format($tabCounts['deleted']) }}</strong></span>
        </div>
    </header>

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Action') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['event' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $event === $key ? 'is-active' : '' }}" @if($event === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($event !== 'all')<input type="hidden" name="event" value="{{ $event }}">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search') }}" placeholder="{{ __('Search by record name or action') }}">
            <select name="user" class="ds-input" aria-label="{{ __('User') }}">
                <option value="">{{ __('All users') }}</option>
                @foreach($usernames as $name)
                    <option value="{{ $name }}" @selected($username === $name)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="module" class="ds-input" aria-label="{{ __('Module') }}">
                <option value="">{{ __('All modules') }}</option>
                @foreach($modules as $name)
                    <option value="{{ $name }}" @selected($module === $name)>{{ $name }}</option>
                @endforeach
            </select>
            <input type="text" name="from" value="{{ request('from') }}" class="ds-input ds-toolbar__date" datepicker datepicker-format="dd/mm/yyyy" autocomplete="off" placeholder="{{ __('From dd/mm/yyyy') }}" aria-label="{{ __('From date') }}">
            <input type="text" name="to" value="{{ request('to') }}" class="ds-input ds-toolbar__date" datepicker datepicker-format="dd/mm/yyyy" autocomplete="off" placeholder="{{ __('To dd/mm/yyyy') }}" aria-label="{{ __('To date') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)<a href="{{ route('audit-trails.index', $event === 'all' ? [] : ['event' => $event]) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Date & time') }}</th>
                        <th data-stack-title>{{ __('What happened') }}</th>
                        <th>{{ __('Module') }}</th>
                        <th>{{ __('By') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($auditTrails as $trail)
                        <tr>
                            <td class="ds-nowrap">{{ $trail->action_date?->format('d M Y') }}<span class="ds-sub">{{ \Illuminate\Support\Carbon::parse($trail->action_time)->format('h:i A') }}</span></td>
                            <td style="min-width:260px; max-width:560px">
                                @isset($tags[$trail->event])<span class="ds-tag {{ $tags[$trail->event][0] }}">{{ $tags[$trail->event][1] }}</span>@endisset
                                <span style="font-weight: var(--fw-semibold)">{{ $trail->important_description }}</span>
                            </td>
                            <td><span class="ds-tag">{{ $trail->module ?? $trail->action_name }}</span></td>
                            <td>{{ $trail->username }}@if($trail->ip_address)<span class="ds-sub">{{ $trail->ip_address }}</span>@endif</td>
                            <td class="ds-actions">
                                <a class="ds-btn ds-btn--secondary ds-btn--sm" href="{{ route('audit-trails.show', $trail) }}"><i class="fas fa-eye" aria-hidden="true"></i> {{ __('Details') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="ds-table__empty">{{ $hasFilters || $event !== 'all' ? __('No entries match these filters.') : __('No audit trail entries found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($auditTrails->hasPages())
            <div class="ds-pager-row">{{ $auditTrails->links() }}</div>
        @endif
    </div>
</div>
@endsection
