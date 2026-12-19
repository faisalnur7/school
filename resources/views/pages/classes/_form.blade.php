{{-- Form page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $class = $class ?? null;
    $isEdit = (bool) $class;
@endphp

<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('classes.update', $class->id) : route('classes.store') }}">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / <a href="{{ route('classes.index') }}">{{ __('Classes') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $isEdit ? __('Edit class') : __('Create class') }}</h1>
            </div>
            <div class="ds-page-header__actions" style="align-items:center">
                <a class="ds-btn ds-btn--secondary" href="{{ route('classes.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Create class') }}</button>
            </div>
        </header>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-card" style="max-width: 860px;">
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Class') }}</h2>
                <div class="ds-form-grid">
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="name_en">{{ __('Name (English)') }} <b>*</b></label>
                        <input id="name_en" name="name_en" class="ds-input @error('name_en') is-invalid @enderror" required value="{{ old('name_en', $class?->name_en) }}" placeholder="{{ __('e.g. Class Six') }}" @unless($isEdit) autofocus @endunless>
                        @error('name_en')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="name_bn">{{ __('Name (Bangla)') }} <b>*</b></label>
                        <input id="name_bn" name="name_bn" class="ds-input @error('name_bn') is-invalid @enderror" required value="{{ old('name_bn', $class?->name_bn) }}">
                        @error('name_bn')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="order">{{ __('Order') }} <b>*</b></label>
                        <input id="order" type="number" name="order" min="0" step="1" class="ds-input @error('order') is-invalid @enderror" required value="{{ old('order', $class?->order ?? 0) }}">
                        <p class="ds-muted" style="margin: 0; font-size: var(--fs-xs);">{{ __('Smaller numbers come first in lists.') }}</p>
                        @error('order')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <label class="ds-check-row" for="status">
                    <input type="checkbox" id="status" name="status" value="1" @checked(old('status', $isEdit ? $class->status : true))>
                    {{ __('Active') }}
                </label>
            </div>
        </div>
    </form>
</div>
