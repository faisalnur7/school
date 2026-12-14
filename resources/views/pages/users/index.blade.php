@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'active' => __('Active'),
        'inactive' => __('Inactive'),
    ];
    $actor = auth()->user();
    $actorIsPlatformAdmin = $actor?->isPlatformAdmin();
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb">
                @if($actor?->hasPermission('view_users'))<a href="{{ route('users.hub') }}">{{ __('Users & Roles') }}</a>@else{{ __('Users & Roles') }}@endif
                / {{ __('Users') }}
            </div>
            <h1 class="ds-page-header__title">{{ __('Users') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Users (filtered)') : __('Users') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Super admins') }} <strong>{{ number_format($superAdmins) }}</strong></span>
            <a href="{{ route('users.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add user') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('User status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search users') }}" placeholder="{{ __('Search by name or email') }}">
            <select name="role" class="ds-input" aria-label="{{ __('Role') }}">
                <option value="">{{ __('All roles') }}</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" @selected($selectedRole === (string) $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('users.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('User') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Active') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        @php
                            $canManage = ! $user->role?->is_reserved || ($actorIsPlatformAdmin && ! $user->role->isPlatformAdmin());
                            $isSuperAdmin = $user->is_super_admin || $user->role?->isInstituteSuperAdmin();
                            $hasPhoto = $user->image && file_exists(public_path($user->image));
                        @endphp
                        <tr>
                            <td style="min-width: 220px;">
                                <div class="ds-person">
                                    <span class="ds-avatar">@if($hasPhoto)<img src="{{ asset($user->image) }}" alt="">@else{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}@endif</span>
                                    <span>
                                        @if($canManage)
                                            <a href="{{ route('users.edit', $user->id) }}" class="ds-person__name">{{ $user->name }}</a>
                                        @else
                                            <span class="ds-person__name">{{ $user->name }}</span>
                                        @endif
                                        <span class="ds-sub">{{ $user->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                @if($user->role)
                                    <span class="ds-tag">{{ $user->role->name }}</span>
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                                @if($user->is_super_admin)
                                    <span class="ds-tag ds-tag--danger">{{ __('Super Admin') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($canManage)
                                    <form action="{{ route('users.toggle-status', $user->id) }}" method="POST" class="mb-0">
                                        @csrf
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="userStatusSwitch{{ $user->id }}" onchange="this.form.submit()" @checked($user->is_active)>
                                            <label class="custom-control-label" for="userStatusSwitch{{ $user->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                        </div>
                                    </form>
                                @else
                                    <span class="ds-tag {{ $user->is_active ? 'ds-tag--success' : '' }}">{{ $user->is_active ? __('Active') : __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                @if($canManage)
                                    <a href="{{ route('users.edit', $user->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                @endif
                                <x-row-actions :label="__('More actions for :name', ['name' => $user->name])">
                                    @if($actor?->is_super_admin && ! $isSuperAdmin && $canManage)
                                        <x-row-actions.item :action="route('users.make-super-admin', $user->id)" icon="fa-user-shield"
                                            :confirm="__('Make :name a Super Admin?', ['name' => $user->name])"
                                            :confirm-action="__('Make Super Admin')" :confirm-cancel="__('Cancel')" confirm-tone="primary">{{ __('Make Super Admin') }}</x-row-actions.item>
                                    @endif
                                    @if($actorIsPlatformAdmin && $isSuperAdmin && $canManage)
                                        <x-row-actions.item :action="route('users.revoke-super-admin', $user->id)" icon="fa-user-slash" danger
                                            :confirm="__('Withdraw Super Admin from :name?', ['name' => $user->name])"
                                            :confirm-action="__('Withdraw Super Admin')" :confirm-cancel="__('Keep Super Admin')">{{ __('Withdraw Super Admin') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No users match these filters.') }}
                                @else
                                    {{ __('No users yet.') }} <a href="{{ route('users.create') }}">{{ __('Add a user') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="ds-pager-row">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection
