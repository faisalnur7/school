@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = ['all' => __('All'), 'issued' => __('Out now'), 'returned' => __('Returned')];
    if ($tabCounts['lost'] > 0 || $status === 'lost') {
        $tabs['lost'] = __('Lost');
    }
    $statusTags = [
        'issued' => ['ds-tag--warning', __('Out')],
        'returned' => ['ds-tag--success', __('Returned')],
        'lost' => ['ds-tag--danger', __('Lost')],
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / {{ __('Issue register') }}</div>
            <h1 class="ds-page-header__title">{{ __('Issue register') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Records (filtered)') : __('Records') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            @if($unitsOut > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Units out') }} <strong>{{ number_format($unitsOut) }}</strong></span>
            @endif
            <a href="{{ route('asset-issues.stock') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-warehouse" aria-hidden="true"></i>{{ __('Asset stock') }}</a>
            <a href="{{ route('asset-issues.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Issue asset') }}</a>
        </div>
    </header>

    <x-flash />
    @if ($errors->any())
        <div class="alert alert-danger" role="alert" style="margin-bottom: var(--sp-3);">{{ $errors->first() }}</div>
    @endif

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Issue status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('asset-issues.index') }}" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search issues') }}" placeholder="{{ __('Search by person, asset or note') }}">
            <select name="asset_id" class="ds-input" aria-label="{{ __('Asset') }}">
                <option value="">{{ __('All assets') }}</option>
                @foreach($assets as $a)
                    <option value="{{ $a->id }}" @selected(request('asset_id') == $a->id)>{{ $a->name }}</option>
                @endforeach
            </select>
            <select name="department_id" class="ds-input" aria-label="{{ __('Department') }}">
                <option value="">{{ __('All departments') }}</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('asset-issues.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Issued') }}</th>
                        <th data-stack-title>{{ __('Asset') }}</th>
                        <th>{{ __('Issued to') }}</th>
                        <th class="ds-num">{{ __('Qty') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($issues as $issue)
                        @php
                            [$tagClass, $tagLabel] = $statusTags[$issue->status] ?? ['', ucfirst((string) $issue->status)];
                            $assetName = $issue->asset->name ?? __('Deleted asset');
                            $who = collect([$issue->issued_to_type, $issue->department?->name])->filter()->implode(' · ');
                            $daysOut = $issue->status === 'issued' && $issue->issue_date ? (int) $issue->issue_date->diffInDays(now()) : null;
                        @endphp
                        <tr>
                            <td class="ds-nowrap">{{ $issue->issue_date?->format('d M Y') ?? '—' }}</td>
                            <td style="min-width: 200px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $assetName }}</span>
                                @if($issue->asset?->category)<span class="ds-sub">{{ $issue->asset->category->name }}</span>@endif
                            </td>
                            <td style="min-width: 180px;">
                                {{ $issue->issued_to }}
                                @if($who !== '')<span class="ds-sub">{{ $who }}</span>@endif
                            </td>
                            <td class="ds-num">{{ number_format($issue->quantity) }}</td>
                            <td class="ds-nowrap">
                                <span class="ds-tag {{ $tagClass }}">{{ $tagLabel }}</span>
                                @if($issue->status === 'returned' && $issue->return_date)
                                    <span class="ds-sub">{{ $issue->return_date->format('d M Y') }}</span>
                                @elseif($daysOut !== null)
                                    <span class="ds-sub">{{ trans_choice(':count day|:count days', $daysOut, ['count' => $daysOut]) }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                @if($issue->status === 'issued')
                                    <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm"
                                            data-return-dialog
                                            data-action="{{ route('asset-issues.return', $issue->id) }}"
                                            data-label="{{ __(':qty × :asset — :who', ['qty' => $issue->quantity, 'asset' => $assetName, 'who' => $issue->issued_to]) }}"><i class="fas fa-undo-alt" aria-hidden="true"></i>{{ __('Return') }}</button>
                                @endif
                                <x-row-actions :label="__('More actions for :name', ['name' => $assetName])">
                                    @if($issue->asset)
                                        <x-row-actions.item href="{{ route('asset-issues.index', ['asset_id' => $issue->asset_id]) }}" icon="fa-list">{{ __('All issues of this asset') }}</x-row-actions.item>
                                    @endif
                                    <x-row-actions.item action="{{ route('asset-issues.destroy', $issue->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this record?') }}" confirm-action="{{ __('Delete record') }}" confirm-cancel="{{ __('Keep record') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No records match these filters.') }}
                                @else
                                    {{ __('Nothing has been issued yet.') }} <a href="{{ route('asset-issues.create') }}">{{ __('Issue an asset') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($issues->hasPages())
            <div class="ds-pager-row">{{ $issues->links() }}</div>
        @endif
    </div>
</div>

{{-- One return dialog for every row. --}}
<div class="modal fade" id="returnDialog" tabindex="-1" aria-labelledby="returnDialogTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content ds-card">
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="returnDialogTitle">{{ __('Record return') }}</h2>
                    <span class="ds-sub" id="returnDialogLabel"></span>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="" id="returnDialogForm">
                @csrf
                @method('PATCH')
                <div class="ds-section">
                    <div class="ds-field">
                        <label class="ds-field__label" for="returnDialogDate">{{ __('Return date') }} <b>*</b></label>
                        <input type="text" name="return_date" id="returnDialogDate" datepicker datepicker-format="dd/mm/yyyy"
                               class="ds-input" value="{{ now()->format('d/m/Y') }}" placeholder="dd/mm/yyyy" autocomplete="off" required>
                    </div>
                </div>
                <div class="ds-card__footer" style="display: flex; justify-content: flex-end; gap: var(--sp-2);">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="ds-btn ds-btn--primary">{{ __('Confirm return') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).on('click', '[data-return-dialog]', function () {
    $('#returnDialogForm').attr('action', this.dataset.action);
    $('#returnDialogLabel').text(this.dataset.label || '');
    $('#returnDialog').modal('show');
});
</script>
@endsection
