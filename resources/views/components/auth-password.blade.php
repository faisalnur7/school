{{-- Password box for the sign-in pages: lock icon, show/hide button, inline error.
     The toggle script lives in x-auth-split. Put a link beside the label with the `aside` slot. --}}
@props(['name' => 'password', 'label' => __('Password'), 'autocomplete' => 'current-password', 'aside' => null])

@php($fieldId = $attributes->get('id', $name))

<div class="auth-field">
    <div class="auth-label-row">
        <label for="{{ $fieldId }}" class="auth-label">{{ $label }}</label>
        {{ $aside }}
    </div>
    <div class="auth-input-wrap @error($name) is-invalid @enderror">
        <svg class="auth-input-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="9" width="12" height="8.5" rx="1.5"/><path d="M6.5 9V6.5a3.5 3.5 0 0 1 7 0V9"/><path d="M10 12.5v2"/></svg>
        <input id="{{ $fieldId }}" type="password" name="{{ $name }}"
            class="auth-input" required autocomplete="{{ $autocomplete }}"
            @error($name) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror
            {{ $attributes->except(['id', 'class']) }}>
        <button type="button" class="auth-reveal" data-password-toggle aria-label="{{ __('Show password') }}" aria-pressed="false"
            data-label-show="{{ __('Show password') }}" data-label-hide="{{ __('Hide password') }}">
            <svg class="auth-reveal__show" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1.5 10S4.5 4.5 10 4.5 18.5 10 18.5 10 15.5 15.5 10 15.5 1.5 10 1.5 10Z"/><circle cx="10" cy="10" r="2.5"/></svg>
            <svg class="auth-reveal__hide" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.2 4.7A8.6 8.6 0 0 1 10 4.5c5.5 0 8.5 5.5 8.5 5.5a14 14 0 0 1-2.1 2.8M5.2 5.9A14.3 14.3 0 0 0 1.5 10s3 5.5 8.5 5.5a8.2 8.2 0 0 0 4.1-1.1"/><path d="M8.2 8.2a2.5 2.5 0 0 0 3.6 3.6"/><path d="M2.5 2.5l15 15"/></svg>
        </button>
    </div>
    @error($name)
        <p id="{{ $fieldId }}-error" class="auth-error">{{ $message }}</p>
    @enderror
</div>
