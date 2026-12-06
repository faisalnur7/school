@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@section('contents')
@php
    $activeCount = $items->where('status', 'active')->count();
    $canManage = auth()->user()?->hasPermission('manage_lookup_lists');
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Student Lists') }}</div>
            <h1 class="ds-page-header__title">{{ __('Student Lists') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($items->count()) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($activeCount) }}</strong></span>
            @if($items->count() - $activeCount > 0)
                <span class="ds-stat-chip">{{ __('Inactive') }} <strong>{{ number_format($items->count() - $activeCount) }}</strong></span>
            @endif
        </div>
    </header>

    <div class="ds-split">
        <div class="ds-split__main">
            <div class="ds-card">
                <nav class="ds-tabs" aria-label="{{ __('Lists') }}">
                    @foreach($lists as $slug => $meta)
                        <a href="{{ route('lookups.index', $slug) }}" class="ds-tab {{ $list === $slug ? 'is-active' : '' }}" @if($list === $slug) aria-current="page" @endif>
                            {{ __($meta['title']) }} <span class="ds-tab__count">{{ number_format($counts[$slug]) }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="ds-toolbar">
                    <span class="ds-muted">{{ __('Inactive items stay on the records that already use them but are hidden from dropdowns.') }}</span>
                </div>

                <div class="ds-table-wrap">
                    <table class="ds-table ds-table--compact">
                        <thead>
                            <tr>
                                <th data-stack-title>{{ __('Name') }}</th>
                                <th>{{ __('Bangla name') }}</th>
                                <th class="ds-num">{{ __('Order') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="ds-actions">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                <tr>
                                    <td style="min-width: 200px;"><span style="font-weight: var(--fw-semibold);">{{ $item->name }}</span></td>
                                    <td>{{ $item->bn_name }}</td>
                                    <td class="ds-num">{{ $item->sort_order }}</td>
                                    <td><span class="ds-tag {{ $item->isActive() ? 'ds-tag--success' : '' }}">{{ $item->isActive() ? __('Active') : __('Inactive') }}</span></td>
                                    <td class="ds-actions">
                                        @if($canManage)
                                            <a href="{{ route('lookups.index', [$list, 'edit' => $item->id]) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                            <x-row-actions :label="__('More actions for :name', ['name' => $item->name])">
                                                @if($item->isActive())
                                                    <x-row-actions.item action="{{ route('lookups.toggle', [$list, $item->id]) }}" icon="fa-eye-slash" danger confirm="{{ __('Hide this item from dropdowns? Records that already use it keep it.') }}" confirm-action="{{ __('Deactivate') }}" confirm-cancel="{{ __('Keep active') }}">{{ __('Deactivate') }}</x-row-actions.item>
                                                @else
                                                    <x-row-actions.item action="{{ route('lookups.toggle', [$list, $item->id]) }}" icon="fa-eye">{{ __('Activate') }}</x-row-actions.item>
                                                @endif
                                            </x-row-actions>
                                        @else
                                            <span class="ds-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="ds-table__empty">{{ __('No items in this list yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($canManage)
            <div class="ds-split__side">
                <form method="POST" class="ds-card" action="{{ $editing ? route('lookups.update', [$list, $editing->id]) : route('lookups.store', $list) }}">
                    @csrf
                    @if($editing) @method('PUT') @endif
                    <div class="ds-card__header">
                        <div>
                            <strong>{{ $editing ? __('Edit item') : __('Add item') }}</strong>
                            <span class="ds-sub">{{ __($title) }}</span>
                        </div>
                    </div>
                    <div class="ds-section">
                        <div class="ds-form-grid" style="grid-template-columns: 1fr;">
                            <div class="ds-field">
                                <label for="lookup-name">{{ __('Name (English)') }} <b>*</b></label>
                                <input id="lookup-name" type="text" name="name" maxlength="150" required class="ds-input @error('name') is-invalid @enderror" value="{{ old('name', $editing?->name) }}">
                                @error('name')<span class="text-danger small">{{ $message }}</span>@enderror
                            </div>
                            <div class="ds-field">
                                <label for="lookup-bn-name">{{ __('Bangla name') }} <b>*</b></label>
                                <input id="lookup-bn-name" type="text" name="bn_name" maxlength="150" required class="ds-input @error('bn_name') is-invalid @enderror" value="{{ old('bn_name', $editing?->bn_name) }}">
                                @error('bn_name')<span class="text-danger small">{{ $message }}</span>@enderror
                            </div>
                            <div class="ds-field">
                                <label for="lookup-sort-order">{{ __('Order') }}</label>
                                <input id="lookup-sort-order" type="number" min="0" name="sort_order" class="ds-input @error('sort_order') is-invalid @enderror" value="{{ old('sort_order', $editing?->sort_order) }}">
                                <span class="ds-sub">{{ __('Lower numbers come first in dropdowns.') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="ds-card__footer">
                        @if($editing)
                            <a href="{{ route('lookups.index', $list) }}" class="ds-btn ds-btn--secondary">{{ __('Cancel') }}</a>
                        @endif
                        <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-check" aria-hidden="true"></i>{{ $editing ? __('Save changes') : __('Add item') }}</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
