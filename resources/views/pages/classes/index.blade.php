@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    @php
        $canCreate = auth()->user()?->hasPermission('create_classes');
        $canEdit = auth()->user()?->hasPermission('edit_classes');
        $canDelete = auth()->user()?->hasPermission('delete_classes');
    @endphp
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Classes') }}</div>
            <h1 class="ds-page-header__title">{{ __('Classes') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($tabCounts['active']) }}</strong></span>
            @if($canCreate)
                <a href="{{ route('classes.create') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add class') }}</a>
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
                        <th class="ds-num">{{ __('Order') }}</th>
                        <th data-stack-title>{{ __('Class') }}</th>
                        <th>{{ __('Sections') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classes as $class)
                        @php $classSections = $sectionNames[$class->id] ?? []; $sectionTotal = count($classSections); @endphp
                        <tr>
                            <td class="ds-num ds-muted">{{ $class->order }}</td>
                            <td>
                                <span style="font-weight: var(--fw-semibold)">{{ $class->name_en }}</span>
                                @if($class->name_bn)<span class="ds-sub">{{ $class->name_bn }}</span>@endif
                            </td>
                            <td class="{{ $sectionTotal ? '' : 'ds-muted' }}">
                                @forelse($classSections as $sectionName)
                                    <a href="{{ route('sections.index', ['school_class_id' => $class->id, 'search' => $sectionName]) }}" class="ds-tag">{{ $sectionName }}</a>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>
                                @include('pages.academics._status-switch', [
                                    'route' => route('classes.toggle-status', $class->id),
                                    'switchId' => 'statusSwitch'.$class->id,
                                    'active' => (bool) $class->status,
                                    'canEdit' => $canEdit,
                                ])
                            </td>
                            <td class="ds-actions">
                                @if($canEdit)
                                    <a href="{{ route('classes.edit', $class->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                @endif
                                @if($canDelete || $sectionTotal)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $class->name_en])">
                                        @if($sectionTotal)
                                            <x-row-actions.item :href="route('sections.index', ['school_class_id' => $class->id])" icon="fa-layer-group">{{ __('View sections') }}</x-row-actions.item>
                                        @endif
                                        @if($canDelete)
                                            <x-row-actions.item :action="route('classes.delete', $class->id)" method="DELETE" icon="fa-trash" danger
                                                :confirm="__('Delete class “:name”?', ['name' => $class->name_en])" :confirm-action="__('Delete class')" :confirm-cancel="__('Keep class')">{{ __('Delete') }}</x-row-actions.item>
                                        @endif
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="ds-table__empty">{{ $status === 'all' ? __('No classes yet.') : __('No classes in this tab.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
