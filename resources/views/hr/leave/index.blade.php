@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'pending' => __('Pending'),
        'approved' => __('Approved'),
        'rejected' => __('Rejected'),
    ];
    $statusTags = [
        'pending' => ['ds-tag--warning', __('Pending')],
        'approved' => ['ds-tag--success', __('Approved')],
        'rejected' => ['ds-tag--danger', __('Rejected')],
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('hr.hub') }}">{{ __('HR') }}</a> / {{ __('Leave requests') }}</div>
            <h1 class="ds-page-header__title">{{ __('Leave requests') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip {{ $tabCounts['pending'] > 0 ? 'ds-stat-chip--warning' : '' }}">{{ __('Waiting for a decision') }} <strong>{{ number_format($tabCounts['pending']) }}</strong></span>
            @if($pendingDays > 0)
                <span class="ds-stat-chip">{{ __('Days asked for') }} <strong>{{ number_format($pendingDays) }}</strong></span>
            @endif
            <span class="ds-stat-chip">{{ __('On leave today') }} <strong>{{ number_format($onLeaveToday) }}</strong></span>
            <a href="{{ route('hr.leave.balances') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-balance-scale" aria-hidden="true"></i>{{ __('Balances') }}</a>
            <a href="{{ route('hr.leave.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('New request') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Leave status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <select name="employee_id" class="ds-input ds-toolbar__grow" aria-label="{{ __('Employee') }}">
                <option value="">{{ __('All employees') }}</option>
                @foreach($employees as $e)
                    <option value="{{ $e->id }}" @selected(request('employee_id') == $e->id)>{{ $e->name }} ({{ $e->employee_id }})</option>
                @endforeach
            </select>
            <select name="leave_type" class="ds-input" aria-label="{{ __('Leave type') }}">
                <option value="">{{ __('All leave types') }}</option>
                @foreach($leaveTypes as $t)
                    <option value="{{ $t }}" @selected(request('leave_type') === $t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('hr.leave.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Employee') }}</th>
                        <th>{{ __('Leave type') }}</th>
                        <th>{{ __('Dates') }}</th>
                        <th class="ds-num">{{ __('Days') }}</th>
                        <th>{{ __('Reason') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $r)
                        @php
                            [$tagClass, $tagLabel] = $statusTags[$r->status] ?? ['', ucfirst((string) $r->status)];
                            $emp = $r->employee;
                            $empName = $emp?->name ?? __('Deleted employee');
                            $sameDay = $r->date_from->isSameDay($r->date_to);
                        @endphp
                        <tr>
                            <td style="min-width: 200px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $empName }}</span>
                                <span class="ds-sub">{{ collect([$emp?->employee_id, $emp?->designation?->name])->filter()->implode(' · ') }}</span>
                            </td>
                            <td><span class="ds-tag">{{ ucfirst($r->leave_type) }}</span></td>
                            <td class="ds-nowrap">
                                {{ $r->date_from->format('d M Y') }}@unless($sameDay) – {{ $r->date_to->format('d M Y') }}@endunless
                            </td>
                            <td class="ds-num">{{ number_format($r->total_days) }}</td>
                            <td style="max-width: 320px;">
                                <span title="{{ $r->reason }}">{{ \Illuminate\Support\Str::limit($r->reason, 70) }}</span>
                                @if($r->status === 'rejected' && $r->rejection_reason)
                                    <span class="ds-sub">{{ __('Rejected: :reason', ['reason' => \Illuminate\Support\Str::limit($r->rejection_reason, 70)]) }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="ds-tag {{ $tagClass }}">{{ $tagLabel }}</span>
                                @if($r->status !== 'pending' && $r->approver)
                                    <span class="ds-sub">{{ __('by :name', ['name' => $r->approver->name]) }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                @if($r->status === 'pending' && $emp)
                                    <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm"
                                            data-leave-dialog="approve"
                                            data-action="{{ route('hr.leave.approve', $r->id) }}"
                                            data-employee="{{ $emp->id }}"
                                            data-level="{{ $emp->designation?->hierarchy_level ?? '' }}"
                                            data-label="{{ __(':name · :type · :days day(s)', ['name' => $empName, 'type' => ucfirst($r->leave_type), 'days' => $r->total_days]) }}"><i class="fas fa-check" aria-hidden="true"></i>{{ __('Approve') }}</button>
                                    <x-row-actions :label="__('More actions for :name', ['name' => $empName])">
                                        <x-row-actions.item icon="fa-times" danger
                                            data-leave-dialog="reject"
                                            data-action="{{ route('hr.leave.reject', $r->id) }}"
                                            data-employee="{{ $emp->id }}"
                                            data-level="{{ $emp->designation?->hierarchy_level ?? '' }}"
                                            data-label="{{ __(':name · :type · :days day(s)', ['name' => $empName, 'type' => ucfirst($r->leave_type), 'days' => $r->total_days]) }}">{{ __('Reject') }}</x-row-actions.item>
                                    </x-row-actions>
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No leave requests match these filters.') }}
                                @else
                                    {{ __('No leave requests yet.') }} <a href="{{ route('hr.leave.create') }}">{{ __('Record a request') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="ds-pager-row">{{ $requests->links() }}</div>
        @endif
    </div>
</div>

{{-- One dialog for every row: the button fills in the action, the mode and the request. --}}
<div class="modal fade" id="leaveDialog" tabindex="-1" aria-labelledby="leaveDialogTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content ds-card">
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="leaveDialogTitle">{{ __('Approve leave') }}</h2>
                    <span class="ds-sub" id="leaveDialogLabel"></span>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="" id="leaveDialogForm">
                @csrf
                @method('PATCH')
                <div class="ds-section">
                    <div class="ds-field">
                        <label class="ds-field__label" for="leaveDialogApprover">{{ __('Decided by') }} <b>*</b></label>
                        <select name="approver_id" id="leaveDialogApprover" class="ds-input" required>
                            <option value="">{{ __('Select employee') }}</option>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}" data-level="{{ $e->designation?->hierarchy_level ?? '' }}">{{ $e->name }}{{ $e->designation ? ' (' . $e->designation->name . ')' : '' }}</option>
                            @endforeach
                        </select>
                        <span class="ds-field__hint" id="leaveDialogApproverHint">{{ __('Only employees senior to the applicant can approve.') }}</span>
                    </div>
                    <div class="ds-field" id="leaveDialogReasonField" style="margin-top: var(--sp-3);">
                        <label class="ds-field__label" for="leaveDialogReason">{{ __('Reason for rejecting') }} <b>*</b></label>
                        <textarea name="rejection_reason" id="leaveDialogReason" class="ds-input" rows="2" maxlength="1000"></textarea>
                    </div>
                </div>
                <div class="ds-card__footer" style="display: flex; justify-content: flex-end; gap: var(--sp-2);">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="ds-btn ds-btn--primary" id="leaveDialogSubmit">{{ __('Approve') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const select = document.getElementById('leaveDialogApprover');
    const everyone = Array.from(select.options).filter(option => option.value).map(option => option.cloneNode(true));
    const text = {
        approve: { title: @json(__('Approve leave')), submit: @json(__('Approve')), hint: @json(__('Only employees senior to the applicant can approve.')) },
        reject: { title: @json(__('Reject leave')), submit: @json(__('Reject')), hint: @json(__('Only employees senior to the applicant can reject.')) },
    };

    $(document).on('click', '[data-leave-dialog]', function () {
        const mode = this.dataset.leaveDialog === 'reject' ? 'reject' : 'approve';
        const level = this.dataset.level === '' ? null : Number(this.dataset.level);
        const applicant = this.dataset.employee;

        // Offer only people who can decide: not the applicant, and senior to them
        // (a lower hierarchy level). The server checks this again.
        Array.from(select.options).forEach(option => { if (option.value) option.remove(); });
        everyone
            .filter(option => option.value !== applicant)
            .filter(option => level === null || (option.dataset.level !== '' && Number(option.dataset.level) < level))
            .forEach(option => select.appendChild(option.cloneNode(true)));
        select.value = select.options.length === 2 ? select.options[1].value : '';
        if (window.refreshSelect2) window.refreshSelect2(select);

        const reasonField = document.getElementById('leaveDialogReasonField');
        const reason = document.getElementById('leaveDialogReason');
        reasonField.hidden = mode !== 'reject';
        reason.required = mode === 'reject';
        reason.disabled = mode !== 'reject';
        reason.value = '';

        const submit = document.getElementById('leaveDialogSubmit');
        submit.textContent = text[mode].submit;
        submit.classList.toggle('ds-btn--primary', mode === 'approve');
        submit.classList.toggle('ds-btn--danger', mode === 'reject');
        document.getElementById('leaveDialogTitle').textContent = text[mode].title;
        document.getElementById('leaveDialogApproverHint').textContent = select.options.length > 1
            ? text[mode].hint
            : @json(__('No active employee is senior to the applicant. Check the designation levels.'));

        document.getElementById('leaveDialogForm').action = this.dataset.action;
        document.getElementById('leaveDialogLabel').textContent = this.dataset.label || '';
        $('#leaveDialog').modal('show');
    });
})();
</script>
@endsection
