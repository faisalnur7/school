@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'active' => __('Active'),
        'inactive' => __('Inactive'),
        'disposed' => __('Disposed'),
    ];
    $statusTags = [
        'active' => ['ds-tag--success', __('Active')],
        'inactive' => ['', __('Inactive')],
        'disposed' => ['ds-tag--danger', __('Disposed')],
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / {{ __('Assets') }}</div>
            <h1 class="ds-page-header__title">{{ __('Assets') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Assets (filtered)') : __('Assets') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Units') }} <strong>{{ number_format($totalUnits) }}</strong></span>
            @if($issuedUnits > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Issued out') }} <strong>{{ number_format($issuedUnits) }}</strong></span>
            @endif
            <a href="{{ route('assets.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add asset') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Asset status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search assets') }}" placeholder="{{ __('Search by name or description') }}">
            <select name="category_id" class="ds-input" aria-label="{{ __('Category') }}">
                <option value="">{{ __('All categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('assets.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Asset') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-num">{{ __('Units') }}</th>
                        <th class="ds-num">{{ __('Bought (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                        @php
                            [$tagClass, $tagLabel] = $statusTags[$asset->status] ?? ['', ucfirst((string) $asset->status)];
                            $issued = (int) $asset->issued_units;
                            $available = (int) $asset->quantity - $issued;
                            $bought = (float) $asset->bought_total;
                            $canDelete = $asset->purchase_items_count === 0 && $asset->issues_count === 0;
                        @endphp
                        <tr>
                            <td style="min-width: 220px; max-width: 420px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $asset->name }}</span>
                                @if($asset->description)<span class="ds-sub">{{ \Illuminate\Support\Str::limit($asset->description, 90) }}</span>@endif
                            </td>
                            <td>
                                @if($asset->category)
                                    <span class="ds-tag">{{ $asset->category->name }}</span>
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td><span class="ds-tag {{ $tagClass }}">{{ $tagLabel }}</span></td>
                            <td class="ds-num">
                                <span class="{{ $asset->quantity > 0 ? '' : 'ds-muted' }}" style="font-weight: var(--fw-semibold);">{{ number_format($asset->quantity) }}</span>
                                @if($issued > 0)
                                    <span class="ds-sub">{{ __(':issued issued · :available free', ['issued' => number_format($issued), 'available' => number_format($available)]) }}</span>
                                @endif
                            </td>
                            <td class="ds-num {{ $bought > 0 ? '' : 'ds-muted' }}">{{ number_format($bought, 2) }}</td>
                            <td class="ds-actions">
                                <a href="{{ route('assets.edit', $asset) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $asset->name])">
                                    @if($asset->status === 'active' && $available > 0)
                                        <x-row-actions.item href="{{ route('asset-issues.create', ['asset_id' => $asset->id]) }}" icon="fa-hand-holding">{{ __('Issue') }}</x-row-actions.item>
                                    @endif
                                    @if($asset->issues_count > 0)
                                        <x-row-actions.item href="{{ route('asset-issues.index', ['asset_id' => $asset->id]) }}" icon="fa-clipboard-list">{{ __('Issue history') }}</x-row-actions.item>
                                    @endif
                                    @if($canDelete)
                                        <x-row-actions.item action="{{ route('assets.destroy', $asset) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this asset?') }}" confirm-action="{{ __('Delete asset') }}" confirm-cancel="{{ __('Keep asset') }}">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No assets match these filters.') }}
                                @else
                                    {{ __('No assets yet.') }} <a href="{{ route('assets.create') }}">{{ __('Add an asset') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($assets->hasPages())
            <div class="ds-pager-row">{{ $assets->links() }}</div>
        @endif
    </div>
</div>
@endsection
