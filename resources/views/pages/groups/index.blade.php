@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    @php
        $canCreate = auth()->user()?->hasPermission('create_groups');
        $canEdit = auth()->user()?->hasPermission('edit_groups');
        $canDelete = auth()->user()?->hasPermission('delete_groups');
    @endphp
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Groups') }}</div>
            <h1 class="ds-page-header__title">{{ __('Groups') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($tabCounts['active']) }}</strong></span>
            @if($canCreate)
                <a href="{{ route('groups.create') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add group') }}</a>
            @endif
        </div>
    </header>

    @include('hr._alerts')

    <div class="ds-card">
        @include('pages.academics._status-tabs')

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Group') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($groups as $group)
                        <tr>
                            <td>
                                <span style="font-weight: var(--fw-semibold)">{{ $group->name_en }}</span>
                                @if($group->name_bn)<span class="ds-sub">{{ $group->name_bn }}</span>@endif
                            </td>
                            <td>
                                @include('pages.academics._status-switch', [
                                    'route' => route('groups.toggle-status', $group->id),
                                    'switchId' => 'statusSwitch'.$group->id,
                                    'active' => (bool) $group->status,
                                    'canEdit' => $canEdit,
                                ])
                            </td>
                            <td class="ds-actions">
                                @if($canEdit)
                                    <a href="{{ route('groups.edit', $group->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                @endif
                                @if($canDelete)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $group->name_en])">
                                        <x-row-actions.item :action="route('groups.delete', $group->id)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete group “:name”?', ['name' => $group->name_en])" :confirm-action="__('Delete group')" :confirm-cancel="__('Keep group')">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="ds-table__empty">{{ $status === 'all' ? __('No groups yet.') : __('No groups in this tab.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
