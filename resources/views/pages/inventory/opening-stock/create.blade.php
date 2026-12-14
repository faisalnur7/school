@extends('layouts.master')

{{-- Data-entry table: see docs/design/compact-admin-ui.md ("Data-entry table") --}}
@section('contents')
@php
    $hasFilters = request()->filled('q') || request()->filled('category_id');
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Opening stock') }}</div>
            <h1 class="ds-page-header__title">{{ __('Opening stock') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Products (filtered)') : __('Products') }} <strong>{{ number_format($items->count()) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Entered') }} <strong data-entered-count>0</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Opening value (৳)') }} <strong data-total-value>0.00</strong></span>
            <a href="{{ route('inventory.reports.stock') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-chart-bar" aria-hidden="true"></i>{{ __('Stock report') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <form method="GET" action="{{ route('inventory.opening-stock.create') }}" class="ds-toolbar" role="search">
            <input type="search" name="q" value="{{ request('q') }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search products') }}" placeholder="{{ __('Search by product name') }}">
            <select name="category_id" class="ds-input" aria-label="{{ __('Category') }}">
                <option value="">{{ __('All categories') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="ds-btn ds-btn--primary">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('inventory.opening-stock.create') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
            <span class="ds-toolbar__note">{{ __('Filtering reloads the list: save what you have entered first.') }}</span>
        </form>

        <form id="openingStockForm" method="POST" action="{{ route('inventory.opening-stock.store') }}">
            @csrf

            <section class="ds-section">
                @if($errors->any())
                    <div class="ds-alert-inline" role="alert" style="margin-bottom: var(--sp-3);">
                        <strong>{{ __('Please fix the errors below.') }}</strong>
                        @if($errors->has('items'))<br>{{ $errors->first('items') }}@endif
                    </div>
                @endif
                <div class="ds-form-grid">
                    <div class="ds-field">
                        <label for="opening-date" class="ds-field__label">{{ __('Opening date') }} <b>*</b></label>
                        <input id="opening-date" type="date" name="opening_date" value="{{ old('opening_date', date('Y-m-d')) }}" class="ds-input @error('opening_date') is-invalid @enderror" required>
                        @error('opening_date')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label for="opening-reference" class="ds-field__label">{{ __('Reference no.') }}</label>
                        <input id="opening-reference" type="text" name="reference_no" value="{{ old('reference_no') }}" class="ds-input @error('reference_no') is-invalid @enderror" placeholder="{{ __('Optional') }}">
                        @error('reference_no')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label for="opening-notes" class="ds-field__label">{{ __('Note') }}</label>
                        <input id="opening-notes" type="text" name="notes" value="{{ old('notes') }}" class="ds-input @error('notes') is-invalid @enderror" placeholder="{{ __('Optional') }}">
                        @error('notes')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <div class="ds-table-wrap">
                <table class="ds-table ds-table--compact" data-no-stack>
                    <thead>
                        <tr>
                            <th>{{ __('Product') }}</th>
                            <th class="ds-num">{{ __('In stock now') }}</th>
                            <th class="ds-num">{{ __('Quantity to add') }}</th>
                            <th class="ds-num">{{ __('Unit cost (৳)') }}</th>
                            <th class="ds-num">{{ __('Value (৳)') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php
                                $qtyKey = 'items.' . $item->id . '.quantity';
                                $costKey = 'items.' . $item->id . '.unit_cost';
                            @endphp
                            <tr data-opening-row>
                                <td style="min-width: 220px;">
                                    <span style="font-weight: var(--fw-semibold);">{{ $item->name }}</span>
                                    <span class="ds-sub">{{ $item->category?->name ?? __('No category') }}@if($item->unit) · {{ $item->unit }}@endif</span>
                                </td>
                                <td class="ds-num {{ $item->current_stock == 0 ? 'ds-muted' : '' }}">{{ number_format($item->current_stock) }}</td>
                                <td class="ds-num">
                                    <input type="hidden" name="items[{{ $item->id }}][inventory_item_id]" value="{{ $item->id }}">
                                    <input type="number" min="0" step="1" name="items[{{ $item->id }}][quantity]" value="{{ old($qtyKey) }}"
                                           class="ds-input js-opening-qty @error($qtyKey) is-invalid @enderror" style="width: 100px; min-height: 32px; text-align: right;"
                                           aria-label="{{ __('Quantity to add for :name', ['name' => $item->name]) }}" placeholder="0">
                                    @error($qtyKey)<p class="ds-field__error">{{ $message }}</p>@enderror
                                </td>
                                <td class="ds-num">
                                    <input type="number" min="0" step="0.01" name="items[{{ $item->id }}][unit_cost]" value="{{ old($costKey, $item->average_cost ?: $item->purchase_price) }}"
                                           class="ds-input js-opening-cost @error($costKey) is-invalid @enderror" style="width: 110px; min-height: 32px; text-align: right;"
                                           aria-label="{{ __('Unit cost for :name', ['name' => $item->name]) }}" placeholder="0.00">
                                    @error($costKey)<p class="ds-field__error">{{ $message }}</p>@enderror
                                </td>
                                <td class="ds-num ds-muted js-opening-value">0.00</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="ds-table__empty">
                                    {{ $hasFilters ? __('No stocked products match these filters.') : __('No active stocked products yet.') }}
                                    @if(! $hasFilters)<a href="{{ route('inventory.products.create') }}">{{ __('Add a product') }}</a>@endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="ds-pager-row">
                <span class="ds-muted" data-entered-note>{{ __('Only rows with a quantity are saved. Stock is added to what is already there.') }}</span>
                <span style="display: flex; gap: var(--sp-2);">
                    <a href="{{ route('inventory.hub') }}" class="ds-btn ds-btn--secondary">{{ __('Cancel') }}</a>
                    <button type="submit" class="ds-btn ds-btn--primary" @disabled($items->isEmpty())>
                        <i class="fas fa-save" aria-hidden="true"></i>{{ __('Save opening stock') }}
                    </button>
                </span>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('openingStockForm');
    if (!form) { return; }
    var rows = Array.prototype.slice.call(form.querySelectorAll('[data-opening-row]'));
    var enteredEl = document.querySelector('[data-entered-count]');
    var totalEl = document.querySelector('[data-total-value]');
    var money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function recalc() {
        var entered = 0;
        var total = 0;
        rows.forEach(function (row) {
            var qty = parseFloat(row.querySelector('.js-opening-qty').value) || 0;
            var cost = parseFloat(row.querySelector('.js-opening-cost').value) || 0;
            var value = qty * cost;
            var cell = row.querySelector('.js-opening-value');
            cell.textContent = money.format(value);
            cell.classList.toggle('ds-muted', value <= 0);
            if (qty > 0) { entered++; total += value; }
        });
        if (enteredEl) { enteredEl.textContent = entered; }
        if (totalEl) { totalEl.textContent = money.format(total); }
    }

    form.addEventListener('input', recalc);
    form.addEventListener('change', recalc);
    recalc();
})();
</script>
@endsection
