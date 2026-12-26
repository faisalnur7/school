@extends('layouts.master')

@section('contents')
{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    <form method="POST" action="{{ route('certificates.store') }}">
        @csrf
        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('institute.hub') }}">{{ __('Settings') }}</a> / <a href="{{ route('certificates.index') }}">{{ __('Certificate types') }}</a></div>
                <h1 class="ds-page-header__title">{{ __('Add certificate type') }}</h1>
            </div>
            <div class="ds-stat-chips">
                <a href="{{ route('certificates.index') }}" class="ds-btn ds-btn--secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="ds-btn ds-btn--primary">{{ __('Save and design') }}</button>
            </div>
        </header>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="ds-card">
            <div class="ds-section">
                <div class="ds-field">
                    <label class="ds-field__label" for="certificate-name">{{ __('Name') }} <b>*</b></label>
                    <input id="certificate-name" type="text" name="name" value="{{ old('name') }}" class="ds-input" maxlength="255" required autofocus>
                </div>
                <div class="ds-field">
                    <label class="ds-field__label" for="certificate-description">{{ __('Description') }}</label>
                    <textarea id="certificate-description" name="description" rows="3" class="ds-input" maxlength="1000">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
