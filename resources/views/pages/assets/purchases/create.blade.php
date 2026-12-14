@extends('layouts.master')

{{-- Form page in the compact style: see docs/design/compact-admin-ui.md ("Form") --}}
@section('contents')
@php
    $assetOptions = $assets->map(fn ($asset) => [
        'id' => $asset->id,
        'label' => $asset->name . ($asset->category ? ' · ' . $asset->category->name : ''),
        'price' => (float) ($asset->purchase_price ?? 0),
    ])->values();
    $oldItems = array_values(old('items', [['asset_id' => request('asset_id', ''), 'quantity' => 1, 'unit_price' => '']]));
    $paymentTypes = ['hand_cash' => __('Cash'), 'bank' => __('Bank'), 'mobile' => __('Mobile banking')];
@endphp
<div class="container-fluid py-3">
    <form method="POST" action="{{ route('asset-purchases.store') }}" id="assetPurchaseForm">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / <a href="{{ route('asset-purchases.index') }}">{{ __('Asset purchases') }}</a> / {{ __('New') }}</div>
                <h1 class="ds-page-header__title">{{ __('New asset purchase') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <span class="ds-stat-chip">{{ __('Total (৳)') }} <strong data-grand-total>0.00</strong></span>
                <a class="ds-btn ds-btn--secondary" href="{{ route('asset-purchases.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ __('Save purchase') }}</button>
            </div>
        </header>

        {{-- store() reports failures as session('error'); the old page never showed them. --}}
        <x-flash />
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-split">
            <div class="ds-split__main">
                <div class="ds-card" style="margin-bottom: var(--sp-4);">
                    <div class="ds-section">
                        <h2 class="ds-section__title">{{ __('Payment') }}</h2>
                        <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                            <div class="ds-field">
                                <label class="ds-field__label" for="purchaseDate">{{ __('Purchase date') }} <b>*</b></label>
                                <input id="purchaseDate" type="date" name="purchase_date" required
                                       class="ds-input @error('purchase_date') is-invalid @enderror" value="{{ old('purchase_date', now()->format('Y-m-d')) }}">
                                @error('purchase_date')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                            <div class="ds-field @error('payment_type') has-error @enderror">
                                <label class="ds-field__label" for="paymentType">{{ __('Paid from') }} <b>*</b></label>
                                <select id="paymentType" name="payment_type" class="ds-input @error('payment_type') is-invalid @enderror" required>
                                    @foreach($paymentTypes as $value => $label)
                                        <option value="{{ $value }}" @selected(old('payment_type', 'hand_cash') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('payment_type')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                            <div class="ds-field @error('account_id') has-error @enderror">
                                <label class="ds-field__label" for="accountId">{{ __('Account') }} <b>*</b></label>
                                <select id="accountId" name="account_id" class="ds-input @error('account_id') is-invalid @enderror" required>
                                    <option value="">{{ __('Loading accounts…') }}</option>
                                </select>
                                @error('account_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="ds-field" style="margin-top: var(--sp-3);">
                            <label class="ds-field__label" for="purchaseNotes">{{ __('Notes') }}</label>
                            <textarea id="purchaseNotes" name="notes" class="ds-input @error('notes') is-invalid @enderror" rows="2" placeholder="{{ __('Supplier, invoice number…') }}">{{ old('notes') }}</textarea>
                            @error('notes')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="ds-card">
                    <div class="ds-toolbar">
                        <strong>{{ __('Assets bought') }}</strong>
                        <span class="ds-muted" data-line-count></span>
                        <span class="ds-toolbar__note">
                            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" id="addRowBtn"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add row') }}</button>
                        </span>
                    </div>
                    <div class="ds-table-wrap">
                        <table class="ds-table ds-table--compact" data-no-stack>
                            <thead>
                                <tr>
                                    <th style="min-width: 220px;">{{ __('Asset') }}</th>
                                    <th class="ds-num">{{ __('Qty') }}</th>
                                    <th class="ds-num">{{ __('Unit price (৳)') }}</th>
                                    <th class="ds-num">{{ __('Total (৳)') }}</th>
                                    <th class="ds-actions"><span class="sr-only">{{ __('Remove') }}</span></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                @foreach($oldItems as $index => $item)
                                    <tr class="item-row">
                                        <td>
                                            <select name="items[{{ $index }}][asset_id]" class="ds-input asset-select @error('items.' . $index . '.asset_id') is-invalid @enderror" required aria-label="{{ __('Asset') }}">
                                                <option value="">{{ __('Select asset') }}</option>
                                                @foreach($assetOptions as $option)
                                                    <option value="{{ $option['id'] }}" data-price="{{ $option['price'] }}" @selected((string) ($item['asset_id'] ?? '') === (string) $option['id'])>{{ $option['label'] }}</option>
                                                @endforeach
                                            </select>
                                            @error('items.' . $index . '.asset_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                                        </td>
                                        <td class="ds-num">
                                            <input type="number" min="1" step="1" name="items[{{ $index }}][quantity]" required aria-label="{{ __('Quantity') }}"
                                                   class="ds-input qty @error('items.' . $index . '.quantity') is-invalid @enderror" style="width: 80px; min-height: 32px; text-align: right;"
                                                   value="{{ $item['quantity'] ?? 1 }}">
                                        </td>
                                        <td class="ds-num">
                                            <input type="number" min="0" step="0.01" name="items[{{ $index }}][unit_price]" required aria-label="{{ __('Unit price') }}"
                                                   class="ds-input unit-price @error('items.' . $index . '.unit_price') is-invalid @enderror" style="width: 110px; min-height: 32px; text-align: right;"
                                                   value="{{ $item['unit_price'] ?? '' }}">
                                        </td>
                                        <td class="ds-num line-total" style="font-weight: var(--fw-semibold);">0.00</td>
                                        <td class="ds-actions">
                                            <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm remove-row" aria-label="{{ __('Remove row') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="ds-pager-row">
                        <span class="ds-muted">{{ __('Units are added to each asset when you save.') }}</span>
                        <span>{{ __('Total') }} <strong data-grand-total>0.00</strong></span>
                    </div>
                </div>
            </div>

            <div class="ds-card ds-split__side">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Pick assets') }}</h2>
                    <input type="search" class="ds-input" id="assetSearch" placeholder="{{ __('Search assets') }}" aria-label="{{ __('Search assets') }}" style="width: 100%; margin-bottom: var(--sp-2);">
                    <div id="assetList" style="max-height: 460px; overflow-y: auto;">
                        @forelse($assets as $asset)
                            <div class="asset-card" data-label="{{ mb_strtolower($asset->name . ' ' . ($asset->category->name ?? '')) }}"
                                 style="display: flex; align-items: center; justify-content: space-between; gap: var(--sp-2); padding: 6px 0; border-bottom: 1px solid var(--c-border);">
                                <div style="min-width: 0;">
                                    <div style="font-weight: var(--fw-semibold);">{{ $asset->name }}</div>
                                    <span class="ds-sub">{{ $asset->category->name ?? __('No category') }}@if((float) $asset->purchase_price > 0) · ৳ {{ number_format((float) $asset->purchase_price, 2) }}@endif</span>
                                </div>
                                <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm add-asset-btn" data-id="{{ $asset->id }}" data-price="{{ (float) ($asset->purchase_price ?? 0) }}"
                                        aria-label="{{ __('Add :name', ['name' => $asset->name]) }}">{{ __('Add') }}</button>
                            </div>
                        @empty
                            <p class="ds-muted" style="margin: 0;">{{ __('No active assets.') }} <a href="{{ route('assets.create') }}">{{ __('Add an asset') }}</a></p>
                        @endforelse
                        <p class="ds-muted" id="assetNoMatch" style="display: none; margin: var(--sp-2) 0 0;">{{ __('No assets match.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
$(function () {
    var ASSETS = @json($assetOptions);
    var INITIAL_ACCOUNT_ID = @json((string) old('account_id', ''));
    var accountsUrl = @json(route('asset-purchases.accounts'));
    var text = {
        selectAsset: @json(__('Select asset')),
        selectAccount: @json(__('Select account')),
        loading: @json(__('Loading accounts…')),
        none: @json(__('No active accounts for this type')),
        failed: @json(__('Could not load accounts')),
        lines: @json(__(':n lines')),
        line: @json(__('1 line')),
        asset: @json(__('Asset')), qty: @json(__('Quantity')), price: @json(__('Unit price')), remove: @json(__('Remove row'))
    };
    var $body = $('#itemsBody');

    function money(v) { return (parseFloat(v) || 0).toFixed(2); }

    function renumber() {
        $body.find('tr').each(function (i) {
            $(this).find('.asset-select').attr('name', 'items[' + i + '][asset_id]');
            $(this).find('.qty').attr('name', 'items[' + i + '][quantity]');
            $(this).find('.unit-price').attr('name', 'items[' + i + '][unit_price]');
        });
    }

    function recalc() {
        var sum = 0;
        var rows = $body.find('tr');
        rows.each(function () {
            var line = (parseFloat($(this).find('.qty').val()) || 0) * (parseFloat($(this).find('.unit-price').val()) || 0);
            $(this).find('.line-total').text(money(line));
            sum += line;
        });
        $('[data-grand-total]').text(money(sum));
        $('[data-line-count]').text(rows.length === 1 ? text.line : text.lines.replace(':n', rows.length));
        // Keep at least one row so the form always has something to fill in.
        $body.find('.remove-row').prop('disabled', rows.length <= 1);
    }

    // Build a row with DOM methods so asset names are never parsed as HTML.
    function addRow(item) {
        item = item || {};
        var $row = $('<tr class="item-row"></tr>');

        var $select = $('<select class="ds-input asset-select" required></select>').attr('aria-label', text.asset);
        $select.append(new Option(text.selectAsset, ''));
        ASSETS.forEach(function (a) {
            var opt = new Option(a.label, a.id, false, String(a.id) === String(item.asset_id || ''));
            opt.setAttribute('data-price', a.price);
            $select.append(opt);
        });

        var $qty = $('<input type="number" min="1" step="1" class="ds-input qty" required style="width: 80px; min-height: 32px; text-align: right;">').val(item.quantity || 1).attr('aria-label', text.qty);
        var $price = $('<input type="number" min="0" step="0.01" class="ds-input unit-price" required style="width: 110px; min-height: 32px; text-align: right;">').val(money(item.unit_price)).attr('aria-label', text.price);
        var $remove = $('<button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm remove-row"><i class="fas fa-times" aria-hidden="true"></i></button>').attr('aria-label', text.remove);

        $row.append($('<td></td>').append($select))
            .append($('<td class="ds-num"></td>').append($qty))
            .append($('<td class="ds-num"></td>').append($price))
            .append('<td class="ds-num line-total" style="font-weight: var(--fw-semibold);">0.00</td>')
            .append($('<td class="ds-actions"></td>').append($remove));

        $body.append($row);
        if (window.reinitSelect2) { window.reinitSelect2($row[0]); }
        renumber();
        recalc();
        return $row;
    }

    function addAsset(id, price) {
        // Bump the quantity if the asset is already in the list.
        var $existing = $body.find('.asset-select').filter(function () { return String($(this).val()) === String(id); }).closest('tr');
        if ($existing.length) {
            var $qty = $existing.first().find('.qty');
            $qty.val((parseInt($qty.val(), 10) || 0) + 1);
            recalc();
            return;
        }
        // Fill an empty first row instead of adding a second one.
        var $empty = $body.find('.asset-select').filter(function () { return !$(this).val(); }).first().closest('tr');
        if ($empty.length) {
            $empty.find('.asset-select').val(String(id)).trigger('change');
            return;
        }
        addRow({ asset_id: id, quantity: 1, unit_price: price });
    }

    $body.on('change', '.asset-select', function () {
        var price = parseFloat($(this).find('option:selected').data('price'));
        var $priceInput = $(this).closest('tr').find('.unit-price');
        if (!isNaN(price) && price > 0) { $priceInput.val(money(price)); }
        recalc();
    });
    $body.on('input', '.qty, .unit-price', recalc);
    $body.on('click', '.remove-row', function () {
        if ($body.find('tr').length <= 1) { return; }
        $(this).closest('tr').remove();
        renumber();
        recalc();
    });

    $('#addRowBtn').on('click', function () { addRow(); });
    $('.add-asset-btn').on('click', function () { addAsset($(this).data('id'), $(this).data('price')); });

    $('#assetSearch').on('input', function () {
        var q = ($(this).val() || '').toLowerCase().trim();
        var shown = 0;
        $('.asset-card').each(function () {
            var match = String($(this).data('label') || '').indexOf(q) !== -1;
            $(this).css('display', match ? 'flex' : 'none');
            if (match) { shown++; }
        });
        $('#assetNoMatch').toggle(shown === 0 && $('.asset-card').length > 0);
    });

    function loadAccounts(type, selected) {
        var $account = $('#accountId');
        $account.empty().append(new Option(text.loading, ''));
        $.get(accountsUrl, { type: type })
            .done(function (accounts) {
                $account.empty().append(new Option(accounts.length ? text.selectAccount : text.none, ''));
                accounts.forEach(function (a) {
                    $account.append(new Option(a.label, a.id, false, String(a.id) === String(selected)));
                });
                // One account (usually cash): pick it.
                if (!selected && accounts.length === 1) { $account.val(String(accounts[0].id)); }
            })
            .fail(function () { $account.empty().append(new Option(text.failed, '')); })
            .always(function () { if (window.refreshSelect2) { window.refreshSelect2($account); } });
    }

    $('#paymentType').on('change', function () { loadAccounts($(this).val(), ''); });
    loadAccounts($('#paymentType').val(), INITIAL_ACCOUNT_ID);

    recalc();
});
</script>
@endsection
