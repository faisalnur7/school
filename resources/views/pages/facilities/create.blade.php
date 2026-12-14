@extends('layouts.master')

{{-- Form page in the compact style: see docs/design/compact-admin-ui.md ("Form") --}}
@section('contents')
@php
    $methods = ['Cash' => __('Cash'), 'Bank Transfer' => __('Bank transfer'), 'Cheque' => __('Cheque'), 'Mobile Banking' => __('Mobile banking'), 'Other' => __('Other')];
    $statuses = ['confirmed' => __('Confirmed'), 'pending' => __('Pending'), 'cancelled' => __('Cancelled')];
    $accountOptions = [
        'Cash' => $handCashes->map(fn ($a) => ['id' => $a->id, 'label' => $a->label])->values(),
        'Bank Transfer' => $bankAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->bank_name . ' — ' . $a->account_number])->values(),
        'Mobile Banking' => $mobileAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->provider . ' — ' . $a->account_number])->values(),
    ];
    $accountOptions['Cheque'] = $accountOptions['Bank Transfer'];
@endphp
<div class="container-fluid py-3">
    <form method="POST" action="{{ route('facilities.bookings.store') }}" id="bookingForm">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / <a href="{{ route('facilities.bookings.index') }}">{{ __('Facility bookings') }}</a> / {{ __('New') }}</div>
                <h1 class="ds-page-header__title">{{ __('New booking') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ route('facilities.bookings.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ __('Save booking') }}</button>
            </div>
        </header>

        <x-flash />
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-split">
            <div class="ds-card ds-split__main">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Booking') }}</h2>
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        <div class="ds-field">
                            <label class="ds-field__label" for="bookingTitle">{{ __('Title') }} <b>*</b></label>
                            <input id="bookingTitle" type="text" name="title" maxlength="255" required
                                   class="ds-input @error('title') is-invalid @enderror" value="{{ old('title') }}" placeholder="{{ __('e.g. Wedding reception') }}">
                            @error('title')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="bookingFacility">{{ __('Facility') }} <b>*</b></label>
                            <input id="bookingFacility" type="text" name="facility_name" maxlength="255" required list="bookingFacilityList"
                                   class="ds-input @error('facility_name') is-invalid @enderror" value="{{ old('facility_name') }}" placeholder="{{ __('e.g. Main hall') }}">
                            <datalist id="bookingFacilityList">
                                @foreach($facilities as $name)<option value="{{ $name }}">@endforeach
                            </datalist>
                            @error('facility_name')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="bookingBookedBy">{{ __('Booked by') }}</label>
                            <input id="bookingBookedBy" type="text" name="booked_by" maxlength="255"
                                   class="ds-input @error('booked_by') is-invalid @enderror" value="{{ old('booked_by') }}" placeholder="{{ __('Name and phone') }}">
                            @error('booked_by')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('When') }}</h2>
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                        <div class="ds-field">
                            <label class="ds-field__label" for="bookingDate">{{ __('Date') }} <b>*</b></label>
                            <input id="bookingDate" type="text" name="booking_date" datepicker datepicker-format="dd/mm/yyyy" autocomplete="off" required
                                   class="ds-input @error('booking_date') is-invalid @enderror" value="{{ old('booking_date') }}" placeholder="dd/mm/yyyy">
                            @error('booking_date')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="bookingStart">{{ __('Start time') }}</label>
                            <input id="bookingStart" type="time" name="start_time" class="ds-input @error('start_time') is-invalid @enderror" value="{{ old('start_time') }}">
                            @error('start_time')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="bookingEnd">{{ __('End time') }}</label>
                            <input id="bookingEnd" type="time" name="end_time" class="ds-input @error('end_time') is-invalid @enderror" value="{{ old('end_time') }}">
                            @error('end_time')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="ds-field" style="margin-top: var(--sp-3);">
                        <label class="ds-field__label" for="bookingNotes">{{ __('Notes') }}</label>
                        <textarea id="bookingNotes" name="notes" class="ds-input" rows="2">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="ds-card ds-split__side">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Payment') }}</h2>
                    <div class="ds-form-grid" style="grid-template-columns: 1fr;">
                        <div class="ds-field">
                            <label class="ds-field__label" for="bookingAmount">{{ __('Amount (৳)') }} <b>*</b></label>
                            <input id="bookingAmount" type="number" name="amount" step="0.01" min="0" required
                                   class="ds-input @error('amount') is-invalid @enderror" value="{{ old('amount', 0) }}">
                            @error('amount')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field @error('status') has-error @enderror">
                            <label class="ds-field__label" for="bookingStatus">{{ __('Status') }} <b>*</b></label>
                            <select id="bookingStatus" name="status" class="ds-input" required>
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', 'confirmed') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="ds-field__hint">{{ __('Only a confirmed booking is recorded as income.') }}</p>
                        </div>
                        <div class="ds-field @error('payment_method') has-error @enderror">
                            <label class="ds-field__label" for="bookingMethod">{{ __('Payment method') }} <b>*</b></label>
                            <select id="bookingMethod" name="payment_method" class="ds-input" required>
                                @foreach($methods as $value => $label)
                                    <option value="{{ $value }}" @selected(old('payment_method', 'Cash') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ds-field @error('account_id') has-error @enderror" id="bookingAccountField" style="display: none;">
                            <label class="ds-field__label" for="bookingAccount">{{ __('Received into') }}</label>
                            <select id="bookingAccount" name="account_id" class="ds-input @error('account_id') is-invalid @enderror">
                                <option value="">{{ __('No account') }}</option>
                            </select>
                            <p class="ds-field__hint">{{ __('Choose the account the money went into so its balance updates.') }}</p>
                            @error('account_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
(function () {
    var accounts = @json($accountOptions);
    var initialAccount = @json((string) old('account_id', ''));
    var noAccount = @json(__('No account'));
    var method = document.getElementById('bookingMethod');
    var field = document.getElementById('bookingAccountField');
    var select = document.getElementById('bookingAccount');

    function fill(selected) {
        var list = accounts[method.value] || [];
        select.innerHTML = '';
        select.appendChild(new Option(noAccount, ''));
        list.forEach(function (account) {
            // new Option() sets text, so account names can't inject HTML.
            select.appendChild(new Option(account.label, account.id, false, String(account.id) === String(selected)));
        });
        // Preselect the only account, the usual case for cash.
        if (!selected && list.length === 1) { select.value = String(list[0].id); }
        field.style.display = list.length === 0 ? 'none' : '';
        $(select).trigger('change.select2');
    }

    $(method).on('change', function () { fill(''); });
    fill(initialAccount);
})();
</script>
@endsection
