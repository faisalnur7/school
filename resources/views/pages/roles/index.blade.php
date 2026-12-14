@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb">
                @if(auth()->user()?->hasPermission('view_users'))<a href="{{ route('users.hub') }}">{{ __('Users & Roles') }}</a>@else{{ __('Users & Roles') }}@endif
                / {{ __('Roles') }}
            </div>
            <h1 class="ds-page-header__title">{{ __('Roles') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $search !== '' ? __('Roles (filtered)') : __('Roles') }} <strong>{{ number_format($roles->total()) }}</strong></span>
            <a href="{{ route('roles.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add role') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <form method="GET" class="ds-toolbar" role="search">
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search roles') }}" placeholder="{{ __('Search by name or description') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($search !== '')
                <a href="{{ route('roles.index') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Role') }}</th>
                        <th class="ds-num">{{ __('Permissions') }}</th>
                        <th class="ds-num">{{ __('Users') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td style="min-width: 220px; max-width: 460px;">
                                <span style="font-weight: var(--fw-semibold)">{{ $role->name }}</span>
                                @if($role->description)<span class="ds-sub">{{ \Illuminate\Support\Str::limit($role->description, 100) }}</span>@endif
                            </td>
                            <td class="ds-num">{{ number_format($role->permissions_count) }}</td>
                            <td class="ds-num">{{ number_format($role->users_count) }}</td>
                            <td class="ds-actions">
                                <a href="{{ route('roles.edit', $role->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $role->name])">
                                    @if(auth()->user()?->hasPermission('view_users'))
                                        <x-row-actions.item :href="route('users.index', ['role' => $role->id])" icon="fa-users">{{ __('View users') }}</x-row-actions.item>
                                    @endif
                                    @if($role->name !== 'Super Admin')
                                        <x-row-actions.item :action="route('roles.destroy', $role->id)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete this role?')" :confirm-action="__('Delete role')" :confirm-cancel="__('Keep role')">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="ds-table__empty">
                                @if($search !== '')
                                    {{ __('No roles match this search.') }}
                                @else
                                    {{ __('No roles yet.') }} <a href="{{ route('roles.create') }}">{{ __('Add a role') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($roles->hasPages())
            <div class="ds-pager-row">{{ $roles->links() }}</div>
        @endif
    </div>
</div>
@endsection
