{{-- Shared add/edit asset page in the compact style: see docs/design/compact-admin-ui.md ("Form"). Pass $asset (null when adding). --}}
@php
    $isEdit = (bool) $asset;
    $statuses = ['active' => __('Active'), 'inactive' => __('Inactive'), 'disposed' => __('Disposed')];
@endphp
<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('assets.update', $asset) : route('assets.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / <a href="{{ route('assets.index') }}">{{ __('Assets') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $isEdit ? $asset->name : __('Add asset') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ route('assets.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Add asset') }}</button>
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
            <div class="ds-card ds-split__main">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Asset') }}</h2>
                    <div class="ds-form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        <div class="ds-field">
                            <label class="ds-field__label" for="assetName">{{ __('Name') }} <b>*</b></label>
                            <input id="assetName" type="text" name="name" class="ds-input @error('name') is-invalid @enderror" maxlength="255" required
                                   value="{{ old('name', $asset?->name) }}" placeholder="{{ __('e.g. Classroom chair') }}">
                            @error('name')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field @error('asset_category_id') has-error @enderror">
                            <label class="ds-field__label" for="assetCategory">{{ __('Category') }} <b>*</b></label>
                            <select id="assetCategory" name="asset_category_id" class="ds-input @error('asset_category_id') is-invalid @enderror" required>
                                <option value="">{{ __('Select category') }}</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected((string) old('asset_category_id', $asset?->asset_category_id) === (string) $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('asset_category_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                            @if($categories->isEmpty())
                                <p class="ds-field__hint"><a href="{{ route('asset-categories.index') }}">{{ __('Add a category first') }}</a></p>
                            @endif
                        </div>
                        <div class="ds-field @error('status') has-error @enderror">
                            <label class="ds-field__label" for="assetStatus">{{ __('Status') }} <b>*</b></label>
                            <select id="assetStatus" name="status" class="ds-input @error('status') is-invalid @enderror" required>
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $asset?->status ?? 'active') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="ds-field" style="margin-top: var(--sp-3);">
                        <label class="ds-field__label" for="assetDescription">{{ __('Description') }}</label>
                        <textarea id="assetDescription" name="description" class="ds-input @error('description') is-invalid @enderror" rows="3"
                                  placeholder="{{ __('Model, size, where it is kept…') }}">{{ old('description', $asset?->description) }}</textarea>
                        @error('description')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="ds-card ds-split__side">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Stock') }}</h2>
                    @if($isEdit)
                        <dl class="ds-dl">
                            <div><dt>{{ __('Units owned') }}</dt><dd>{{ number_format((int) $asset->quantity) }}</dd></div>
                            <div><dt>{{ __('Issued out') }}</dt><dd>{{ number_format((int) $asset->issued_units) }}</dd></div>
                        </dl>
                    @endif
                    <p class="ds-field__hint" style="margin-top: var(--sp-2);">
                        {{ __('Units are added by recording a purchase, and go out through the issue register.') }}
                        {{ __('Use Disposed for assets the school no longer has.') }}
                    </p>
                    @if($isEdit && $asset->status === 'active')
                        <p style="margin: var(--sp-3) 0 0; display: flex; gap: var(--sp-2); flex-wrap: wrap;">
                            <a href="{{ route('asset-purchases.create', ['asset_id' => $asset->id]) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-cart-plus" aria-hidden="true"></i>{{ __('Record purchase') }}</a>
                            <a href="{{ route('asset-issues.create', ['asset_id' => $asset->id]) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-hand-holding" aria-hidden="true"></i>{{ __('Issue') }}</a>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </form>
</div>
