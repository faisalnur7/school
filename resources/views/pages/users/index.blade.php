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
    $canEditRoles = $actor?->hasPermission('edit_users');
    // The same roles the edit form offers.
    $bulkRoles = $roles->filter(fn ($role) => ! $role->is_reserved || ($actorIsPlatformAdmin && $role->isInstituteSuperAdmin()));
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
            @if($withoutRole > 0)
                <a href="{{ route('users.index', ['role' => 'none']) }}" class="ds-stat-chip ds-stat-chip--warning">{{ __('No role') }} <strong>{{ number_format($withoutRole) }}</strong></a>
            @endif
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
                <option value="none" @selected($selectedRole === 'none')>{{ __('No role') }}</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" @selected($selectedRole === (string) $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('users.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        @if($canEditRoles)
            <form id="bulkRoleForm" method="POST" action="{{ route('users.bulk-role') }}" class="ds-selection" data-bulk-role
                  data-confirm="" data-confirm-text="{{ __('They will get everything that role allows.') }}"
                  data-confirm-action="{{ __('Change role') }}" data-confirm-cancel="{{ __('Cancel') }}" data-confirm-tone="primary"
                  data-none="{{ __('Tick users to change their role') }}" data-some="{{ __(':count selected') }}"
                  data-question="{{ __('Change the role to :role (:count selected)?') }}">
                @csrf
                <span data-bulk-count aria-live="polite">{{ __('Tick users to change their role') }}</span>
                <select name="role_id" class="ds-input no-select2" style="width: 200px; margin-left: auto;" aria-label="{{ __('New role') }}" required>
                    <option value="">{{ __('Choose a role') }}</option>
                    @foreach($bulkRoles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ds-btn ds-btn--primary ds-btn--sm" disabled>{{ __('Change role') }}</button>
            </form>
        @endif

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        @if($canEditRoles)<th class="ds-check"><input type="checkbox" data-bulk-all aria-label="{{ __('Select all on this page') }}"></th>@endif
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
                            @if($canEditRoles)
                                <td class="ds-check">
                                    @if($canManage && $user->id !== $actor->id)
                                        <input type="checkbox" name="user_ids[]" value="{{ $user->id }}" form="bulkRoleForm" data-bulk-item aria-label="{{ __('Select :name', ['name' => $user->name]) }}">
                                    @endif
                                </td>
                            @endif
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
                                @if($user->employee?->employee_type)
                                    <span class="ds-sub">{{ __('Employee: :type', ['type' => ucfirst($user->employee->employee_type)]) }}</span>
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
                            <td colspan="{{ $canEditRoles ? 5 : 4 }}" class="ds-table__empty">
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

<script>
    (function () {
        const form = document.querySelector('[data-bulk-role]');
        if (!form) return;
        const all = document.querySelector('[data-bulk-all]');
        const items = Array.from(document.querySelectorAll('[data-bulk-item]'));
        const role = form.querySelector('select');

        function update() {
            const count = items.filter((item) => item.checked).length;
            form.querySelector('[data-bulk-count]').textContent = count ? form.dataset.some.replace(':count', count) : form.dataset.none;
            form.classList.toggle('is-active', count > 0);
            form.querySelector('[type="submit"]').disabled = !count || !role.value;
            form.dataset.confirm = form.dataset.question.replace(':count', count).replace(':role', role.options[role.selectedIndex].text);
            all.disabled = items.length === 0;
            all.checked = items.length > 0 && count === items.length;
            all.indeterminate = count > 0 && count < items.length;
        }

        all.addEventListener('change', () => { items.forEach((item) => { item.checked = all.checked; }); update(); });
        items.forEach((item) => item.addEventListener('change', update));
        role.addEventListener('change', update);
        update();
    })();
</script>
@endsection
