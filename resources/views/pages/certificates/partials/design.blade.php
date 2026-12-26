@php
    $fonts = collect(['Arial, Helvetica, sans-serif', 'Georgia, Times New Roman, serif', 'Times New Roman, Times, serif', 'Verdana, Geneva, sans-serif', 'DejaVu Serif, serif', 'DejaVu Sans, sans-serif'])
        ->mapWithKeys(fn ($font) => [$font => \Illuminate\Support\Str::before($font, ',')])->all();
    $weights = collect(range(300, 900, 100))->mapWithKeys(fn ($weight) => [$weight => $weight])->all();
    $alignments = ['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right')];
    $bodyAlignments = $alignments + ['justify' => __('Justify')];

    $number = fn (string $label, float $min, float $max, float $step = 1) => ['label' => $label, 'type' => 'number', 'min' => $min, 'max' => $max, 'step' => $step];
    $select = fn (string $label, array $options) => ['label' => $label, 'type' => 'select', 'options' => $options];
    $colour = fn (string $label) => ['label' => $label, 'type' => 'color'];
    // The typography controls shared by the header and footer lines.
    $line = fn (string $prefix, bool $family = true) => ($family ? ["{$prefix}.font_family" => $select(__('Font'), $fonts)] : []) + [
        "{$prefix}.font_size" => $number(__('Size (px)'), 8, 48),
        "{$prefix}.font_weight" => $select(__('Weight'), $weights),
        "{$prefix}.color" => $colour(__('Colour')),
        "{$prefix}.text_align" => $select(__('Alignment'), $alignments),
    ];

    $groups = [
        __('Page and margins') => [
            'page.width' => $number(__('Page width (mm)'), 50, 1000, 0.1),
            'page.height' => $number(__('Page height (mm)'), 50, 1400, 0.1),
            'margins.top' => $number(__('Top margin (mm)'), 0, 100, 0.1),
            'margins.right' => $number(__('Right margin (mm)'), 0, 100, 0.1),
            'margins.bottom' => $number(__('Bottom margin (mm)'), 0, 100, 0.1),
            'margins.left' => $number(__('Left margin (mm)'), 0, 100, 0.1),
        ],
        __('Title') => [
            'typography.title_font_family' => $select(__('Font'), $fonts),
            'typography.title_size' => $number(__('Size (px)'), 8, 72),
            'typography.title_font_weight' => $select(__('Weight'), $weights),
            'typography.title_text_align' => $select(__('Alignment'), $alignments),
            'typography.title_text_transform' => $select(__('Letter case'), ['none' => __('As typed'), 'uppercase' => __('UPPERCASE'), 'lowercase' => __('lowercase'), 'capitalize' => __('Capitalised')]),
            'typography.title_letter_spacing' => $number(__('Letter spacing (px)'), -5, 20, 0.01),
            'typography.title_color' => $colour(__('Text colour')),
            'typography.title_background' => $colour(__('Background')),
            'typography.title_border_color' => $colour(__('Border colour')),
            'typography.title_border_width' => $number(__('Border width (px)'), 0, 10, 0.5),
            'typography.title_border_style' => $select(__('Border style'), ['none' => __('None'), 'solid' => __('Solid'), 'dashed' => __('Dashed'), 'dotted' => __('Dotted'), 'double' => __('Double')]),
            'typography.title_padding_top' => $number(__('Padding top (px)'), 0, 100),
            'typography.title_padding_right' => $number(__('Padding right (px)'), 0, 100),
            'typography.title_padding_bottom' => $number(__('Padding bottom (px)'), 0, 100),
            'typography.title_padding_left' => $number(__('Padding left (px)'), 0, 100),
        ],
        __('Body text') => [
            'typography.font_family' => $select(__('Font'), $fonts),
            'typography.body_size' => $number(__('Size (px)'), 8, 48),
            'typography.font_weight' => $select(__('Weight'), $weights),
            'typography.text_align' => $select(__('Alignment'), $bodyAlignments),
            'typography.line_height' => $number(__('Line spacing'), 1, 3, 0.05),
            'typography.font_color' => $colour(__('Colour')),
        ],
        __('Student details (placeholders)') => [
            'typography.placeholder_font_family' => $select(__('Font'), $fonts),
            'typography.placeholder_font_size' => $number(__('Size (px)'), 8, 48),
            'typography.placeholder_font_weight' => $select(__('Weight'), $weights),
            'typography.placeholder_color' => $colour(__('Colour')),
        ],
        __('School logo') => [
            'header.logo.width' => $number(__('Width (px)'), 16, 200),
            'header.logo.height' => $number(__('Height (px)'), 16, 200),
        ],
        __('School name, Bangla') => $line('header.bangla', false),
        __('School name, English') => $line('header.english', false),
        __('Reason for leaving') => $line('footer.reason'),
        __('Principal block') => $line('footer.principal'),
        __('Principal title') => $line('footer.principal_label'),
        __('School name under signature') => $line('footer.school_name'),
        __('Contact number') => $line('footer.contact_number', false),
        __('Watermark') => [
            'watermark.opacity' => $number(__('Opacity (0–1)'), 0, 1, 0.01),
            'watermark.size' => $number(__('Size (%)'), 10, 100),
        ],
    ];

    $parts = [
        'title' => __('Title'), 'body' => __('Body text'), 'watermark' => __('Watermark'), 'reason' => __('Reason for leaving'),
        'principal' => __('Principal block'), 'principal_name' => __('Principal name'), 'school_name' => __('School name'), 'contact_number' => __('Contact number'),
    ];
    $blocks = ['title' => __('Title'), 'body' => __('Body text'), 'bottom' => __('Signature area'), 'watermark' => __('Watermark')];
    $inputName = fn (string $path) => 'layout_settings['.str_replace('.', '][', $path).']';
    $current = fn (string $path) => old("layout_settings.{$path}", data_get($layout, $path));
