@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'teacher' => __('Teacher'),
        'staff' => __('Staff'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('hr.hub') }}">{{ __('HR') }}</a> / <a href="{{ route('hr.leave.index') }}">{{ __('Leave requests') }}</a> / {{ __('Balances') }}</div>
            <h1 class="ds-page-header__title">{{ __('Leave balances') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $search !== '' ? __('Active employees (filtered)') : __('Active employees') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            @if($withoutBalance > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('No leave set') }} <strong>{{ number_format($withoutBalance) }}</strong></span>
            @endif
            <a href="{{ route('hr.leave.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('New request') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Employee type') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['employee_type' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $type === $key ? 'is-active' : '' }}" @if($type === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($type !== 'all')<input type="hidden" name="employee_type" value="{{ $type }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search employees') }}" placeholder="{{ __('Search by name or employee ID') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Search') }}</button>
            @if($search !== '')
                <a href="{{ route('hr.leave.balances', $type !== 'all' ? ['employee_type' => $type] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
            <span class="ds-toolbar__note">{{ __('Days left of the total allowed') }}</span>
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Employee') }}</th>
                        @foreach($leaveTypes as $t)
                            <th class="ds-num">{{ __(ucfirst($t)) }}</th>
                        @endforeach
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        @php
                            $bal = $emp->leaveBalances->keyBy('leave_type');
                            $totals = $emp->leaveBalances->mapWithKeys(fn ($b) => [$b->leave_type => ['total' => (int) $b->total_leave, 'used' => (int) $b->used_leave]]);
                        @endphp
                        <tr>
                            <td style="min-width: 200px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $emp->name }}</span>
                                <span class="ds-sub">{{ collect([$emp->employee_id, $emp->designation?->name])->filter()->implode(' · ') }}</span>
                            </td>
                            @foreach($leaveTypes as $t)
                                <td class="ds-num">
                                    @if(isset($bal[$t]))
                                        <span class="{{ $bal[$t]->remaining_leave > 0 ? '' : 'ds-out' }}" style="font-weight: var(--fw-semibold);">{{ $bal[$t]->remaining_leave }}</span><span class="ds-muted"> / {{ $bal[$t]->total_leave }}</span>
                                        @if($bal[$t]->used_leave > 0)
                                            <span class="ds-sub">{{ __(':n used', ['n' => $bal[$t]->used_leave]) }}</span>
                                        @endif
                                    @else
                                        <span class="ds-muted">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="ds-actions">
                                <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm"
                                        data-balance-dialog
                                        data-employee="{{ $emp->id }}"
                                        data-name="{{ $emp->name }}"
                                        data-balances='@json($totals)'><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Set') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($leaveTypes) + 2 }}" class="ds-table__empty">
                                @if($search !== '' || $type !== 'all')
                                    {{ __('No active employees match these filters.') }}
                                @else
                                    {{ __('No active employees.') }}
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="ds-pager-row">{{ $employees->links() }}</div>
        @endif
    </div>
</div>

{{-- One dialog for every row: the button fills in the employee and their current totals. --}}
<div class="modal fade" id="balanceDialog" tabindex="-1" aria-labelledby="balanceDialogTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content ds-card">
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="balanceDialogTitle">{{ __('Set leave balance') }}</h2>
                    <span class="ds-sub" id="balanceDialogName"></span>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="{{ route('hr.leave.balances.set') }}" id="balanceDialogForm">
                @csrf
                <input type="hidden" name="employee_id" id="balanceDialogEmployee">
                <div class="ds-section">
                    <div class="ds-form-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="balanceDialogType">{{ __('Leave type') }} <b>*</b></label>
                            <select name="leave_type" id="balanceDialogType" class="ds-input" required>
                                @foreach($leaveTypes as $t)
                                    <option value="{{ $t }}">{{ __(ucfirst($t)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="balanceDialogTotal">{{ __('Total days allowed') }} <b>*</b></label>
                            <input type="number" name="total_leave" id="balanceDialogTotal" class="ds-input" min="0" max="365" required>
                            <span class="ds-field__hint" id="balanceDialogHint"></span>
                        </div>
                    </div>
                </div>
                <div class="ds-card__footer" style="display: flex; justify-content: flex-end; gap: var(--sp-2);">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="ds-btn ds-btn--primary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    let balances = {};
    const typeSelect = document.getElementById('balanceDialogType');
    const total = document.getElementById('balanceDialogTotal');
    const hint = document.getElementById('balanceDialogHint');

    // Show the current total for the chosen type, and stop the total going below
    // the days already used (the server refuses that too).
    function fillForType() {
        const current = balances[typeSelect.value] || { total: '', used: 0 };
        total.value = current.total;
        total.min = current.used || 0;
        hint.textContent = current.used > 0
            ? @json(__(':n day(s) already used. The total can\'t be lower.')).replace(':n', current.used)
            : '';
    }

    $(typeSelect).on('change', fillForType);

    $(document).on('click', '[data-balance-dialog]', function () {
        balances = JSON.parse(this.dataset.balances || '{}');
        if (Array.isArray(balances)) balances = {};
        document.getElementById('balanceDialogEmployee').value = this.dataset.employee;
        document.getElementById('balanceDialogName').textContent = this.dataset.name || '';
        typeSelect.value = typeSelect.options[0].value;
        if (window.refreshSelect2) window.refreshSelect2(typeSelect);
        fillForType();
        $('#balanceDialog').modal('show');
    });
})();
</script>
@endsection
