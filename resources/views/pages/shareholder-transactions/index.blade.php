@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php
    $tabs = [
        'all' => __('All'),
        'capital' => __('Capital'),
        'withdrawal' => __('Withdrawals'),
        'income' => __('Income'),
        'expense' => __('Expense'),
    ];
    $titles = [
        'all' => __('All transactions'),
        'capital' => __('Capital'),
        'withdrawal' => __('Withdrawals'),
        'income' => __('Income transactions'),
        'expense' => __('Expense transactions'),
    ];
    $hasFilters = request()->filled('shareholder_id') || request()->filled('from') || request()->filled('to');
    $isIn = fn ($t) => in_array($t, ['income', 'capital'], true);
    $tagClass = ['capital' => 'ds-tag--success', 'income' => 'ds-tag--success', 'withdrawal' => 'ds-tag--danger', 'expense' => 'ds-tag--danger'];
    $netCapital = $totalCapital - $totalWithdrawal;
@endphp

<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('financials.hub') }}">{{ __('Income & Expense') }}</a> / {{ $titles[$type] }}</div>
            <h1 class="ds-page-header__title">{{ $titles[$type] }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Capital in') }} <strong>৳ {{ number_format($totalCapital, 2) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Withdrawn') }} <strong>৳ {{ number_format($totalWithdrawal, 2) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Net capital') }} <strong>৳ {{ number_format($netCapital, 2) }}</strong></span>
            <a href="{{ route('shareholder-transactions.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add capital') }}</a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Transaction type') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['type' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $type === $key ? 'is-active' : '' }} {{ $tabCounts[$key] === 0 && $type !== $key ? 'ds-tab--empty' : '' }}" @if($type === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('shareholder-transactions.index') }}" class="ds-toolbar" role="search">
            @if($type !== 'all')<input type="hidden" name="type" value="{{ $type }}">@endif
            <select name="shareholder_id" class="ds-input" aria-label="{{ __('Shareholder') }}">
                <option value="">{{ __('All shareholders') }}</option>
                @foreach ($shareholders as $sh)
                    <option value="{{ $sh->id }}" @selected(request('shareholder_id') == $sh->id)>{{ $sh->name }}</option>
                @endforeach
            </select>
            <input type="text" name="from" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('from') }}" placeholder="{{ __('From dd/mm/yyyy') }}" aria-label="{{ __('From date') }}" autocomplete="off">
            <input type="text" name="to" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('to') }}" placeholder="{{ __('To dd/mm/yyyy') }}" aria-label="{{ __('To date') }}" autocomplete="off">
            <button type="submit" class="ds-btn ds-btn--primary">{{ __('Filter') }}</button>
            @if($hasFilters)<a href="{{ route('shareholder-transactions.index', $type !== 'all' ? ['type' => $type] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
            @if($type !== 'all')
                <span class="ds-toolbar__note">{{ __(':type total', ['type' => $tabs[$type]]) }}: <strong>৳ {{ number_format($typeTotals[$type], 2) }}</strong></span>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th data-stack-title>{{ __('Shareholder / category') }}</th>
                        <th>{{ __('Method') }}</th>
                        <th>{{ __('Recorded by') }}</th>
                        <th class="ds-num">{{ __('Amount (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $txn)
                        @php
                            $party = match ($txn->type) {
                                'income' => $txn->incomeCategory->name ?? null,
                                'expense' => $txn->expenseCategory->name ?? null,
                                default => $txn->shareholder->name ?? null,
                            };
                        @endphp
                        <tr>
                            <td class="ds-nowrap">
                                {{ optional($txn->transaction_date)->format('d M Y') ?: '—' }}
                                @if($txn->reference_no)<span class="ds-sub">{{ $txn->reference_no }}</span>@endif
                            </td>
                            <td><span class="ds-tag {{ $tagClass[$txn->type] ?? '' }}">{{ $tabs[$txn->type] ?? ucfirst($txn->type) }}</span></td>
                            <td style="min-width: 200px; max-width: 420px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $party ?? '—' }}</span>
                                @if($txn->description)<span class="ds-sub">{{ \Illuminate\Support\Str::limit($txn->description, 100) }}</span>@endif
                            </td>
                            <td class="ds-nowrap">{{ $txn->payment_method ?? '—' }}</td>
                            <td class="ds-nowrap">{{ $txn->recorder->name ?? '—' }}</td>
                            <td class="ds-num {{ $isIn($txn->type) ? 'ds-in' : 'ds-out' }}" style="font-weight: var(--fw-semibold);">
                                {{ $isIn($txn->type) ? '' : '−' }}{{ number_format($txn->amount, 2) }}
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('shareholder-transactions.voucher', $txn->id) }}" target="_blank" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-print" aria-hidden="true"></i>{{ __('Voucher') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $txn->reference_no ?? $party ?? __('transaction')])">
                                    <x-row-actions.item href="{{ route('shareholder-transactions.edit', $txn->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    <x-row-actions.item action="{{ route('shareholder-transactions.destroy', $txn->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this transaction?') }}" confirm-action="{{ __('Delete transaction') }}" confirm-cancel="{{ __('Keep transaction') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                @if($hasFilters)
                                    {{ __('No transactions match these filters.') }}
                                @elseif($type === 'capital')
                                    {{ __('No capital recorded yet.') }} <a href="{{ route('shareholder-transactions.create') }}">{{ __('Add capital') }}</a>
                                @else
                                    {{ __('No transactions yet.') }}
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="ds-pager-row">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
