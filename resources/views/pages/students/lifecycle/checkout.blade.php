@extends('layouts.master')

@section('contents')
{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    @if(session('success'))
        <div class="ds-alert-inline" role="status" style="margin-bottom: var(--sp-3); background: var(--c-success-soft); color: var(--c-success);">{{ session('success') }}</div>
    @endif

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Checkout') }}</div>
            <h1 class="ds-page-header__title">{{ __('Student Checkout') }}</h1>
        </div>
        @if($students->isNotEmpty())
            <div class="ds-stat-chips">
                <span class="ds-stat-chip">{{ __('Students') }} <strong>{{ number_format($students->count()) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--danger">{{ __('With dues') }} <strong>{{ number_format($students->filter(fn ($r) => $r->totalDue > 0)->count()) }}</strong></span>
            </div>
        @endif
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('students.checkout') }}" class="ds-toolbar">
            <select id="lifecycle-checkout-academic-session-id" name="academic_session_id" class="ds-input" aria-label="{{ __('Session') }}">
                <option value="">{{ __('Select Session') }}</option>
                @foreach($sessions as $s)
                    <option value="{{ $s->id }}" @selected(request('academic_session_id') == $s->id)>{{ $s->name_en }}</option>
                @endforeach
            </select>
            <select id="lifecycle-checkout-school-class-id" name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('Select Class') }}</option>
                @foreach($classes as $c)
                    <option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>{{ $c->name_en }}</option>
                @endforeach
            </select>
            <input id="lifecycle-checkout-student-cid" type="search" name="student_cid" value="{{ request('student_cid') }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Student ID') }}" placeholder="{{ __('Or enter a Student ID') }}">
            <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-search mr-1" aria-hidden="true"></i> {{ __('Load Students') }}</button>
        </form>

    @if($errors->any() && ! $students->contains('id', (int) old('_rec_id')))
        <div class="ds-alert-inline" role="alert" style="margin: var(--sp-3);">
            @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    @php
        // "Mark as dropout" on the student profile opens this page with ?type=dropout.
        $presetType = old('checkout_type', request('type') === 'dropout' ? 'dropout' : '');
        $dropoutReasons = \App\Models\DropoutReason::forDropdown(old('dropout_reason_id'));
        $openFormFor = old('_rec_id') ?: ($presetType === 'dropout' && $students->count() === 1 ? $students->first()->id : null);
    @endphp

    @if($students->isNotEmpty())
    <div>
        @foreach($students as $rec)
        @php $hasDues = $rec->totalDue > 0; @endphp
        <div style="border-bottom: 1px solid var(--c-border);">
            {{-- Student Row --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: var(--sp-3); padding: 7px var(--sp-3);">
                <div class="ds-person">
                    <span class="ds-avatar">{{ mb_strtoupper(mb_substr($rec->student->full_name_en, 0, 1)) }}</span>
                    <span><span class="ds-person__name">{{ $rec->student->full_name_en }}</span><span class="ds-sub">{{ $rec->student->student_cid }} · {{ __('Roll') }} {{ $rec->roll }} · {{ $rec->section->name_en ?? '—' }}</span></span>
                </div>
                <div class="d-flex flex-wrap align-items-center" style="gap: var(--sp-2);">
                    @if($hasDues)
                        <span class="ds-tag ds-tag--danger">{{ __('Due') }} ৳{{ number_format($rec->totalDue, 2) }}</span>
                        <a href="{{ route('fees.collect_payment', ['student_id' => $rec->student_id]) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Collect fee') }}</a>
                    @else
                        <span class="ds-tag ds-tag--success">{{ __('No dues') }}</span>
                    @endif
                    <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" aria-controls="checkout-{{ $rec->id }}" onclick="toggleCheckout({{ $rec->id }})">
                        <i class="fas fa-sign-out-alt mr-1" aria-hidden="true"></i> {{ __('Check out') }}
                    </button>
                </div>
            </div>

            {{-- Pending Fees Detail --}}
            {{-- Pending fees stay folded so the list stays short. --}}
            @if($hasDues)
            <details class="px-3 pb-2" @if($openFormFor == $rec->id) open @endif>
                <summary class="ds-muted" style="cursor: pointer; font-size: var(--fs-xs);">{{ __(':count pending fee(s), to clear before checkout', ['count' => $rec->pendingFees->count()]) }}</summary>
                <div class="overflow-x-auto">
                    <table class="ds-table ds-table--compact" data-no-stack>
                        <thead>
                            <tr>
                                <th>Fee</th>
                                <th>Due Date</th>
                                <th class="ds-num">Amount</th>
                                <th class="ds-num">Paid</th>
                                <th class="ds-num">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rec->pendingFees as $fee)
                            @php $balance = max(0, $fee->amount - ($fee->scholarship_discount ?? 0) - ($fee->paid_amount ?? 0)); @endphp
                            <tr>
                                <td>{{ $fee->feeSet->name ?? '—' }}</td>
                                <td>{{ $fee->due_date ? $fee->due_date->format('d M Y') : '—' }}</td>
                                <td class="ds-num">৳{{ number_format($fee->amount, 2) }}</td>
                                <td class="ds-num">৳{{ number_format($fee->paid_amount ?? 0, 2) }}</td>
                                <td class="ds-num ds-out">৳{{ number_format($balance, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="ds-num">Total Due</td>
                                <td class="ds-num ds-out">৳{{ number_format($rec->totalDue, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </details>
            @endif

            <div id="checkout-{{ $rec->id }}" class="{{ $openFormFor == $rec->id ? '' : 'd-none' }} ds-section js-checkout-form" style="background: var(--c-surface-muted);" data-rec="{{ $rec->id }}">
                <form method="POST" action="{{ route('students.checkout.store', $rec->id) }}">
                    @csrf
                    @if($errors->any() && old('_rec_id') == $rec->id)
                    <div class="ds-alert-inline mb-3" role="alert">
                        @foreach($errors->all() as $e)<p class="mb-0">{{ $e }}</p>@endforeach
                    </div>
                    @endif
                    <input type="hidden" name="_rec_id" value="{{ $rec->id }}">
                    @if($hasDues)
                    <div class="ds-alert-inline mb-3 js-not-dropout">
                        This student has pending dues (৳{{ number_format($rec->totalDue, 2) }}). To continue checkout now, enable Immediate Checkout below. Remaining unpaid fees will be unassigned.
                    </div>
                    @endif
                    <div class="ds-form-grid">
                        <div>
                            <label class="ds-field__label">Checkout Type <span class="ds-out">*</span></label>
                            <select name="checkout_type" class="ds-input js-checkout-type" required>
                                <option value="">Select Type</option>
                                @foreach(['transferred' => 'Transferred', 'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn', 'expelled' => 'Expelled', 'dropout' => 'Dropout (not attending)'] as $value => $label)
                                <option value="{{ $value }}" @selected($openFormFor == $rec->id && $presetType === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ds-field__label"><span class="js-date-label">Checkout Date</span> <span class="ds-out">*</span></label>
                            <input type="date" name="checkout_date" value="{{ old('_rec_id') == $rec->id ? old('checkout_date', date('Y-m-d')) : date('Y-m-d') }}" class="ds-input js-checkout-date" required>
                        </div>
                        <div class="js-dropout-only d-none">
                            <label class="ds-field__label" for="last-attended-{{ $rec->id }}">Last day attended</label>
                            <input id="last-attended-{{ $rec->id }}" type="date" name="last_attended_date" value="{{ old('_rec_id') == $rec->id ? old('last_attended_date') : '' }}" class="ds-input">
                        </div>
                    </div>
                    <div class="js-dropout-only d-none mt-3">
                        <label class="ds-field__label" for="dropout-reason-{{ $rec->id }}">{{ __('Dropout reason') }} <span class="ds-out">*</span></label>
                        <select id="dropout-reason-{{ $rec->id }}" name="dropout_reason_id" class="ds-input js-dropout-reason">
                            <option value="">{{ __('Select reason') }}</option>
                            @foreach($dropoutReasons as $dropoutReason)
                            <option value="{{ $dropoutReason->id }}" @selected(old('_rec_id') == $rec->id && (string) old('dropout_reason_id') === (string) $dropoutReason->id)>{{ $dropoutReason->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-3">
                        <label class="ds-field__label" for="notes-{{ $rec->id }}"><span class="js-notes-label">Notes</span></label>
                        <input id="notes-{{ $rec->id }}" type="text" name="notes" maxlength="1000" value="{{ old('_rec_id') == $rec->id ? old('notes') : '' }}" class="ds-input js-checkout-notes" placeholder="Optional notes">
                    </div>
                    <div class="js-dropout-only d-none mt-3">
                        @if($rec->pendingFees->isNotEmpty())
                        <p class="ds-section__title mb-1">What happens to the unpaid fees</p>
                        <div class="overflow-x-auto">
                            <table class="ds-table ds-table--compact" data-no-stack>
                                <thead><tr><th>Fee</th><th>Due Date</th><th class="ds-num">Balance</th><th>After dropout</th></tr></thead>
                                <tbody>
                                    @foreach($rec->pendingFees as $fee)
                                    @php $balance = max(0, $fee->amount - ($fee->scholarship_discount ?? 0) - ($fee->paid_amount ?? 0)); @endphp
                                    <tr class="js-fee-row" data-due="{{ $fee->due_date?->format('Y-m-d') }}" data-partly-paid="{{ (float) ($fee->paid_amount ?? 0) > 0 ? 1 : 0 }}" data-balance="{{ $balance }}">
                                        <td>{{ $fee->feeSet->name ?? '—' }}</td>
                                        <td>{{ $fee->due_date ? $fee->due_date->format('d M Y') : '—' }}</td>
                                        <td class="ds-num">৳{{ number_format($balance, 2) }}</td>
                                        <td class="js-fee-fate"></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="ds-sub mt-2 mb-0">Still owed: <strong>৳<span class="js-owed">0.00</span></strong> · Switched off: <strong>৳<span class="js-off">0.00</span></strong>. Switched-off fees come back on if the student is restored.</p>
                        @else
                        <p class="ds-sub mb-0">No unpaid fees. Nothing changes in fees.</p>
                        @endif
                    </div>
                    @if($hasDues)
                    <div class="mt-3 js-not-dropout">
                        <label class="ds-check-row">
                            <input type="checkbox" name="immediate_checkout" value="1">
                            <span>Immediate Checkout (unassign all remaining unpaid fees)</span>
                        </label>
                    </div>
                    @endif
                    <div class="d-flex justify-content-end mt-3" style="gap: var(--sp-2);">
                        <button type="submit" class="ds-btn ds-btn--primary ds-btn--sm"
                            data-confirm="{{ __('Check out :name?', ['name' => $rec->student->full_name_en]) }}" data-confirm-action="{{ __('Check out student') }}" data-confirm-cancel="{{ __('Not now') }}">
                            <i class="fas fa-check mr-1"></i> <span class="js-confirm-label">Confirm Checkout</span>
                        </button>
                        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" onclick="toggleCheckout({{ $rec->id }})">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
    </div>

    @elseif(request()->hasAny(['academic_session_id', 'school_class_id', 'student_cid']))
        <div class="ds-table__empty">{{ __('No active students found for the selected filters.') }}</div>
    @else
        <div class="ds-table__empty">{{ __('Choose a session and class, or enter a Student ID. Then transfer, graduate, withdraw, expel or mark as dropout.') }}</div>
    @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
function toggleCheckout(id) {
    const row = document.getElementById('checkout-' + id);
    row.classList.toggle('d-none');
}

// Dropout shows its own fields and a preview of which unpaid fees stay owed and which are switched off.
(function () {
    const money = (n) => n.toFixed(2);
    function refresh(form) {
        const isDropout = form.querySelector('.js-checkout-type').value === 'dropout';
        form.querySelectorAll('.js-dropout-only').forEach((el) => el.classList.toggle('d-none', !isDropout));
        form.querySelectorAll('.js-not-dropout').forEach((el) => el.classList.toggle('d-none', isDropout));
        form.querySelector('.js-date-label').textContent = isDropout ? 'Dropout Date' : 'Checkout Date';
        form.querySelector('.js-notes-label').textContent = isDropout ? @json(__('Note (optional)')) : 'Notes';
        const reason = form.querySelector('.js-dropout-reason');
        if (reason) reason.required = isDropout;
        form.querySelector('.js-confirm-label').textContent = isDropout ? 'Mark as dropout' : 'Confirm Checkout';
        const notes = form.querySelector('.js-checkout-notes');
        notes.placeholder = isDropout ? 'e.g. Absent since 21 Aug, guardian not reachable' : 'Optional notes';
        const immediate = form.querySelector('input[name="immediate_checkout"]');
        if (immediate && isDropout) immediate.checked = false;
        if (!isDropout) return;
        const date = form.querySelector('.js-checkout-date').value;
        let owed = 0, off = 0;
        form.querySelectorAll('.js-fee-row').forEach((row) => {
            const balance = parseFloat(row.dataset.balance) || 0;
            const switchedOff = row.dataset.due && date && row.dataset.due > date && row.dataset.partlyPaid !== '1';
            row.querySelector('.js-fee-fate').textContent = switchedOff ? 'Switched off' : (row.dataset.partlyPaid === '1' && row.dataset.due > date ? 'Stays (partly paid)' : 'Stays as due');
            row.classList.toggle('ds-muted', switchedOff);
            if (switchedOff) off += balance; else owed += balance;
        });
        const owedEl = form.querySelector('.js-owed'), offEl = form.querySelector('.js-off');
        if (owedEl) owedEl.textContent = money(owed);
        if (offEl) offEl.textContent = money(off);
    }
    document.addEventListener('change', (event) => {
        const form = event.target.closest && event.target.closest('.js-checkout-form');
        if (form && (event.target.matches('.js-checkout-type') || event.target.matches('.js-checkout-date'))) refresh(form);
    });
    // Select2 fires its change through jQuery, which a native listener doesn't hear.
    if (window.jQuery) {
        jQuery(document).on('change', '.js-checkout-type', function () { refresh(this.closest('.js-checkout-form')); });
    }
    document.querySelectorAll('.js-checkout-form').forEach(refresh);
})();
</script>
@endsection