@endphp

@foreach($groups as $title => $fields)
    <details class="ds-section cert-editor__group" @if($loop->first) open @endif>
        <summary>{{ $title }}</summary>
        <div class="cert-editor__fields">
            @foreach($fields as $path => $field)
                <label class="ds-field">
                    <span class="ds-field__label">{{ $field['label'] }}</span>
                    @if($field['type'] === 'select')
                        <select name="{{ $inputName($path) }}" class="ds-input no-select2">
                            @foreach($field['options'] as $value => $text)
                                <option value="{{ $value }}" @selected((string) $current($path) === (string) $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    @elseif($field['type'] === 'color')
                        <input type="color" name="{{ $inputName($path) }}" value="{{ $current($path) ?? '#111827' }}" class="ds-input cert-editor__colour">
                    @else
                        <input type="number" name="{{ $inputName($path) }}" value="{{ $current($path) }}" min="{{ $field['min'] }}" max="{{ $field['max'] }}" step="{{ $field['step'] }}" class="ds-input">
                    @endif
                </label>
            @endforeach
        </div>
    </details>
@endforeach

<details class="ds-section cert-editor__group">
    <summary>{{ __('Show on certificate') }}</summary>
    <div class="cert-editor__checks">
        @foreach($parts as $key => $label)
            <label>
                <input type="hidden" name="{{ $inputName("visibility.{$key}") }}" value="0">
                <input type="checkbox" name="{{ $inputName("visibility.{$key}") }}" value="1" @checked($current("visibility.{$key}"))>
                {{ $label }}
            </label>
        @endforeach
    </div>
</details>

<details class="ds-section cert-editor__group">
    <summary>{{ __('Position') }}</summary>
    <p class="ds-field__hint">{{ __('Drag a block on the preview, or pick it here. Arrow keys move the selected block; hold Shift for bigger steps.') }}</p>
    <div class="cert-editor__fields">
        <label class="ds-field">
            <span class="ds-field__label">{{ __('Block') }}</span>
            <select id="positionElement" class="ds-input no-select2" data-ignore>
                @foreach($blocks as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
        </label>
        <label class="ds-field"><span class="ds-field__label">{{ __('Right (mm)') }}</span><input type="number" id="positionX" class="ds-input" min="-100" max="100" step="0.1" data-ignore></label>
        <label class="ds-field"><span class="ds-field__label">{{ __('Down (mm)') }}</span><input type="number" id="positionY" class="ds-input" min="-100" max="100" step="0.1" data-ignore></label>
    </div>
    <div class="cert-editor__buttons">
        @foreach(['left' => __('Left'), 'center' => __('Centre'), 'right' => __('Right'), 'top' => __('Top'), 'middle' => __('Middle'), 'bottom' => __('Bottom')] as $align => $label)
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-align="{{ $align }}">{{ $label }}</button>
        @endforeach
        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" id="positionReset">{{ __('Reset position') }}</button>
    </div>
    @foreach(array_keys($blocks) as $key)
        @foreach(['x', 'y'] as $axis)
            <input type="hidden" name="{{ $inputName("positions.{$key}.{$axis}") }}" value="{{ $current("positions.{$key}.{$axis}") }}" data-position="{{ $key }}" data-axis="{{ $axis }}">
        @endforeach
    @endforeach
</details>
