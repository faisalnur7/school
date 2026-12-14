@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / {{ __('Asset categories') }}</div>
            <h1 class="ds-page-header__title">{{ __('Asset categories') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $search !== '' ? __('Categories (filtered)') : __('Categories') }} <strong>{{ number_format($categories->total()) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Assets') }} <strong>{{ number_format($totalAssets) }}</strong></span>
            <button type="button" class="ds-btn ds-btn--primary ds-btn--sm" data-category-dialog><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add category') }}</button>
        </div>
    </header>

    <x-flash />
    @if ($errors->any())
        <div class="alert alert-danger" role="alert" style="margin-bottom: var(--sp-3);">{{ $errors->first() }}</div>
    @endif

    <div class="ds-card">
        <form method="GET" class="ds-toolbar" role="search">
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search categories') }}" placeholder="{{ __('Search by name or description') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($search !== '')
                <a href="{{ route('asset-categories.index') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Category') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th class="ds-num">{{ __('Assets') }}</th>
                        <th class="ds-num">{{ __('Units') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td style="min-width: 180px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $category->name }}</span>
                            </td>
                            <td class="{{ $category->description ? '' : 'ds-muted' }}" style="max-width: 420px;">{{ $category->description ? \Illuminate\Support\Str::limit($category->description, 100) : '—' }}</td>
                            <td class="ds-num {{ $category->assets_count > 0 ? '' : 'ds-muted' }}">{{ number_format($category->assets_count) }}</td>
                            <td class="ds-num {{ (int) $category->units > 0 ? '' : 'ds-muted' }}">{{ number_format((int) $category->units) }}</td>
                            <td class="ds-actions">
                                <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm"
                                        data-category-dialog
                                        data-action="{{ route('asset-categories.update', $category) }}"
                                        data-name="{{ $category->name }}"
                                        data-description="{{ $category->description }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</button>
                                <x-row-actions :label="__('More actions for :name', ['name' => $category->name])">
                                    <x-row-actions.item href="{{ route('assets.index', ['category_id' => $category->id]) }}" icon="fa-list">{{ __('View assets') }}</x-row-actions.item>
                                    @if($category->assets_count === 0)
                                        <x-row-actions.item action="{{ route('asset-categories.destroy', $category) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this category?') }}" confirm-action="{{ __('Delete category') }}" confirm-cancel="{{ __('Keep category') }}">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="ds-table__empty">
                                {{ $search !== '' ? __('No categories match this search.') : __('No asset categories yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="ds-pager-row">{{ $categories->links() }}</div>
        @endif
    </div>
</div>

{{-- One dialog for add and edit. --}}
<div class="modal fade" id="categoryDialog" tabindex="-1" aria-labelledby="categoryDialogTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content ds-card">
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="categoryDialogTitle">{{ __('Add category') }}</h2>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="{{ route('asset-categories.store') }}" id="categoryDialogForm">
                @csrf
                <input type="hidden" name="_method" value="POST" id="categoryDialogMethod">
                <div class="ds-section">
                    <div class="ds-field" style="margin-bottom: var(--sp-3);">
                        <label class="ds-field__label" for="categoryDialogName">{{ __('Name') }} <b>*</b></label>
                        <input type="text" name="name" id="categoryDialogName" class="ds-input" maxlength="255" required>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="categoryDialogDescription">{{ __('Description') }}</label>
                        <textarea name="description" id="categoryDialogDescription" class="ds-input" rows="3"></textarea>
                    </div>
                </div>
                <div class="ds-card__footer" style="display: flex; justify-content: flex-end; gap: var(--sp-2);">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="ds-btn ds-btn--primary" id="categoryDialogSubmit">{{ __('Save category') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    var storeUrl = @json(route('asset-categories.store'));
    var text = { add: @json(__('Add category')), edit: @json(__('Edit category')) };

    $(document).on('click', '[data-category-dialog]', function () {
        var editing = !!this.dataset.action;
        $('#categoryDialogForm').attr('action', editing ? this.dataset.action : storeUrl);
        $('#categoryDialogMethod').val(editing ? 'PUT' : 'POST');
        $('#categoryDialogTitle').text(editing ? text.edit : text.add);
        $('#categoryDialogName').val(editing ? this.dataset.name : '');
        $('#categoryDialogDescription').val(editing ? (this.dataset.description || '') : '');
        $('#categoryDialog').modal('show');
    });

    $('#categoryDialog').on('shown.bs.modal', function () { $('#categoryDialogName').trigger('focus'); });
})();
</script>
@endsection
