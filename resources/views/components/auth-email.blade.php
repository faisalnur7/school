{{-- Email box for the sign-in pages: envelope icon and inline error. --}}
@props(['value' => null, 'label' => __('Email address')])

<div class="auth-field">
    <label for="email" class="auth-label">{{ $label }}</label>
    <div class="auth-input-wrap @error('email') is-invalid @enderror">
        <svg class="auth-input-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="1.5"/><path d="M3 5.5l7 5.5 7-5.5"/></svg>
        <input id="email" type="email" name="email" value="{{ $value }}"
            class="auth-input" placeholder="name@school.edu" required autocomplete="username"
            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            {{ $attributes->except('class') }}>
    </div>
    @error('email')
        <p id="email-error" class="auth-error">{{ $message }}</p>
    @enderror
</div>
