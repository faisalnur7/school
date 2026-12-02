{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php $hasFilters = request()->filled('category') || request()->filled('from') || request()->filled('to'); @endphp

<header class="ds-page-header" style="margin-bottom: var(--sp-3);">
    <div>
        <div class="ds-crumb"><a href="{{ route('financials.hub') }}">{{ __('Income & Expense') }}</a> / {{ __('Incomes') }}</div>
        <h1 class="ds-page-header__title">{{ __('Incomes') }}</h1>
    </div>
    <div class="ds-stat-chips">
        <span class="ds-stat-chip">{{ __('Entries') }} <strong>{{ number_format($incomes->total()) }}</strong></span>
        <span class="ds-stat-chip ds-stat-chip--success">{{ $hasFilters ? __('Total (filtered)') : __('Total') }} <strong>৳ {{ number_format($total, 2) }}</strong></span>
        <a href="{{ route('incomes.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add income') }}</a>
    </div>
</header>

<div class="ds-card">
    <form method="GET" action="{{ route('incomes.index') }}" class="ds-toolbar" role="search">
        <select name="category" class="ds-input" aria-label="{{ __('Category') }}">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <input type="text" name="from" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
               value="{{ request('from') }}" placeholder="{{ __('From dd/mm/yyyy') }}" aria-label="{{ __('From date') }}" autocomplete="off">
        <input type="text" name="to" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
               value="{{ request('to') }}" placeholder="{{ __('To dd/mm/yyyy') }}" aria-label="{{ __('To date') }}" autocomplete="off">
        <button type="submit" class="ds-btn ds-btn--primary">{{ __('Filter') }}</button>
        @if($hasFilters)<a href="{{ route('incomes.index') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>@endif
    </form>

    <div class="ds-table-wrap">
        <table class="ds-table ds-table--compact">
            <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th data-stack-title>{{ __('Income') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Cash account') }}</th>
                    <th class="ds-num">{{ __('Amount (৳)') }}</th>
                    <th class="ds-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($incomes as $income)
                    <tr>
                        <td class="ds-nowrap">{{ $income->income_date->format('d M Y') }}</td>
                        <td style="min-width: 220px; max-width: 460px;">
                            <span style="font-weight: var(--fw-semibold);">{{ $income->title }}</span>
                            @if($income->attachment)<i class="fas fa-paperclip ds-muted" title="{{ __('Has attachment') }}" style="margin-left: 4px;"></i>@endif
                            @if($income->description)<span class="ds-sub">{{ \Illuminate\Support\Str::limit($income->description, 110) }}</span>@endif
                        </td>
                        <td><span class="ds-tag">{{ $income->category->name ?? '—' }}</span></td>
                        <td class="ds-nowrap">{{ $income->account_display_name }}</td>
                        <td class="ds-num ds-in" style="font-weight: var(--fw-semibold);">{{ number_format($income->amount, 2) }}</td>
                        <td class="ds-actions">
                            <a href="{{ route('incomes.voucher', $income->id) }}" target="_blank" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-print" aria-hidden="true"></i>{{ __('Voucher') }}</a>
                            <x-row-actions :label="__('More actions for :name', ['name' => $income->title])">
                                @if ($income->attachment)
                                    <x-row-actions.item href="{{ asset('storage/' . $income->attachment) }}" icon="fa-paperclip" target="_blank">{{ __('View attachment') }}</x-row-actions.item>
                                @endif
                                <x-row-actions.item href="{{ route('incomes.edit', $income->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('incomes.destroy', $income->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this income record?') }}" confirm-action="{{ __('Delete income record') }}" confirm-cancel="{{ __('Keep income record') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="ds-table__empty">{{ $hasFilters ? __('No income records match these filters.') : __('No income recorded yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($incomes->hasPages())
        <div class="ds-pager-row">{{ $incomes->links() }}</div>
    @endif
</div>
