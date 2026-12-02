@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('financials.hub') }}">{{ __('Income & Expense') }}</a> / {{ __('Shareholders') }}</div>
            <h1 class="ds-page-header__title">{{ __('Shareholders') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Shareholders') }} <strong>{{ number_format($shareholders->total()) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Capital in') }} <strong>৳ {{ number_format($totalCapital, 2) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Withdrawn') }} <strong>৳ {{ number_format($totalWithdrawal, 2) }}</strong></span>
            <a href="{{ route('shareholders.contribution') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-chart-pie" aria-hidden="true"></i>{{ __('Contribution') }}</a>
            <a href="{{ route('shareholders.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add shareholder') }}</a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="ds-card">
        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Shareholder') }}</th>
                        <th>{{ __('Contact') }}</th>
                        <th class="ds-num">{{ __('Capital in (৳)') }}</th>
                        <th class="ds-num">{{ __('Withdrawn (৳)') }}</th>
                        <th class="ds-num">{{ __('Net balance (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shareholders as $sh)
                        @php
                            $capital    = (float) ($sh->capital_sum ?? 0);
                            $withdrawal = (float) ($sh->withdrawal_sum ?? 0);
                            $net        = $capital - $withdrawal;
                            $initials   = collect(preg_split('/\s+/', trim(preg_replace('/\(.*?\)|\b(Md|Mohammad|Mohammed|Muhammad)\.?\b/i', '', $sh->name))))
                                ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: mb_strtoupper(mb_substr($sh->name, 0, 1));
                        @endphp
                        <tr>
                            <td>
                                <div class="ds-person">
                                    <span class="ds-avatar" aria-hidden="true">{{ $initials }}</span>
                                    <div>
                                        <a href="{{ route('shareholder-transactions.index', ['shareholder_id' => $sh->id]) }}" class="ds-person__name">{{ $sh->name }}</a>
                                        <span class="ds-sub">{{ trans_choice(':count transaction|:count transactions', $sh->transactions_count, ['count' => $sh->transactions_count]) }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="ds-nowrap">
                                {{ $sh->phone ?: '—' }}
                                @if($sh->email)<span class="ds-sub">{{ $sh->email }}</span>@endif
                            </td>
                            <td class="ds-num {{ $capital > 0 ? 'ds-in' : 'ds-muted' }}">{{ number_format($capital, 2) }}</td>
                            <td class="ds-num {{ $withdrawal > 0 ? 'ds-out' : 'ds-muted' }}">{{ number_format($withdrawal, 2) }}</td>
                            <td class="ds-num {{ $net < 0 ? 'ds-out' : ($net == 0 ? 'ds-muted' : '') }}" style="font-weight: var(--fw-bold);">{{ number_format($net, 2) }}</td>
                            <td class="ds-actions">
                                <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" onclick="openTxnModal({{ $sh->id }}, @js($sh->name), 'capital')"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add capital') }}</button>
                                <x-row-actions :label="__('More actions for :name', ['name' => $sh->name])">
                                    <x-row-actions.item icon="fa-minus-circle" onclick="openTxnModal({{ $sh->id }}, {{ \Illuminate\Support\Js::from($sh->name) }}, 'withdrawal')">{{ __('Withdraw') }}</x-row-actions.item>
                                    <x-row-actions.item href="{{ route('shareholder-transactions.index', ['shareholder_id' => $sh->id]) }}" icon="fa-list">{{ __('Transactions') }}</x-row-actions.item>
                                    <x-row-actions.item href="{{ route('shareholders.edit', $sh->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    <x-row-actions.item action="{{ route('shareholders.destroy', $sh->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this shareholder?') }}" confirm-action="{{ __('Delete shareholder') }}" confirm-cancel="{{ __('Keep shareholder') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="ds-table__empty">{{ __('No shareholders yet.') }} <a href="{{ route('shareholders.create') }}">{{ __('Add shareholder') }}</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shareholders->hasPages())
            <div class="ds-pager-row">{{ $shareholders->links() }}</div>
        @endif
    </div>
</div>

{{-- Capital / withdrawal dialog --}}
<div class="modal fade sh-txn-modal" id="txnModal" tabindex="-1" aria-labelledby="txnModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content ds-card">
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="txnModalTitle">{{ __('Add capital') }}</h2>
                    <span class="ds-sub" id="modalShareholderName"></span>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="{{ route('shareholder-transactions.store') }}">
                @csrf
                <input type="hidden" name="shareholder_id" id="modalShareholderId">
                <input type="hidden" name="type"           id="modalType">
                <input type="hidden" name="account_type"   id="modalAccountType">

                <div class="ds-section">
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));">
                        <div class="ds-field">
                            <label class="ds-field__label" for="shareholders-index-amount">{{ __('Amount (৳)') }} <b>*</b></label>
                            <input id="shareholders-index-amount" type="number" name="amount" step="0.01" min="0.01" class="ds-input" required placeholder="0.00" style="text-align:right">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="shareholders-index-transaction-date">{{ __('Date') }} <b>*</b></label>
                            <input id="shareholders-index-transaction-date" type="text" name="transaction_date" datepicker datepicker-format="dd/mm/yyyy"
                                   class="ds-input" value="{{ now()->format('d/m/Y') }}" placeholder="dd/mm/yyyy" autocomplete="off" required>
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="modalPaymentMethod">{{ __('Payment method') }} <b>*</b></label>
                            <select name="payment_method" id="modalPaymentMethod" class="ds-input" required>
                                @foreach (['Cash', 'Bank Transfer', 'Cheque', 'Mobile Banking', 'Other'] as $method)
                                    <option value="{{ $method }}">{{ __($method) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ds-field" id="modalAccountWrapper" style="display:none">
                            <label class="ds-field__label" for="modalAccountSelect">{{ __('Account') }}</label>
                            <select name="account_id" id="modalAccountSelect" class="ds-input">
                                <option value="">{{ __('Select account') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="ds-field" style="margin-top: var(--sp-3);">
                        <label class="ds-field__label" for="modalDescription">{{ __('Description') }}</label>
                        <textarea name="description" class="ds-input" rows="2" id="modalDescription"></textarea>
                    </div>
                </div>
                <div class="ds-card__footer" style="display:flex; justify-content:flex-end; gap: var(--sp-2);">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="ds-btn ds-btn--primary" id="modalSubmitBtn">{{ __('Add capital') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const accountsUrl = @js(route('accounts.index'));
const txnText = @js([
    'capital' => ['title' => __('Add capital'), 'submit' => __('Add capital'), 'hint' => __('e.g. Initial investment, Q1 contribution')],
    'withdrawal' => ['title' => __('Withdraw capital'), 'submit' => __('Withdraw'), 'hint' => __('e.g. Monthly drawing, personal withdrawal')],
    'selectAccount' => __('Select account'),
]);

const methodTypeMap = {
    'Cash':           'hand_cash',
    'Bank Transfer':  'bank',
    'Mobile Banking': 'mobile',
};
const accountTypeMap = {
    'Cash':           'App\\Models\\HandCash',
    'Bank Transfer':  'App\\Models\\BankAccount',
    'Mobile Banking': 'App\\Models\\MobileBankingAccount',
};

function loadModalAccounts(method) {
    const type        = methodTypeMap[method];
    const accountType = accountTypeMap[method];
    const $wrapper    = $('#modalAccountWrapper');
    const $select     = $('#modalAccountSelect');
    const blank       = $('<option value="">').text(txnText.selectAccount);

    if (!type) {
        $wrapper.hide();
        $('#modalAccountType').val('');
        $select.empty().append(blank);
        return;
    }

    $('#modalAccountType').val(accountType);

    $.ajax({
        url: accountsUrl, method: 'GET', dataType: 'json', data: { type: type },
        success: function (accounts) {
            $select.empty().append(blank);
            accounts.forEach(a => $select.append($('<option>').val(a.id).text(a.label)));
            $wrapper.toggle(accounts.length > 0);
        },
        error: function () { $wrapper.hide(); }
    });
}

function openTxnModal(shareholderId, shareholderName, type) {
    const text = txnText[type];
    $('#modalShareholderId').val(shareholderId);
    $('#modalShareholderName').text(shareholderName);
    $('#modalType').val(type);
    $('#txnModalTitle').text(text.title);
    $('#modalSubmitBtn').toggleClass('ds-btn--primary', type === 'capital').toggleClass('ds-btn--danger', type !== 'capital').text(text.submit);
    $('#modalDescription').attr('placeholder', text.hint).val('');
    $('#shareholders-index-amount').val('');

    loadModalAccounts($('#modalPaymentMethod').val());
    $('#txnModal').modal('show');
}

$('#modalPaymentMethod').on('change', function () {
    loadModalAccounts($(this).val());
});
</script>
@endsection
