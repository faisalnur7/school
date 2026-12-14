{{-- Shared add/edit page in the compact style: see docs/design/compact-admin-ui.md ("Form").
     create.blade.php and edit.blade.php only set $user (null when adding). --}}
@php
    $photo = $user?->image && file_exists(public_path($user->image)) ? asset($user->image) : null;
    $shownName = old('name', $user?->name);
    $shownEmail = old('email', $user?->email);
    $shownRole = $roles->firstWhere('id', (int) old('role_id', $user?->role_id))?->name;
    $switches = [
        'is_active' => [
            'label' => __('Active account'),
            'hint' => __('Turn off to stop this person signing in. Their records are kept.'),
            'checked' => old('is_active', $user ? $user->is_active : true),
        ],
        'login_verification_enabled' => [
            'label' => __('Email a sign-in code'),
            'hint' => __('After the password, ask for a 6-digit code sent to their email.'),
            'checked' => old('login_verification_enabled', $user?->login_verification_enabled),
        ],
    ];
@endphp

<style>
    /* Only what the design system has no class for: the profile summary, password eye and switch rows. */
    .user-profile { display: flex; flex-direction: column; gap: 2px; }
    .user-profile__name { font-weight: var(--fw-semibold); color: var(--c-text); overflow-wrap: anywhere; }
    .user-profile__email { font-size: var(--fs-sm); color: var(--c-text-muted); overflow-wrap: anywhere; }
    .user-profile__tags { display: flex; flex-wrap: wrap; gap: var(--sp-1); margin-top: var(--sp-1); }
    .user-password { display: flex; gap: var(--sp-1); }
    .user-password .ds-input { flex: 1; min-width: 0; }
    .user-password .ds-btn { height: 40px; }
    .user-switch { display: block !important; padding-top: var(--sp-2); padding-bottom: var(--sp-2); }
    .user-switch + .user-switch { border-top: 1px solid var(--c-border); }
    .user-switch .custom-control-label { display: block; min-height: 0 !important; margin: 0; font-weight: var(--fw-semibold); color: var(--c-text); cursor: pointer; }
    .user-switch .ds-field__hint { font-weight: var(--fw-regular); }
</style>

