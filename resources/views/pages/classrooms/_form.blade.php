{{-- Form page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $classroom = $classroom ?? null;
    $isEdit = (bool) $classroom;
@endphp

<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('classrooms.update', $classroom->id) : route('classrooms.store') }}">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / <a href="{{ route('classrooms.index') }}">{{ __('Classrooms') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $isEdit ? __('Edit classroom') : __('Create classroom') }}</h1>
            </div>
            <div class="ds-page-header__actions" style="align-items:center">
                <a class="ds-btn ds-btn--secondary" href="{{ route('classrooms.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Create classroom') }}</button>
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
                <h2 class="ds-section__title">{{ __('Room') }}</h2>
                <div class="ds-form-grid">
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="name_en">{{ __('Name (English)') }} <b>*</b></label>
                        <input id="name_en" name="name_en" class="ds-input @error('name_en') is-invalid @enderror" required value="{{ old('name_en', $classroom?->name_en) }}" placeholder="{{ __('e.g. Room 101') }}">
                        @error('name_en')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="name_bn">{{ __('Name (Bangla)') }} <b>*</b></label>
                        <input id="name_bn" name="name_bn" class="ds-input @error('name_bn') is-invalid @enderror" required value="{{ old('name_bn', $classroom?->name_bn) }}">
                        @error('name_bn')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="capacity">{{ __('Capacity') }}</label>
                        <input id="capacity" type="number" min="0" name="capacity" class="ds-input @error('capacity') is-invalid @enderror" value="{{ old('capacity', $classroom?->capacity) }}" placeholder="{{ __('Seats (optional)') }}">
                        @error('capacity')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="location">{{ __('Location') }}</label>
                        <input id="location" name="location" class="ds-input @error('location') is-invalid @enderror" value="{{ old('location', $classroom?->location) }}" placeholder="{{ __('Building / floor / note') }}">
                        @error('location')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
