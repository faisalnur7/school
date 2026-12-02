{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
<header class="ds-page-header" style="margin-bottom: var(--sp-3);">
    <div>
        <div class="ds-crumb"><a href="{{ route('financials.hub') }}">{{ __('Income & Expense') }}</a> / {{ __('Income categories') }}</div>
        <h1 class="ds-page-header__title">{{ __('Income categories') }}</h1>
    </div>
    <div class="ds-stat-chips">
        <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($categories->total()) }}</strong></span>
        <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($activeCount) }}</strong></span>
        @if($categories->total() - $activeCount > 0)
            <span class="ds-stat-chip">{{ __('Inactive') }} <strong>{{ number_format($categories->total() - $activeCount) }}</strong></span>
        @endif
        <a href="{{ route('income-categories.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add category') }}</a>
    </div>
</header>

<div class="ds-card">
    <div class="ds-table-wrap">
        <table class="ds-table ds-table--compact">
            <thead>
                <tr>
                    <th data-stack-title>{{ __('Category') }}</th>
                    <th>{{ __('Description') }}</th>
                    <th class="ds-num">{{ __('Incomes') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th class="ds-actions">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td style="min-width: 180px;">
                            <span style="font-weight: var(--fw-semibold);">{{ $category->name }}</span>
                            <span class="ds-sub">{{ $category->slug }}</span>
                        </td>
                        <td class="{{ $category->description ? '' : 'ds-muted' }}" style="max-width: 420px;">{{ $category->description ? \Illuminate\Support\Str::limit($category->description, 90) : '—' }}</td>
                        <td class="ds-num">{{ number_format($category->incomes_count) }}</td>
                        <td>
                            <span class="ds-tag {{ $category->is_active ? 'ds-tag--success' : '' }}">{{ $category->is_active ? __('Active') : __('Inactive') }}</span>
                        </td>
                        <td class="ds-actions">
                            <a href="{{ route('income-categories.edit', $category->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                            <x-row-actions :label="__('More actions for :name', ['name' => $category->name])">
                                <x-row-actions.item href="{{ route('incomes.index', ['category' => $category->id]) }}" icon="fa-list">{{ __('View incomes') }}</x-row-actions.item>
                                <x-row-actions.item action="{{ route('income-categories.destroy', $category->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this income category?') }}" confirm-action="{{ __('Delete income category') }}" confirm-cancel="{{ __('Keep income category') }}">{{ __('Delete') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="ds-table__empty">{{ __('No income categories yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($categories->hasPages())
        <div class="ds-pager-row">{{ $categories->links() }}</div>
    @endif
</div>
