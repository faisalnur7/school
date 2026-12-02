<x-auth-split :top-label="__('Password help')">
    <span class="auth-eyebrow">{{ __('Forgot password') }}</span>
    <h1 class="auth-title">{{ __('Reset your password') }}</h1>
    <p class="auth-subtitle">
        {{ __('Enter the email address on your staff account. We’ll send you a link to choose a new password.') }}
    </p>

    @if (session('status'))
        <div class="auth-alert auth-alert--success" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
        @csrf

        <x-auth-email :value="old('email')" autofocus />

        <button type="submit" class="auth-submit">
            {{ __('Email me a reset link') }}
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
        </button>
    </form>

    <hr class="auth-divider">

    <p class="auth-note">{{ __('The link works for 60 minutes. If the email doesn’t arrive, check your spam folder or ask your school administrator to reset the password for you.') }}</p>

    <a href="{{ route('login') }}" class="auth-back">
        <span aria-hidden="true">&larr;</span> {{ __('Back to sign in') }}
    </a>
</x-auth-split>
