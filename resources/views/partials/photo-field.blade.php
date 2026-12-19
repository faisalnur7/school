{{-- Portrait photo picker: choose or drop, then crop (partials/photo-crop, same $prefix).
    $prefix names the element IDs, $name is the file field, $photoUrl the saved photo or null. --}}
<div class="ds-photo-row">
  <div class="ds-photo-col">
    <label class="ds-photo {{ $photoUrl ? 'has-image' : '' }}" id="{{ $prefix }}ImageDropzone"
        data-max-kb="{{ \App\Rules\MaxImageSize::KB }}"
        @if($photoUrl) data-existing-image-url="{{ $photoUrl }}" @endif>
        <input type="file" id="{{ $prefix }}ImageInput" name="{{ $name }}" accept="image/jpeg,image/png,image/gif,image/webp" aria-describedby="{{ $prefix }}ImageRules {{ $prefix }}ImageError">
        <span class="ds-photo__title">{{ $photoUrl ? __('Change photo') : __('Choose a photo') }}</span>
        <span>{{ __('or drop it here') }}</span>
        <img src="{{ $photoUrl ?? '' }}" alt="{{ $alt }}" @unless($photoUrl) hidden @endunless>
        <span class="ds-photo__overlay">
            <button type="button" class="ds-photo__tool" data-photo-view title="{{ __('View the photo') }}" aria-label="{{ __('View the photo') }}"><i class="fas fa-eye" aria-hidden="true"></i></button>
            <button type="button" class="ds-photo__tool" data-photo-upload title="{{ __('Upload a photo') }}" aria-label="{{ __('Upload a photo') }}"><i class="fas fa-upload" aria-hidden="true"></i></button>
            <button type="button" class="ds-photo__tool" data-photo-edit title="{{ __('Edit the photo') }}" aria-label="{{ __('Edit the photo') }}"><i class="fas fa-pencil-alt" aria-hidden="true"></i></button>
        </span>
    </label>
  </div>
    <div class="ds-photo-row__info">
        <div class="ds-photo__actions" hidden>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-photo-adjust>{{ __('Adjust crop') }}</button>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-photo-undo>{{ $photoUrl ? __('Keep the current photo') : __('Remove photo') }}</button>
        </div>
        <p class="ds-field__error" id="{{ $prefix }}ImageError" role="alert" style="margin-bottom: var(--sp-2);">@error($name){{ $message }}@enderror</p>
        <ul class="ds-rules" id="{{ $prefix }}ImageRules">
            <li>{{ __('Any photo: you crop it to 300 × 450 px next') }}</li>
            <li>{{ __('Saved under :size KB', ['size' => \App\Rules\MaxImageSize::KB]) }}</li>
        </ul>
    </div>
</div>
