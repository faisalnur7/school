{{-- Admission form-fee payment modal. Used on the applications list and on the application review page. --}}
<div class="modal fade js-admission-payment-modal" id="paymentModal{{ $application->id }}" tabindex="-1" role="dialog"
    aria-labelledby="paymentModalLabel{{ $application->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content ds-card">
            <div class="ds-card__header">
                <h2 class="ds-card__title" id="paymentModalLabel{{ $application->id }}">Get Admission Form Payment</h2>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="{{ route('admissions.applications.collect-payment', $application) }}">
                @csrf
                <div class="modal-body ds-section">
                    <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
                        <div>
                            <small class="ds-muted d-block">Applicant</small>
                            <strong>{{ $application->applicant_data['full_name_en'] ?? $application->full_name_en ?? '-' }}</strong>
                        </div>
                        <div class="text-right">
                            <small class="ds-muted d-block">Application</small>
                            <strong>{{ $application->application_number }}</strong>
                        </div>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label">Admission Form Price (৳)</label>
                        <input type="text" class="ds-input js-payment-price" value="{{ number_format((float) $application->exam?->form_fee, 2, '.', '') }}" readonly>
                        <small class="ds-field__hint">Discounts reduce the amount recorded under the Admission Form income category.</small>
                    </div>
                    <div class="form-row">
                        <div class="ds-field col-md-6">
                            <label class="ds-field__label" for="paymentDiscount{{ $application->id }}">Discount (৳)</label>
                            <input id="paymentDiscount{{ $application->id }}" type="number" name="discount_amount"
                                    class="ds-input js-payment-discount" value="0" min="0" max="{{ (int) floor((float) $application->exam?->form_fee) }}" step="1" inputmode="numeric">
                        </div>
                        <div class="ds-field col-md-6">
                            <label class="ds-field__label" for="paymentTotal{{ $application->id }}">Total to pay (৳)</label>
                            <input id="paymentTotal{{ $application->id }}" type="text" class="ds-input js-payment-total" value="{{ number_format((float) $application->exam?->form_fee, 2, '.', '') }}" readonly>
                        </div>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="paymentReference{{ $application->id }}">Payment reference</label>
                        <input id="paymentReference{{ $application->id }}" type="text" name="payment_reference"
                            class="ds-input" placeholder="Receipt or transaction number">
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="paymentRemarks{{ $application->id }}">Remarks</label>
                        <textarea id="paymentRemarks{{ $application->id }}" name="remarks" rows="2"
                            class="ds-input" placeholder="Optional note"></textarea>
                    </div>
                </div>
                <div class="ds-card__footer ds-modal-footer">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="ds-btn ds-btn--primary">
                        <i class="fas fa-check mr-1"></i> Confirm Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@once
<script>
    // Delegated so it works for every payment modal on the page, including ones rendered after this script.
    (function () {
        var updateTotal = function (discount) {
            var modal = discount.closest('.js-admission-payment-modal');
            if (!modal) return;
            var price = modal.querySelector('.js-payment-price');
            var total = modal.querySelector('.js-payment-total');
            if (!price || !total) return;
            var gross = parseFloat(price.value) || 0;
            var deduction = Math.min(Math.max(parseInt(discount.value, 10) || 0, 0), Math.floor(gross));
            discount.value = deduction;
            total.value = (gross - deduction).toFixed(2);
        };
        ['input', 'change'].forEach(function (type) {
            document.addEventListener(type, function (event) {
                if (event.target.matches && event.target.matches('.js-admission-payment-modal .js-payment-discount')) {
                    updateTotal(event.target);
                }
            });
        });
    })();
</script>
@endonce
