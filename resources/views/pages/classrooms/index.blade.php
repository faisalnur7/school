@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    @php
        $hasFilters = request()->filled('search');
        $canCreate = auth()->user()?->hasPermission('create_classrooms');
    @endphp
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Classrooms') }}</div>
            <h1 class="ds-page-header__title">{{ __('Classrooms') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Matching') : __('Total') }} <strong>{{ number_format($classrooms->total()) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Total seats') }} <strong>{{ number_format($totalCapacity) }}</strong></span>
            @if($canCreate)
                <a href="{{ route('classrooms.create') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add classroom') }}</a>
            @endif
        </div>
    </header>

    @include('hr._alerts')

    <div class="ds-card">
        <form method="GET" class="ds-toolbar" role="search">
            <input type="search" name="search" value="{{ request('search') }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search') }}" placeholder="{{ __('Search name or location') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)<a href="{{ route('classrooms.index') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Classroom') }}</th>
                        <th>{{ __('Location') }}</th>
                        <th class="ds-num">{{ __('Capacity') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classrooms as $classroom)
                        <tr>
                            <td>
                                <span style="font-weight: var(--fw-semibold)">{{ $classroom->name_en }}</span>
                                @if($classroom->name_bn)<span class="ds-sub">{{ $classroom->name_bn }}</span>@endif
                            </td>
                            <td class="{{ $classroom->location ? '' : 'ds-muted' }}">{{ $classroom->location ?: '—' }}</td>
                            <td class="ds-num {{ $classroom->capacity ? '' : 'ds-muted' }}">{{ $classroom->capacity ? number_format($classroom->capacity) : '—' }}</td>
                            <td class="ds-actions">
                                <x-row-actions :label="__('Actions for :name', ['name' => $classroom->name_en])">
                                    @if(auth()->user()?->hasPermission('edit_classrooms'))
                                        <x-row-actions.item :href="route('classrooms.edit', $classroom->id)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    @endif
                                    @if(auth()->user()?->hasPermission('delete_classrooms'))
                                        <x-row-actions.item :action="route('classrooms.delete', $classroom->id)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete this classroom?')" :confirm-action="__('Delete classroom')" :confirm-cancel="__('Keep classroom')">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="ds-table__empty">{{ $hasFilters ? __('No classrooms match this search.') : __('No classrooms yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($classrooms->hasPages())
            <div class="ds-pager-row">{{ $classrooms->links() }}</div>
        @endif
    </div>
</div>
@endsection