<div class="container-fluid py-3 user-form">
    <form method="POST" action="{{ $user ? route('users.update', $user->id) : route('users.store') }}" enctype="multipart/form-data">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb">
                    @if(auth()->user()?->hasPermission('view_users'))<a href="{{ route('users.hub') }}">{{ __('Users & Roles') }}</a>@else{{ __('Users & Roles') }}@endif
                    / <a href="{{ route('users.index') }}">{{ __('Users') }}</a> / {{ $user ? __('Edit') : __('New') }}
                </div>
                <h1 class="ds-page-header__title">{{ $user ? $user->name : __('Add user') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ route('users.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $user ? __('Save changes') : __('Save user') }}</button>
            </div>
        </header>

        <x-flash />
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-split">
            <aside class="ds-split__side">
                <div class="ds-card">
                    <section class="ds-section" aria-labelledby="user-photo-heading">
                        <div class="ds-section__head"><h2 class="ds-section__title" id="user-photo-heading">{{ __('Photo') }}</h2></div>
                        @include('partials.photo-field', ['prefix' => 'user', 'name' => 'image', 'photoUrl' => $photo, 'alt' => __('User photo')])
                    </section>
                    <section class="ds-section user-profile">
                        <span class="user-profile__name" id="user-preview-name" data-empty="{{ __('New user') }}">{{ $shownName ?: __('New user') }}</span>
                        <span class="user-profile__email" id="user-preview-email">{{ $shownEmail }}</span>
                        <span class="user-profile__tags">
                            <span class="ds-tag" id="user-preview-role" data-empty="{{ __('No role') }}">{{ $shownRole ?: __('No role') }}</span>
                            @if($user?->is_super_admin)<span class="ds-tag ds-tag--danger">{{ __('Super Admin') }}</span>@endif
                        </span>
                        @if($user?->created_at)<span class="ds-field__hint">{{ __('Added :date', ['date' => $user->created_at->format('d M Y')]) }}</span>@endif
                    </section>
                </div>
            </aside>

            <div class="ds-card ds-split__main">
                <section class="ds-section" aria-labelledby="user-account-heading">
                    <h2 class="ds-section__title" id="user-account-heading">{{ __('Account') }}</h2>
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        <div class="ds-field">
                            <label class="ds-field__label" for="user-name">{{ __('Full name') }} <b>*</b></label>
                            <input id="user-name" type="text" name="name" class="ds-input @error('name') is-invalid @enderror" maxlength="255" value="{{ $shownName }}" required>
                            @error('name')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="user-email">{{ __('Email') }} <b>*</b></label>
                            <input id="user-email" type="email" name="email" class="ds-input @error('email') is-invalid @enderror" value="{{ $shownEmail }}" required>
                            <p class="ds-field__hint">{{ __('Used to sign in.') }}</p>
                            @error('email')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="user-role">{{ __('Role') }}</label>
                            <select id="user-role" name="role_id" class="ds-input @error('role_id') is-invalid @enderror">
                                <option value="">{{ __('No role') }}</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" @selected((string) old('role_id', $user?->role_id) === (string) $role->id)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                            <p class="ds-field__hint">{{ __('Decides what this person can see and do.') }}</p>
                            @error('role_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="ds-section" aria-labelledby="user-password-heading">
                    <div class="ds-section__head">
                        <h2 class="ds-section__title" id="user-password-heading">{{ __('Password') }}</h2>
                        <span class="ds-section__note">{{ $user ? __('Leave blank to keep the current password') : __('At least 6 characters') }}</span>
                    </div>
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        @foreach(['password' => $user ? __('New password') : __('Password'), 'password_confirmation' => __('Confirm password')] as $name => $label)
                            <div class="ds-field">
                                <label class="ds-field__label" for="user-{{ $name }}">{{ $label }} @unless($user)<b>*</b>@endunless</label>
                                <div class="user-password">
                                    <input id="user-{{ $name }}" type="password" name="{{ $name }}" class="ds-input @error($name) is-invalid @enderror" minlength="6" autocomplete="new-password" @required(! $user)>
                                    <button type="button" class="ds-btn ds-btn--secondary ds-btn--icon" data-reveal="user-{{ $name }}" aria-label="{{ __('Show password') }}" aria-pressed="false"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                </div>
                                @if($name === 'password_confirmation')
                                    <p class="ds-field__hint" id="user-password-match" aria-live="polite" data-yes="{{ __('Passwords match') }}" data-no="{{ __('Passwords do not match') }}"></p>
                                @endif
                                @error($name)<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="ds-section" aria-labelledby="user-access-heading">
                    <h2 class="ds-section__title" id="user-access-heading">{{ __('Sign-in access') }}</h2>
                    @foreach($switches as $name => $switch)
                        <div class="user-switch custom-control custom-switch">
                            <input type="hidden" name="{{ $name }}" value="0">
                            <input type="checkbox" class="custom-control-input" id="user-{{ $name }}" name="{{ $name }}" value="1" aria-describedby="user-{{ $name }}-hint" @checked($switch['checked'])>
                            <label class="custom-control-label" for="user-{{ $name }}">{{ $switch['label'] }}</label>
                            <p class="ds-field__hint" id="user-{{ $name }}-hint">{{ $switch['hint'] }}</p>
                        </div>
                    @endforeach
                </section>
            </div>
        </div>
    </form>
</div>

@include('partials.photo-crop', ['prefix' => 'user'])

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const byId = (id) => document.getElementById(id);
        const name = byId('user-name');
        const email = byId('user-email');
        const role = byId('user-role');
        const preview = byId('user-preview-name');
        const roleTag = byId('user-preview-role');

        name.addEventListener('input', function () {
            const value = name.value.trim();
            preview.textContent = value || preview.dataset.empty;
        });
        email.addEventListener('input', () => byId('user-preview-email').textContent = email.value.trim());

        const showRole = () => roleTag.textContent = role.value ? role.options[role.selectedIndex].text : roleTag.dataset.empty;
        // Select2 announces changes through jQuery only.
        window.jQuery ? window.jQuery(role).on('change', showRole) : role.addEventListener('change', showRole);

        document.querySelectorAll('[data-reveal]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = byId(button.dataset.reveal);
                const reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                button.setAttribute('aria-pressed', reveal);
                button.querySelector('i').className = reveal ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        });

        const password = byId('user-password');
        const confirmation = byId('user-password_confirmation');
        const match = byId('user-password-match');
        [password, confirmation].forEach((input) => input.addEventListener('input', function () {
            const same = password.value === confirmation.value;
            match.textContent = confirmation.value ? (same ? match.dataset.yes : match.dataset.no) : '';
            match.style.color = same ? 'var(--c-success)' : 'var(--c-danger)';
        }));
    });
</script>
