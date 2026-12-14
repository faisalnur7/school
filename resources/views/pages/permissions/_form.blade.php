{{-- Shared add/edit page in the compact style: see docs/design/compact-admin-ui.md ("Form").
     create.blade.php and edit.blade.php only set $permission (null when adding). --}}
<div class="container-fluid py-3">
    <form method="POST" action="{{ $permission ? route('permissions.update', $permission->id) : route('permissions.store') }}">
        @csrf
        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb">
                    @if(auth()->user()?->hasPermission('view_users'))<a href="{{ route('users.hub') }}">{{ __('Users & Roles') }}</a>@else{{ __('Users & Roles') }}@endif
                    / <a href="{{ route('permissions.index') }}">{{ __('Permissions') }}</a> / {{ $permission ? __('Edit') : __('New') }}
                </div>
                <h1 class="ds-page-header__title">{{ $permission ? $permission->display_name : __('Add permission') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ route('permissions.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $permission ? __('Save changes') : __('Save permission') }}</button>
            </div>
        </header>

        <x-flash />
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-card">
            <section class="ds-section">
                <div class="ds-form-grid">
                    <div class="ds-field">
                        <label class="ds-field__label" for="permission-display-name">{{ __('Display name') }} <b>*</b></label>
                        <input id="permission-display-name" type="text" name="display_name" class="ds-input @error('display_name') is-invalid @enderror" value="{{ old('display_name', $permission?->display_name) }}" maxlength="100" required>
                        @error('display_name')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="permission-name">{{ __('Code name') }} <b>*</b></label>
                        <input id="permission-name" type="text" name="name" class="ds-input @error('name') is-invalid @enderror" value="{{ old('name', $permission?->name) }}" maxlength="100" autocomplete="off" spellcheck="false" required>
                        <p class="ds-field__hint">{{ __('What the application checks, e.g. view_students') }}</p>
                        @error('name')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="permission-category">{{ __('Category') }}</label>
                        <select id="permission-category" name="category_id" class="ds-input @error('category_id') is-invalid @enderror">
                            <option value="">{{ __('Uncategorized') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $permission?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="ds-field" style="margin-top: var(--sp-3);">
                    <label class="ds-field__label" for="permission-description">{{ __('Description') }}</label>
                    <textarea id="permission-description" name="description" rows="3" class="ds-input @error('description') is-invalid @enderror">{{ old('description', $permission?->description) }}</textarea>
                    @error('description')<p class="ds-field__error">{{ $message }}</p>@enderror
                </div>
            </section>
        </div>
    </form>
</div>
