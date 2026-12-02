<x-auth-split :top-label="__('Staff access')">
    <span class="auth-eyebrow">{{ __('Welcome back') }}</span>
    <h1 class="auth-title">{{ __('Sign in to the school office') }}</h1>
    <p class="auth-subtitle">
        {{ __('For school staff and administrators. Open your workspace to manage students, fees, exams and results.') }}
    </p>

    @if (session('status'))
        <div class="auth-alert auth-alert--success" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="auth-form" novalidate>
        @csrf

        <x-auth-email :value="old('email')" autofocus />

        <x-auth-password>
            @if (Route::has('password.request'))
                <x-slot:aside>
                    <a href="{{ route('password.request') }}" class="auth-link">{{ __('Forgot password?') }}</a>
                </x-slot:aside>
            @endif
        </x-auth-password>

        <label for="remember_me" class="auth-remember">
            <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))>
            <span>{{ __('Keep me signed in on this device') }}</span>
        </label>

        <button type="submit" class="auth-submit">
            {{ __('Sign in') }}
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
        </button>
    </form>

    <hr class="auth-divider">

    <p class="auth-note">{{ __('Staff accounts only. If you can’t sign in, ask your school administrator to check your account.') }}</p>

    @if (Route::has('public.admission.form'))
        <a href="{{ route('public.admission.form') }}" class="auth-back">
            <span aria-hidden="true">&larr;</span> {{ __('Parent or applicant? Apply for admission') }}
        </a>
    @endif
</x-auth-split>
