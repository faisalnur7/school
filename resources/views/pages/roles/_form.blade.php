{{-- Shared add/edit page in the compact style: see docs/design/compact-admin-ui.md ("Form").
     create.blade.php and edit.blade.php only set $role (null when adding). --}}
{{-- The permission cards are shared with Platform Admin, so their styles stay with the page. --}}
    <style>
    .permission-card-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .permission-card-tile {
        appearance: none;
        border: 1px solid var(--c-border);
        border-radius: 1rem;
        background: var(--c-surface);
        padding: 1rem 1rem;
        min-height: 86px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.05);
        text-align: left;
        width: 100%;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }

    .permission-card-tile:hover,
    .permission-card-tile:focus {
        border-color: var(--c-primary);
        box-shadow: 0 12px 26px rgba(15, 23, 42, 0.12);
        transform: translateY(-1px);
        outline: none;
    }

    .permission-card-tile__copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    .permission-card-tile__title {
        font-size: 1rem;
        font-weight: 800;
        color: var(--c-text);
        line-height: 1.25;
    }

    .permission-card-tile__subtitle {
        font-size: 0.82rem;
        color: var(--c-text-muted);
    }

    .permission-card-tile__icon {
        flex: 0 0 auto;
        color: var(--c-text-muted);
        font-size: 0.9rem;
    }

    .permission-modal__content {
        border: 0;
        border-radius: 1rem;
        overflow: hidden;
    }

    .permission-modal__header {
        border-bottom: 1px solid var(--c-border);
    }

    .permission-modal__body {
        background: var(--c-surface);
    }

    .permission-modal__footer {
        border-top: 1px solid var(--c-border);
        background: var(--c-surface-muted);
    }

    .permission-matrix-wrap {
        min-width: 0;
    }

    .permission-matrix {
        min-width: 640px;
        table-layout: fixed;
    }

    .permission-matrix th,
    .permission-matrix td {
        border: 0 !important;
        vertical-align: middle;
        padding: 0.85rem 0.5rem;
    }

    .permission-matrix thead th {
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--c-text-muted);
    }

    .permission-matrix__module,
    .permission-row-label {
        text-align: left;
        width: 34%;
        font-weight: 700;
        color: var(--c-text);
    }

    .permission-matrix__action,
    .permission-cell {
        text-align: center;
        width: 13.2%;
    }

    .permission-checkbox-wrap {
        min-height: 1.5rem;
        min-width: 1.5rem;
    }

    .permission-checkbox {
        width: 1rem;
        height: 1rem;
        margin: 0;
        cursor: pointer;
        accent-color: var(--c-primary);
    }

    @media (max-width: 1199.98px) {
        .permission-card-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .permission-card-grid {
            grid-template-columns: 1fr;
        }

        .permission-card-tile {
            min-height: 78px;
            padding: 0.9rem 0.95rem;
        }

        .permission-card-tile__title {
            font-size: 0.96rem;
        }

        .permission-modal__content {
            border-radius: 0.85rem;
        }

        .permission-matrix {
            min-width: 560px;
        }

        .permission-matrix__module,
        .permission-row-label {
            width: 38%;
        }
    }
</style>

<div class="container-fluid py-3">
    <form method="POST" action="{{ $role ? route('roles.update', $role) : route('roles.store') }}">
        @csrf
        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb">
                    @if(auth()->user()?->hasPermission('view_users'))<a href="{{ route('users.hub') }}">{{ __('Users & Roles') }}</a>@else{{ __('Users & Roles') }}@endif
                    / <a href="{{ route('roles.index') }}">{{ __('Roles') }}</a> / {{ $role ? __('Edit') : __('New') }}
                </div>
                <h1 class="ds-page-header__title">{{ $role ? $role->name : __('Add role') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ route('roles.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $role ? __('Save changes') : __('Save role') }}</button>
            </div>
        </header>

        <x-flash />
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-card" style="margin-bottom: var(--sp-4);">
            <section class="ds-section">
                <div class="ds-form-grid">
                    <div class="ds-field">
                        <label class="ds-field__label" for="role-name">{{ __('Role name') }} <b>*</b></label>
                        <input id="role-name" type="text" name="name" class="ds-input @error('name') is-invalid @enderror" value="{{ old('name', $role?->name) }}" maxlength="50" placeholder="{{ __('e.g. Teacher, Accountant') }}" required>
                        @error('name')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field ds-field--wide">
                        <label class="ds-field__label" for="role-description">{{ __('Description') }}</label>
                        <input id="role-description" type="text" name="description" class="ds-input @error('description') is-invalid @enderror" value="{{ old('description', $role?->description) }}">
                        @error('description')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="ds-card">
            <section class="ds-section">
                <div class="ds-section__head">
                    <h2 class="ds-section__title">{{ __('Permissions') }}</h2>
                    <span class="ds-section__note">{{ __('Open a card to choose what this role can do.') }}</span>
                </div>
                @include('pages.roles._permission-cards')
            </section>
        </div>
    </form>
</div>
