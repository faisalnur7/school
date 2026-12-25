<div class="ds-section">
    <label class="ds-field">
        <span class="ds-field__label">{{ __('Name') }} <b>*</b></span>
        <input type="text" name="name" id="certificateName" value="{{ old('name', $certificate->name) }}" class="ds-input" maxlength="255">
    </label>
    <p class="ds-field__hint">{{ __('Printed as the certificate title.') }}</p>
</div>
<div class="ds-section">
    <label class="ds-field">
        <span class="ds-field__label">{{ __('Description') }}</span>
        <textarea name="description" rows="3" class="ds-input" maxlength="1000">{{ old('description', $certificate->description) }}</textarea>
    </label>
</div>
<div class="ds-section">
    <label class="mb-0">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $certificate->is_active))>
        {{ __('Active (can be issued to students)') }}
    </label>
</div>
