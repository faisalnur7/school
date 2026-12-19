{{-- Form page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $section = $section ?? null;
    $isEdit = (bool) $section;
    // An inactive class is not in the list, but the section's own class must stay selectable
    $classOptions = collect($classes);
    if ($section && $section->schoolClass && ! $classOptions->contains('id', $section->school_class_id)) {
        $classOptions = $classOptions->push($section->schoolClass);
    }
@endphp

<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('sections.update', $section->id) : route('sections.store') }}">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / <a href="{{ route('sections.index') }}">{{ __('Sections') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $isEdit ? __('Edit section') : __('Create section') }}</h1>
            </div>
            <div class="ds-page-header__actions" style="align-items:center">
                <a class="ds-btn ds-btn--secondary" href="{{ route('sections.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Create section') }}</button>
            </div>
        </header>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-card" style="max-width: 860px;">
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Section') }}</h2>
                <div class="ds-form-grid">
                    <div class="ds-field">
                        <label class="ds-field__label" for="sections-school-class-id">{{ __('Class') }} <b>*</b></label>
                        <select id="sections-school-class-id" name="school_class_id" class="ds-input @error('school_class_id') is-invalid @enderror" required>
                            <option value="">{{ __('Select class') }}</option>
                            @foreach($classOptions as $class)
                                <option value="{{ $class->id }}" @selected((string) old('school_class_id', $section?->school_class_id) === (string) $class->id)>{{ $class->name_en }}</option>
                            @endforeach
                        </select>
                        @error('school_class_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="name_en">{{ __('Name (English)') }} <b>*</b></label>
                        <input id="name_en" name="name_en" class="ds-input @error('name_en') is-invalid @enderror" required value="{{ old('name_en', $section?->name_en) }}" placeholder="{{ __('e.g. A') }}" @unless($isEdit) autofocus @endunless>
                        @error('name_en')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="name_bn">{{ __('Name (Bangla)') }} <b>*</b></label>
                        <input id="name_bn" name="name_bn" class="ds-input @error('name_bn') is-invalid @enderror" required value="{{ old('name_bn', $section?->name_bn) }}">
                        @error('name_bn')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Shift and version') }}</h2>
                <p class="ds-muted" style="margin: 0 0 var(--sp-3); font-size: var(--fs-sm);">{{ __('Students in this section get this shift and version.') }}</p>
                <div class="ds-form-grid">
                    @include('pages.sections._shift_version', ['section' => $section])
                </div>
            </div>
        </div>
    </form>
</div>
