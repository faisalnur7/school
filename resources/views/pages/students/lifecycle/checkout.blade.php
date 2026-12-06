@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="bg-gradient-to-br from-red-600 to-red-800 rounded-2xl p-8 mb-6 flex items-center gap-5">
        <i class="fas fa-sign-out-alt text-white text-5xl opacity-80"></i>
        <div>
            <h3 class="text-white text-3xl font-bold m-0">Student Checkout</h3>
            <p class="text-red-200 text-sm mt-1 mb-0">Transfer, graduate, withdraw, expel, or mark a student as a dropout</p>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4 flex items-center gap-2">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
    @endif

    {{-- Filter --}}
    <div class="bg-white rounded-2xl shadow p-5 mb-5">
        <form method="GET" action="{{ route('students.checkout') }}">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="lifecycle-checkout-academic-session-id" class="form-label text-sm font-medium text-slate-600">Session</label>
                    <select id="lifecycle-checkout-academic-session-id" name="academic_session_id" class="form-control form-control-sm">
                        <option value="">Select Session</option>
                        @foreach($sessions as $s)
                        <option value="{{ $s->id }}" @selected(request('academic_session_id') == $s->id)>{{ $s->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lifecycle-checkout-school-class-id" class="form-label text-sm font-medium text-slate-600">Class</label>
                    <select id="lifecycle-checkout-school-class-id" name="school_class_id" class="form-control form-control-sm">
                        <option value="">Select Class</option>
                        @foreach($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>{{ $c->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lifecycle-checkout-student-cid" class="form-label text-sm font-medium text-slate-600">Student ID</label>
                    <input id="lifecycle-checkout-student-cid"
                        type="text"
                        name="student_cid"
                        value="{{ request('student_cid') }}"
                        class="form-control form-control-sm"
                        placeholder="Enter Student ID">
                </div>
                <div>
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg w-full font-medium text-nowrap">
                        <i class="fas fa-search mr-1"></i> Load Students
                    </button>
                </div>
            </div>
        </form>
    </div>

    @if($errors->any() && ! $students->contains('id', (int) old('_rec_id')))
    <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
        @foreach($errors->all() as $e)<p class="mb-0">{{ $e }}</p>@endforeach
    </div>
    @endif

    @php
        // "Mark as dropout" on the student profile opens this page with ?type=dropout.
        $presetType = old('checkout_type', request('type') === 'dropout' ? 'dropout' : '');
        $dropoutReasons = \App\Models\DropoutReason::forDropdown(old('dropout_reason_id'));
        $openFormFor = old('_rec_id') ?: ($presetType === 'dropout' && $students->count() === 1 ? $students->first()->id : null);
    @endphp

    @if($students->isNotEmpty())
    <div class="space-y-4">
        @foreach($students as $rec)
        @php $hasDues = $rec->totalDue > 0; @endphp
        <div class="bg-white rounded-2xl shadow overflow-hidden border {{ $hasDues ? 'border-red-200' : 'border-transparent' }}">
            {{-- Student Row --}}
            <div class="flex items-center justify-between p-4 gap-4 flex-wrap">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 font-bold text-sm flex-shrink-0">
                        {{ strtoupper(substr($rec->student->full_name_en, 0, 2)) }}
                    </div>
                    <div>
                        <p class="font-semibold text-slate-800 mb-0">{{ $rec->student->full_name_en }}</p>
                        <p class="text-xs text-slate-400 mb-0">CID: {{ $rec->student->student_cid }} &bull; Roll: {{ $rec->roll }} &bull; Section: {{ $rec->section->name_en ?? '—' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    @if($hasDues)
                    <span class="inline-flex items-center gap-1 bg-red-100 text-red-700 text-xs font-semibold px-3 py-1 rounded-full">
                        <i class="fas fa-exclamation-triangle"></i>
                        Due: ৳{{ number_format($rec->totalDue, 2) }}
                    </span>
                    <a href="{{ route('fees.collect_payment', ['student_id' => $rec->student_id]) }}" class="btn btn-sm btn-warning">
                        <i class="fas fa-money-bill mr-1"></i> Pay Fees
                    </a>
                    @else
                    <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full">
                        <i class="fas fa-check-circle"></i> No Dues
                    </span>
                    @endif
                    <button type="button"
                        class="btn btn-sm btn-danger"
                        onclick="toggleCheckout({{ $rec->id }})">
                        <i class="fas fa-sign-out-alt mr-1"></i> Checkout
                    </button>
                </div>
            </div>

            {{-- Pending Fees Detail --}}
            @if($hasDues)
            <div class="border-t border-red-100 bg-red-50 px-4 py-3">
                <p class="text-xs font-semibold text-red-700 mb-2"><i class="fas fa-list mr-1"></i> Pending Fees (must be cleared before checkout)</p>
                <div class="overflow-x-auto">
                    <table class="table table-sm mb-0 text-xs">
                        <thead>
                            <tr class="bg-red-100">
                                <th>Fee</th>
                                <th>Due Date</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Paid</th>
                                <th class="text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rec->pendingFees as $fee)
                            @php $balance = max(0, $fee->amount - ($fee->scholarship_discount ?? 0) - ($fee->paid_amount ?? 0)); @endphp
                            <tr>
                                <td>{{ $fee->feeSet->name ?? '—' }}</td>
                                <td>{{ $fee->due_date ? $fee->due_date->format('d M Y') : '—' }}</td>
                                <td class="text-right">৳{{ number_format($fee->amount, 2) }}</td>
                                <td class="text-right">৳{{ number_format($fee->paid_amount ?? 0, 2) }}</td>
                                <td class="text-right font-semibold text-red-600">৳{{ number_format($balance, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-red-100 font-bold">
                                <td colspan="4" class="text-right">Total Due</td>
                                <td class="text-right text-red-700">৳{{ number_format($rec->totalDue, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endif

            <div id="checkout-{{ $rec->id }}" class="{{ $openFormFor == $rec->id ? '' : 'hidden' }} border-t border-slate-100 bg-slate-50 px-4 py-4 js-checkout-form" data-rec="{{ $rec->id }}">
                <form method="POST" action="{{ route('students.checkout.store', $rec->id) }}">
                    @csrf
                    @if($errors->any() && old('_rec_id') == $rec->id)
                    <div class="bg-red-100 border border-red-300 text-red-700 px-3 py-2 rounded mb-3 text-sm">
                        @foreach($errors->all() as $e)<p class="mb-0">{{ $e }}</p>@endforeach
                    </div>
                    @endif
                    <input type="hidden" name="_rec_id" value="{{ $rec->id }}">
                    @if($hasDues)
                    <div class="bg-yellow-50 border border-yellow-300 text-yellow-800 px-3 py-2 rounded mb-3 text-sm js-not-dropout">
                        This student has pending dues (৳{{ number_format($rec->totalDue, 2) }}). To continue checkout now, enable Immediate Checkout below. Remaining unpaid fees will be unassigned.
                    </div>
                    @endif
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        <div>
                            <label class="form-label text-xs font-semibold">Checkout Type <span class="text-red-500">*</span></label>
                            <select name="checkout_type" class="form-control form-control-sm js-checkout-type" required>
                                <option value="">Select Type</option>
                                @foreach(['transferred' => 'Transferred', 'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn', 'expelled' => 'Expelled', 'dropout' => 'Dropout (not attending)'] as $value => $label)
                                <option value="{{ $value }}" @selected($openFormFor == $rec->id && $presetType === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label text-xs font-semibold"><span class="js-date-label">Checkout Date</span> <span class="text-red-500">*</span></label>
                            <input type="date" name="checkout_date" value="{{ old('_rec_id') == $rec->id ? old('checkout_date', date('Y-m-d')) : date('Y-m-d') }}" class="form-control form-control-sm js-checkout-date" required>
                        </div>
                        <div class="js-dropout-only hidden">
                            <label class="form-label text-xs font-semibold" for="last-attended-{{ $rec->id }}">Last day attended</label>
                            <input id="last-attended-{{ $rec->id }}" type="date" name="last_attended_date" value="{{ old('_rec_id') == $rec->id ? old('last_attended_date') : '' }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="js-dropout-only hidden mt-3">
                        <label class="form-label text-xs font-semibold" for="dropout-reason-{{ $rec->id }}">{{ __('Dropout reason') }} <span class="text-red-500">*</span></label>
                        <select id="dropout-reason-{{ $rec->id }}" name="dropout_reason_id" class="form-control form-control-sm js-dropout-reason">
                            <option value="">{{ __('Select reason') }}</option>
                            @foreach($dropoutReasons as $dropoutReason)
                            <option value="{{ $dropoutReason->id }}" @selected(old('_rec_id') == $rec->id && (string) old('dropout_reason_id') === (string) $dropoutReason->id)>{{ $dropoutReason->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-3">
                        <label class="form-label text-xs font-semibold" for="notes-{{ $rec->id }}"><span class="js-notes-label">Notes</span></label>
                        <input id="notes-{{ $rec->id }}" type="text" name="notes" maxlength="1000" value="{{ old('_rec_id') == $rec->id ? old('notes') : '' }}" class="form-control form-control-sm js-checkout-notes" placeholder="Optional notes">
                    </div>
                    <div class="js-dropout-only hidden mt-3">
                        @if($rec->pendingFees->isNotEmpty())
                        <p class="text-xs font-semibold text-slate-600 mb-1">What happens to the unpaid fees</p>
                        <div class="overflow-x-auto">
                            <table class="table table-sm mb-0 text-xs bg-white">
                                <thead><tr class="bg-slate-100"><th>Fee</th><th>Due Date</th><th class="text-right">Balance</th><th>After dropout</th></tr></thead>
                                <tbody>
                                    @foreach($rec->pendingFees as $fee)
                                    @php $balance = max(0, $fee->amount - ($fee->scholarship_discount ?? 0) - ($fee->paid_amount ?? 0)); @endphp
                                    <tr class="js-fee-row" data-due="{{ $fee->due_date?->format('Y-m-d') }}" data-partly-paid="{{ (float) ($fee->paid_amount ?? 0) > 0 ? 1 : 0 }}" data-balance="{{ $balance }}">
                                        <td>{{ $fee->feeSet->name ?? '—' }}</td>
                                        <td>{{ $fee->due_date ? $fee->due_date->format('d M Y') : '—' }}</td>
                                        <td class="text-right">৳{{ number_format($balance, 2) }}</td>
                                        <td class="js-fee-fate"></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="text-xs text-slate-600 mt-2 mb-0">Still owed: <strong>৳<span class="js-owed">0.00</span></strong> · Switched off: <strong>৳<span class="js-off">0.00</span></strong>. Switched-off fees come back on if the student is restored.</p>
                        @else
                        <p class="text-xs text-slate-600 mb-0">No unpaid fees. Nothing changes in fees.</p>
                        @endif
                    </div>
                    @if($hasDues)
                    <div class="mt-3 js-not-dropout">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="immediate_checkout" value="1">
                            <span>Immediate Checkout (unassign all remaining unpaid fees)</span>
                        </label>
                    </div>
                    @endif
                    <div class="flex gap-2 mt-3">
                        <button type="submit" class="btn btn-sm btn-danger"
                            data-confirm="{{ __('Check out :name?', ['name' => $rec->student->full_name_en]) }}" data-confirm-action="{{ __('Check out student') }}" data-confirm-cancel="{{ __('Not now') }}">
                            <i class="fas fa-check mr-1"></i> <span class="js-confirm-label">Confirm Checkout</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="toggleCheckout({{ $rec->id }})">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
    </div>

    @elseif(request()->hasAny(['academic_session_id', 'school_class_id', 'student_cid']))
    <div class="bg-white rounded-2xl shadow p-8 text-center text-slate-400">
        <i class="fas fa-users text-4xl mb-3 opacity-40"></i>
        <p>No active students found for the selected filters.</p>
    </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
function toggleCheckout(id) {
    const row = document.getElementById('checkout-' + id);
    row.classList.toggle('hidden');
}

// Dropout shows its own fields and a preview of which unpaid fees stay owed and which are switched off.
(function () {
    const money = (n) => n.toFixed(2);
    function refresh(form) {
        const isDropout = form.querySelector('.js-checkout-type').value === 'dropout';
        form.querySelectorAll('.js-dropout-only').forEach((el) => el.classList.toggle('hidden', !isDropout));
        form.querySelectorAll('.js-not-dropout').forEach((el) => el.classList.toggle('hidden', isDropout));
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
            row.classList.toggle('text-slate-400', switchedOff);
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
