{{-- Add / edit shareholder, compact form style (docs/design/compact-admin-ui.md). $shareholder: null when adding. --}}
@php
    $isEdit = (bool) $shareholder;
    $title = $isEdit ? __('Edit shareholder') : __('Add shareholder');
@endphp

<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('shareholders.update', $shareholder->id) : route('shareholders.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('financials.hub') }}">{{ __('Income & Expense') }}</a> / <a href="{{ route('shareholders.index') }}">{{ __('Shareholders') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $title }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ route('shareholders.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Add shareholder') }}</button>
            </div>
        </header>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-card">
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Shareholder details') }}</h2>
                <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                    <div class="ds-field">
                        <label class="ds-field__label" for="shareholderName">{{ __('Full name') }} <b>*</b></label>
                        <input id="shareholderName" type="text" name="name" class="ds-input @error('name') is-invalid @enderror" required maxlength="255"
                               value="{{ old('name', $shareholder?->name) }}" autocomplete="off" autofocus>
                        @error('name')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="shareholderPhone">{{ __('Mobile number') }}</label>
                        <input id="shareholderPhone" type="tel" name="phone" class="ds-input @error('phone') is-invalid @enderror" maxlength="20"
                               value="{{ old('phone', $shareholder?->phone) }}" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel">
                        @error('phone')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="shareholderEmail">{{ __('Email') }}</label>
                        <input id="shareholderEmail" type="email" name="email" class="ds-input @error('email') is-invalid @enderror" maxlength="255"
                               value="{{ old('email', $shareholder?->email) }}" placeholder="name@example.com" autocomplete="email">
                        @error('email')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="ds-field" style="margin-top: var(--sp-3);">
                    <label class="ds-field__label" for="shareholderAddress">{{ __('Address') }}</label>
                    <textarea id="shareholderAddress" name="address" class="ds-input @error('address') is-invalid @enderror" rows="2" maxlength="500" placeholder="{{ __('House, road, area, district') }}">{{ old('address', $shareholder?->address) }}</textarea>
                    @error('address')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>
            </div>
            @unless($isEdit)
                <div class="ds-section ds-muted" style="font-size: var(--fs-sm);">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    {{ __('After adding the shareholder, record their investment with "Add capital" on the Shareholders list.') }}
                </div>
            @endunless
        </div>
    </form>
</div>
