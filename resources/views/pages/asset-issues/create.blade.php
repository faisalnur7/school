@extends('layouts.master')

{{-- Form page in the compact style: see docs/design/compact-admin-ui.md ("Form") --}}
@section('contents')
@php
    $selectedAssetId = (string) old('asset_id', request('asset_id'));
    $types = ['Student' => __('Student'), 'Teacher' => __('Teacher'), 'Staff' => __('Staff'), 'Department' => __('Department'), 'Other' => __('Other')];
@endphp
<div class="container-fluid py-3">
    <form method="POST" action="{{ route('asset-issues.store') }}" id="issueForm">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / <a href="{{ route('asset-issues.index') }}">{{ __('Issue register') }}</a> / {{ __('New') }}</div>
                <h1 class="ds-page-header__title">{{ __('Issue asset') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ route('asset-issues.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit" @disabled($assets->isEmpty())><i class="fas fa-check" aria-hidden="true"></i>{{ __('Issue asset') }}</button>
            </div>
        </header>

        <x-flash />
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if($assets->isEmpty())
            <div class="ds-card">
                <div class="ds-section">
                    <p style="margin: 0;">{{ __('No active asset has units free to issue.') }}
                        <a href="{{ route('asset-purchases.create') }}">{{ __('Record a purchase') }}</a> {{ __('or') }}
                        <a href="{{ route('asset-issues.index', ['status' => 'issued']) }}">{{ __('record a return') }}</a>.</p>
                </div>
            </div>
        @else
            <div class="ds-card">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('What') }}</h2>
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        <div class="ds-field ds-field--wide @error('asset_id') has-error @enderror">
                            <label class="ds-field__label" for="issueAsset">{{ __('Asset') }} <b>*</b></label>
                            <select id="issueAsset" name="asset_id" class="ds-input @error('asset_id') is-invalid @enderror" required>
                                <option value="">{{ __('Select asset') }}</option>
                                @foreach($assets as $a)
                                    <option value="{{ $a->id }}" data-available="{{ $a->available_stock }}" @selected($selectedAssetId === (string) $a->id)>
                                        {{ $a->name }}{{ $a->category ? ' · ' . $a->category->name : '' }} ({{ __(':n free', ['n' => $a->available_stock]) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('asset_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="issueQuantity">{{ __('Quantity') }} <b>*</b></label>
                            <input id="issueQuantity" type="number" name="quantity" min="1" step="1" required
                                   class="ds-input @error('quantity') is-invalid @enderror" value="{{ old('quantity', 1) }}">
                            <p class="ds-field__hint" id="issueAvailableHint"></p>
                            @error('quantity')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Who and when') }}</h2>
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                        <div class="ds-field">
                            <label class="ds-field__label" for="issueTo">{{ __('Issued to') }} <b>*</b></label>
                            <input id="issueTo" type="text" name="issued_to" maxlength="255" required
                                   class="ds-input @error('issued_to') is-invalid @enderror" value="{{ old('issued_to') }}" placeholder="{{ __('Name of the person') }}">
                            @error('issued_to')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="issueToType">{{ __('Type') }}</label>
                            <select id="issueToType" name="issued_to_type" class="ds-input">
                                <option value="">{{ __('Not set') }}</option>
                                @foreach($types as $value => $label)
                                    <option value="{{ $value }}" @selected(old('issued_to_type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ds-field @error('department_id') has-error @enderror">
                            <label class="ds-field__label" for="issueDepartment">{{ __('Department') }} <b>*</b></label>
                            <select id="issueDepartment" name="department_id" class="ds-input @error('department_id') is-invalid @enderror" required>
                                <option value="">{{ __('Select department') }}</option>
                                @foreach($departments as $d)
                                    <option value="{{ $d->id }}" @selected((string) old('department_id') === (string) $d->id)>{{ $d->name }}</option>
                                @endforeach
                            </select>
                            @error('department_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="issueDate">{{ __('Issue date') }} <b>*</b></label>
                            <input id="issueDate" type="text" name="issue_date" datepicker datepicker-format="dd/mm/yyyy" autocomplete="off" required
                                   class="ds-input @error('issue_date') is-invalid @enderror" value="{{ old('issue_date', now()->format('d/m/Y')) }}" placeholder="dd/mm/yyyy">
                            @error('issue_date')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="ds-field" style="margin-top: var(--sp-3);">
                        <label class="ds-field__label" for="issueNotes">{{ __('Notes') }}</label>
                        <textarea id="issueNotes" name="notes" class="ds-input" rows="2" placeholder="{{ __('Condition, room, purpose…') }}">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>
        @endif
    </form>
</div>
@endsection

@section('scripts')
<script>
(function () {
    var asset = document.getElementById('issueAsset');
    var qty = document.getElementById('issueQuantity');
    var hint = document.getElementById('issueAvailableHint');
    if (!asset || !qty) { return; }
    var freeText = @json(__(':n free to issue'));

    function sync() {
        var option = asset.options[asset.selectedIndex];
        var available = option ? parseInt(option.getAttribute('data-available'), 10) : NaN;
        if (isNaN(available)) {
            qty.removeAttribute('max');
            hint.textContent = '';
            return;
        }
        qty.max = available;
        hint.textContent = freeText.replace(':n', available);
    }

    // The layout turns selects into Select2, which fires jQuery change events.
    $(asset).on('change', sync);
    sync();
})();
</script>
@endsection
