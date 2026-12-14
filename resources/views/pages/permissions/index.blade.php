@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php($hasFilters = $search !== '' || $selectedCategory !== null)
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb">
                @if(auth()->user()?->hasPermission('view_users'))<a href="{{ route('users.hub') }}">{{ __('Users & Roles') }}</a>@else{{ __('Users & Roles') }}@endif
                / {{ __('Permissions') }}
            </div>
            <h1 class="ds-page-header__title">{{ __('Permissions') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Permissions (filtered)') : __('Permissions') }} <strong>{{ number_format($permissions->total()) }}</strong></span>
            <a href="{{ route('permissions.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add permission') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <form method="GET" class="ds-toolbar" role="search">
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search permissions') }}" placeholder="{{ __('Search by name, code or description') }}">
            <select name="category" class="ds-input" aria-label="{{ __('Category') }}">
                <option value="">{{ __('All categories') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
                <option value="none" @selected($selectedCategory === 'none')>{{ __('Uncategorized') }}</option>
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('permissions.index') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Permission') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permissions as $permission)
                        <tr>
                            <td style="min-width: 220px;">
                                <span style="font-weight: var(--fw-semibold)">{{ $permission->display_name }}</span>
                                <span class="ds-sub">{{ $permission->name }}</span>
                            </td>
                            <td><span class="ds-tag">{{ $permission->category?->name ?? __('Uncategorized') }}</span></td>
                            <td style="max-width: 420px;">
                                @if($permission->description)
                                    {{ \Illuminate\Support\Str::limit($permission->description, 100) }}
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('permissions.edit', $permission->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $permission->name])">
                                    <x-row-actions.item :action="route('permissions.destroy', $permission->id)" method="DELETE" icon="fa-trash" danger
                                        :confirm="__('Delete this permission?')" :confirm-action="__('Delete permission')" :confirm-cancel="__('Keep permission')">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="ds-table__empty">
                                @if($hasFilters)
                                    {{ __('No permissions match these filters.') }}
                                @else
                                    {{ __('No permissions yet.') }} <a href="{{ route('permissions.create') }}">{{ __('Add a permission') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($permissions->hasPages())
            <div class="ds-pager-row">{{ $permissions->links() }}</div>
        @endif
    </div>
</div>
@endsection
