{{--
    One labelled field of the student form.
    $name, $label; optional: $id, $type ('text', 'textarea', 'date'…), $value (the saved value), $required, $disabled,
    $options ([value => text], makes it a select) with $empty (text of the blank option), $optionAttrs ([value => [attribute => value]]), $hint, $attrs, $class.
--}}
@php
    $id = $id ?? $name;
    $type = $type ?? 'text';
    $required = $required ?? false;
    $disabled = $disabled ?? false;
    $current = old($name, $value ?? null);
    $invalid = $errors->has($name);
    $inputClass = 'ds-input' . ($invalid ? ' is-invalid' : '');
    $describedBy = $invalid ? $id . '_error' : (! empty($hint) ? $id . '_hint' : null);
    $aria = new \Illuminate\View\ComponentAttributeBag(array_filter([
        'aria-describedby' => $describedBy,
        'aria-invalid' => $invalid ? 'true' : null,
    ] + ($attrs ?? []), fn ($attribute) => $attribute !== null && $attribute !== false));
@endphp
<div class="ds-field {{ $class ?? '' }} {{ $invalid ? 'has-error' : '' }}" data-field="{{ $name }}">
    <label class="ds-field__label" for="{{ $id }}">{{ $label }} @if($required)<b>*</b>@endif</label>
    @if(isset($options))
        <select id="{{ $id }}" name="{{ $name }}" class="{{ $inputClass }}" @required($required) @disabled($disabled) {{ $aria }}>
            @isset($empty)<option value="">{{ $empty }}</option>@endisset
            @foreach($options as $optionValue => $optionText)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue) {{ new \Illuminate\View\ComponentAttributeBag($optionAttrs[$optionValue] ?? []) }}>{{ $optionText }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" class="{{ $inputClass }}" rows="2" @required($required) {{ $aria }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" class="{{ $inputClass }}" @required($required) @disabled($disabled) {{ $aria }}>
    @endif
    @if($invalid)
        <p class="ds-field__error" id="{{ $id }}_error">{{ $errors->first($name) }}</p>
    @elseif(! empty($hint))
        <p class="ds-field__hint" id="{{ $id }}_hint">{{ $hint }}</p>
    @endif
</div>
