@extends('layouts.master')

@section('contents')
@php
    $canSell = auth()->user()?->hasPermission('sell_admission_forms');
    $formFee = $activeExam ? (float) $activeExam->form_fee : 0;
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    @if($soldSale)
        <div class="alert alert-success border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between" role="status" style="gap: var(--sp-2);">
            <span>
                <i class="fas fa-check-circle mr-1" aria-hidden="true"></i>
                {!! __('Form :number sold for :class · ৳:amount added to Hand Cash as “Admission Form” income.', [
                    'number' => '<strong>' . e($soldSale->form_number) . '</strong>',
                    'class' => '<strong>' . e($soldSale->schoolClass?->name_en) . '</strong>',
                    'amount' => e(number_format((float) $soldSale->amount, 2)),
                ]) !!}
            </span>
            <a href="{{ route('admissions.form-sales.receipt', $soldSale) }}" target="_blank" rel="noopener" class="ds-btn ds-btn--secondary ds-btn--sm">
                <i class="fas fa-print" aria-hidden="true"></i>{{ __('Print receipt') }}
            </a>
        </div>
    @endif

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / {{ __('Form sales') }}</div>
            <h1 class="ds-page-header__title">{{ __('Form sales') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Sold') }} <strong>{{ number_format($soldCount) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Today') }} <strong>{{ number_format($todayCount) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Collected') }} <strong>৳{{ number_format($collected, 2) }}</strong></span>
            @if($canSell)
                @if($activeExam && $formFee > 0)
                    <button type="button" class="ds-btn ds-btn--primary" data-toggle="modal" data-target="#sellFormModal">
                        <i class="fas fa-plus" aria-hidden="true"></i>{{ __('Sell form') }}
                    </button>
                @else
                    <span class="ds-muted" style="font-size: var(--fs-sm);">{{ __('Set up an active admission exam with a form fee to sell forms.') }}</span>
                @endif
            @endif
        </div>
    </header>

    <div class="ds-card">
        @if($byClass->isNotEmpty())
            <div class="ds-toolbar" aria-label="{{ __('Forms sold by class') }}">
                <span class="ds-muted" style="font-size: var(--fs-sm);">{{ __('By class') }}</span>
                @foreach($classes as $class)
                    @if($byClass->has($class->id))
                        <span class="ds-tag">{{ $class->name_en }} <strong>{{ number_format($byClass[$class->id]) }}</strong></span>
                    @endif
                @endforeach
            </div>
        @endif

        <form method="GET" action="{{ route('admissions.form-sales') }}" class="ds-toolbar" role="search">
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow"
                aria-label="{{ __('Search form sales') }}" placeholder="{{ __('Form no., buyer or phone') }}">
            <select name="academic_session_id" class="ds-input" aria-label="{{ __('Session') }}">
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected($sessionId == $session->id)>{{ __('Session') }} {{ $session->name_en }}</option>
                @endforeach
            </select>
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <input type="date" name="sold_on" value="{{ $soldOn }}" class="ds-input" style="width: auto; max-width: 180px;" aria-label="{{ __('Sold on') }}">
            <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-search" aria-hidden="true"></i>{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('admissions.form-sales', ['academic_session_id' => $sessionId]) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Form no.') }}</th>
                        <th>{{ __('Class') }}</th>
                        <th>{{ __('Buyer') }}</th>
                        <th>{{ __('Paid') }}</th>
                        <th>{{ __('Sold by') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                        <tr>
                            <td>
                                <span class="ds-ref">{{ $sale->form_number }}</span>
                                <span class="ds-sub">{{ $sale->sold_at->format('d M Y, h:i A') }}</span>
                            </td>
                            <td>{{ $sale->schoolClass?->name_en ?? '—' }}</td>
                            <td>
                                {{ $sale->buyer_name ?: '—' }}
                                @if($sale->buyer_phone)<span class="ds-sub">{{ $sale->buyer_phone }}</span>@endif
                            </td>
                            <td class="ds-nowrap">
                                @if($sale->isCancelled())
                                    <span class="ds-tag ds-tag--danger">{{ __('Cancelled') }}</span>
                                    <span class="ds-sub" title="{{ $sale->cancel_reason }}">{{ \Illuminate\Support\Str::limit($sale->cancel_reason, 40) }}</span>
                                @else
                                    ৳{{ number_format((float) $sale->amount, 2) }}
                                    @if((float) $sale->discount_amount > 0)
                                        <span class="ds-sub">{{ __('৳:amount discount', ['amount' => number_format((float) $sale->discount_amount)]) }}</span>
                                    @endif
                                @endif
                            </td>
                            <td>{{ $sale->seller?->name ?? '—' }}</td>
                            <td class="ds-actions">
                                @unless($sale->isCancelled())
                                    <a href="{{ route('admissions.form-sales.receipt', $sale) }}" target="_blank" rel="noopener" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Receipt') }}</a>
                                    @if($canSell)
                                        <x-row-actions :label="__('More actions for :number', ['number' => $sale->form_number])">
                                            <x-row-actions.item icon="fa-ban" data-toggle="modal" data-target="#cancelSaleModal{{ $sale->id }}">{{ __('Cancel sale') }}</x-row-actions.item>
                                        </x-row-actions>
                                    @endif
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                {{ $hasFilters ? __('No form sales match these filters.') : __('No forms sold in this session yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sales->hasPages())
            <div class="ds-pager-row">{{ $sales->links() }}</div>
        @endif
    </div>
</div>

@if($canSell && $activeExam && $formFee > 0)
    <div class="modal fade js-form-sale-modal" id="sellFormModal" tabindex="-1" role="dialog" aria-labelledby="sellFormModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow">
                <form method="POST" action="{{ route('admissions.form-sales.store') }}">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="sellFormModalLabel">{{ __('Sell admission form') }}</h5>
                            <small class="ds-muted">{{ __('Form no. :number is given on save', ['number' => $nextFormNumber]) }}</small>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="saleSession">{{ __('Session') }}</label>
                                <input id="saleSession" type="text" class="form-control" value="{{ $activeExam->academicSession?->name_en }}" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="saleClass">{{ __('Class') }} <span class="text-danger">*</span></label>
                                <select id="saleClass" name="school_class_id" class="form-control" required>
                                    <option value="">{{ __('Select class') }}</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}" @selected(old('school_class_id') == $class->id)>{{ $class->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="saleBuyer">{{ __('Buyer name') }}</label>
                                <input id="saleBuyer" type="text" name="buyer_name" value="{{ old('buyer_name') }}" maxlength="255" class="form-control" placeholder="{{ __('Optional') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="salePhone">{{ __('Phone') }}</label>
                                <input id="salePhone" type="text" name="buyer_phone" value="{{ old('buyer_phone') }}" maxlength="30" class="form-control" inputmode="tel" placeholder="{{ __('Optional') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="saleFee">{{ __('Form fee') }}</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">৳</span></div>
                                    <input id="saleFee" type="text" class="form-control js-sale-fee" value="{{ number_format($formFee, 2, '.', '') }}" readonly>
                                </div>
                                <small class="form-text text-muted">{{ __('From “:exam”', ['exam' => $activeExam->name]) }}</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="saleDiscount">{{ __('Discount') }}</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">৳</span></div>
                                    <input id="saleDiscount" type="number" name="discount_amount" value="{{ old('discount_amount', 0) }}" min="0" max="{{ (int) floor($formFee) }}" step="1" inputmode="numeric" class="form-control js-sale-discount">
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded" style="background: var(--c-surface-muted);">
                            <span>{{ __('Cash received · Hand Cash') }}</span>
                            <strong>৳<span class="js-sale-total">{{ number_format($formFee, 2, '.', '') }}</span></strong>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-check" aria-hidden="true"></i>{{ __('Save sale') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

@if($canSell)
    @foreach($sales as $sale)
        @unless($sale->isCancelled())
            <div class="modal fade" id="cancelSaleModal{{ $sale->id }}" tabindex="-1" role="dialog" aria-labelledby="cancelSaleModalLabel{{ $sale->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content border-0 shadow">
                        <form method="POST" action="{{ route('admissions.form-sales.cancel', $sale) }}">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title" id="cancelSaleModalLabel{{ $sale->id }}">{{ __('Cancel form :number?', ['number' => $sale->form_number]) }}</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span aria-hidden="true">&times;</span></button>
                            </div>
                            <div class="modal-body">
                                <p class="mb-3">{{ __('The ৳:amount income is reversed and the report stops counting this form. The form number stays, marked Cancelled.', ['amount' => number_format((float) $sale->amount, 2)]) }}</p>
                                <label for="cancelReason{{ $sale->id }}">{{ __('Reason') }} <span class="text-danger">*</span></label>
                                <input id="cancelReason{{ $sale->id }}" type="text" name="cancel_reason" maxlength="500" class="form-control" required placeholder="{{ __('e.g. wrong class chosen') }}">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Keep sale') }}</button>
                                <button type="submit" class="ds-btn ds-btn--danger">{{ __('Cancel sale') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endunless
    @endforeach
@endif
@endsection

@section('scripts')
<script>
    (function () {
        var update = function (discount) {
            var modal = discount.closest('.js-form-sale-modal');
            if (!modal) return;
            var gross = parseFloat(modal.querySelector('.js-sale-fee').value) || 0;
            var value = Math.min(Math.max(parseInt(discount.value, 10) || 0, 0), Math.floor(gross));
            modal.querySelector('.js-sale-total').textContent = (gross - value).toFixed(2);
        };
        ['input', 'change'].forEach(function (type) {
            document.addEventListener(type, function (event) {
                if (event.target.matches && event.target.matches('.js-form-sale-modal .js-sale-discount')) update(event.target);
            });
        });
        @if($errors->hasAny(['school_class_id', 'buyer_name', 'buyer_phone', 'discount_amount']))
            if (window.jQuery) jQuery(function () { jQuery('#sellFormModal').modal('show'); });
        @endif
    })();
</script>
@endsection
