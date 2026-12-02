<x-auth-split :top-label="__('Password help')">
    <span class="auth-eyebrow">{{ __('New password') }}</span>
    <h1 class="auth-title">{{ __('Choose a new password') }}</h1>
    <p class="auth-subtitle">
        {{ __('Pick a password you don’t use anywhere else. You’ll sign in with it from now on.') }}
    </p>

    <form method="POST" action="{{ route('password.store') }}" class="auth-form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-auth-email :value="old('email', $request->email)" />

        <x-auth-password :label="__('New password')" autocomplete="new-password" autofocus />

        <x-auth-password name="password_confirmation" :label="__('Confirm new password')" autocomplete="new-password" />

        <button type="submit" class="auth-submit">
            {{ __('Save new password') }}
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
        </button>
    </form>

    <hr class="auth-divider">

    <a href="{{ route('login') }}" class="auth-back">
        <span aria-hidden="true">&larr;</span> {{ __('Back to sign in') }}
    </a>
</x-auth-split>
