<div class="ds-section">
    <label class="ds-field__label" for="template_body">{{ __('Certificate wording') }}</label>
    <textarea id="template_body" name="template_body" rows="12" class="ds-input cert-editor__wording" maxlength="10000" required>{{ old('template_body', $template?->body) }}</textarea>
    <p class="ds-field__hint">{{ __('Leave an empty line to start a new paragraph. Highlighted words in the preview are filled in for each student.') }}</p>
</div>
<div class="ds-section">
    <h2 class="ds-section__title">{{ __('Insert student details') }}</h2>
    <input type="search" id="placeholderSearch" class="ds-input" placeholder="{{ __('Search: name, roll, date…') }}" aria-label="{{ __('Search details') }}">
    <div class="cert-editor__chips">
        @foreach(collect($placeholders)->flatten(1)->unique('token') as $placeholder)
            <button type="button" class="cert-editor__chip" data-token="{{ $placeholder['token'] }}" title="{{ $placeholder['note'] }}">{{ __($placeholder['label']) }}</button>
        @endforeach
    </div>
</div>
