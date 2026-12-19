{{-- Form page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $session = $session ?? null;
    $isEdit = (bool) $session;
@endphp

<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('sessions.update', $session->id) : route('sessions.store') }}">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / <a href="{{ route('sessions.index') }}">{{ __('Sessions') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $isEdit ? __('Edit session') : __('Create session') }}</h1>
            </div>
            <div class="ds-page-header__actions" style="align-items:center">
                <a class="ds-btn ds-btn--secondary" href="{{ route('sessions.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Create session') }}</button>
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
                <h2 class="ds-section__title">{{ __('Session') }}</h2>
                <div class="ds-form-grid">
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="name_en">{{ __('Name (English)') }} <b>*</b></label>
                        <input id="name_en" name="name_en" class="ds-input @error('name_en') is-invalid @enderror" required value="{{ old('name_en', $session?->name_en) }}" placeholder="{{ __('e.g. 2027') }}" @unless($isEdit) autofocus @endunless>
                        @error('name_en')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="name_bn">{{ __('Name (Bangla)') }} <b>*</b></label>
                        <input id="name_bn" name="name_bn" class="ds-input @error('name_bn') is-invalid @enderror" required value="{{ old('name_bn', $session?->name_bn) }}">
                        @error('name_bn')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
                @if($isEdit)
                    <label class="ds-check-row" for="status">
                        <input type="checkbox" id="status" name="status" value="1" @checked(old('status', $session->status))>
                        {{ __('Active') }}
                    </label>
                @else
                    <p class="ds-muted" style="margin: var(--sp-3) 0 0; font-size: var(--fs-sm);">{{ __('A new session starts as active. You can switch it off later.') }}</p>
                @endif
            </div>
        </div>
    </form>
</div>
