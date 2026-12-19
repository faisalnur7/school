@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    @php
        $canCreate = auth()->user()?->hasPermission('create_sessions');
        $canEdit = auth()->user()?->hasPermission('edit_sessions');
        $canDelete = auth()->user()?->hasPermission('delete_sessions');
    @endphp
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Sessions') }}</div>
            <h1 class="ds-page-header__title">{{ __('Academic sessions') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($tabCounts['active']) }}</strong></span>
            @if($canCreate)
                <a href="{{ route('sessions.create') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add session') }}</a>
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
                        <th data-stack-title>{{ __('Session') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        <tr>
                            <td>
                                <span style="font-weight: var(--fw-semibold)">{{ $session->name_en }}</span>
                                @if($currentSessionId === $session->id)<span class="ds-tag ds-tag--primary" style="margin-left: var(--sp-2)">{{ __('Current') }}</span>@endif
                                @if($session->name_bn)<span class="ds-sub">{{ $session->name_bn }}</span>@endif
                            </td>
                            <td>
                                @include('pages.academics._status-switch', [
                                    'route' => route('sessions.toggle-status', $session->id),
                                    'switchId' => 'statusSwitch'.$session->id,
                                    'active' => (bool) $session->status,
                                    'canEdit' => $canEdit,
                                ])
                            </td>
                            <td class="ds-actions">
                                @if($canEdit)
                                    <a href="{{ route('sessions.edit', $session->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                @endif
                                @if($canDelete)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $session->name_en])">
                                        <x-row-actions.item :action="route('sessions.delete', $session->id)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete session “:name”?', ['name' => $session->name_en])" :confirm-action="__('Delete session')" :confirm-cancel="__('Keep session')">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="ds-table__empty">{{ $status === 'all' ? __('No sessions yet.') : __('No sessions in this tab.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
