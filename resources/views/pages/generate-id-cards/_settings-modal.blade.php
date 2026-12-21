@php
    $employeeMode = $employeeMode ?? false;
    $settingsOnly = $settingsOnly ?? false;
    $settingsBackUrl = route($employeeMode ? 'hr.employee-id-cards' : 'students.id-cards', request()->query());
    $selectedCardType = old('card_type', $cardType ?? 'id_card');
    $selectedColorType = old('card_color_type', $cardSettings?->card_color_type ?? 'gradient');
    $selectedTransparent = $errors->any() ? old('card_is_transparent') : ($cardSettings?->card_is_transparent ?? false);
    $isLibraryCard = $selectedCardType === 'library_card';

    $resolveLogoUrl = function (?string $path): ?string {
        if (!$path) {
            return null;
        }

        return file_exists(public_path($path)) ? asset($path) : null;
    };

    $schoolLogoUrl = $resolveLogoUrl($setting?->logo ?? null);
    $currentCardLogoUrl = $resolveLogoUrl($cardSettings?->card_logo ?? null) ?: $schoolLogoUrl;
    $currentCardPrincipalSignatureUrl = $resolveLogoUrl($cardSettings?->card_principal_signature ?? null);
    $currentCardPhotoFit = old('card_photo_fit', $cardSettings?->card_photo_fit ?? 'cover');
    $currentCardLogoFit = old('card_logo_fit', $cardSettings?->card_logo_fit ?? 'contain');
    $previewLabel = $employeeMode ? 'Employee ID Card Preview' : ($isLibraryCard ? 'Library Card Preview' : 'ID Card Preview');
    $frontTitle = $employeeMode ? 'EMPLOYEE ID' : ($isLibraryCard ? 'LIBRARY CARD' : 'STUDENT ID');
    $cardTypeLabel = $employeeMode ? 'Employee ID Card Settings' : ($isLibraryCard ? 'Library Card Settings' : 'ID Card Settings');
    // 'side' groups the switches into the Front / Back sections; 'default' is used when nothing is saved yet.
    $visibilityRows = [
        ['area' => 'Top band', 'side' => 'front', 'name' => 'card_show_logo_front', 'id' => 'idCardShowLogoFront', 'label' => 'Logo'],
        ['area' => 'Top band', 'side' => 'front', 'name' => 'card_show_school_detail_front', 'id' => 'idCardShowSchoolDetailFront', 'label' => 'School address', 'default' => false],
        ['area' => 'Top band', 'side' => 'front', 'name' => 'card_show_slogan_front', 'id' => 'idCardShowSloganFront', 'label' => 'Slogan'],
        ['area' => 'Top band', 'side' => 'front', 'name' => 'card_show_title_front', 'id' => 'idCardShowTitleFront', 'label' => 'Card title'],
        ['area' => 'Middle', 'side' => 'front', 'name' => 'card_show_photo_front', 'id' => 'idCardShowPhotoFront', 'label' => 'Photo'],
        ['area' => 'Bottom', 'side' => 'front', 'name' => 'card_show_footer_front', 'id' => 'idCardShowFooterFront', 'label' => 'Footer'],
        ['area' => 'Top band', 'side' => 'back', 'name' => 'card_show_logo_back', 'id' => 'idCardShowLogoBack', 'label' => 'Logo'],
        ['area' => 'Top band', 'side' => 'back', 'name' => 'card_show_school_detail_back', 'id' => 'idCardShowSchoolDetailBack', 'label' => 'School address'],
        ['area' => 'Top band', 'side' => 'back', 'name' => 'card_show_slogan_back', 'id' => 'idCardShowSloganBack', 'label' => 'Slogan'],
        ['area' => 'Top band', 'side' => 'back', 'name' => 'card_show_title_back', 'id' => 'idCardShowTitleBack', 'label' => 'Card title'],
        ['area' => 'Middle', 'side' => 'back', 'name' => 'card_show_back_student_details', 'id' => 'idCardShowBackStudentDetails', 'label' => $employeeMode ? 'Employee details' : 'Student details'],
        ['area' => 'Middle', 'side' => 'back', 'name' => 'card_show_back_school_contact', 'id' => 'idCardShowBackSchoolContact', 'label' => 'School contact'],
        ['area' => 'Middle', 'side' => 'back', 'name' => 'card_show_back_qr', 'id' => 'idCardShowBackQr', 'label' => 'QR code'],
        ['area' => 'Middle', 'side' => 'back', 'name' => 'card_show_back_signature', 'id' => 'idCardShowBackSignature', 'label' => 'Principal signature'],
        ['area' => 'Middle', 'side' => 'back', 'name' => 'card_show_back_notice', 'id' => 'idCardShowBackNotice', 'label' => 'Return notice'],
        ['area' => 'Bottom', 'side' => 'back', 'name' => 'card_show_footer_back', 'id' => 'idCardShowFooterBack', 'label' => 'Footer'],
    ];
@endphp

<div class="modal fade {{ $settingsOnly ? 'show' : '' }}" id="idCardSettingsModal" tabindex="-1" role="dialog" aria-labelledby="idCardSettingsModalLabel" aria-hidden="{{ $settingsOnly ? 'false' : 'true' }}">
    <div class="modal-dialog modal-dialog-centered modal-xl id-card-settings-modal-dialog card-settings-modal-dialog" role="document">
        <div class="modal-content id-card-settings-modal-content card-settings-modal-content">
            <form method="POST" action="{{ $employeeMode ? route('hr.employee-id-cards.settings') : route('students.id-cards.settings') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header id-card-settings-modal-header card-settings-modal-header">
                    <div>
                        <h5 class="ds-card__title mb-1" id="idCardSettingsModalLabel">{{ $cardTypeLabel }}</h5>
                        <small class="text-muted d-block">The preview updates as you change things. Press Save Settings to use them on printed cards.</small>
                    </div>
                    <div class="btn-group btn-group-sm id-card-settings-type-switcher card-settings-type-switcher {{ $employeeMode ? 'd-none' : '' }}" role="group" aria-label="Card type selector">
                        <button type="button" class="btn {{ !$isLibraryCard ? 'btn-primary active' : 'btn-outline-primary' }} js-card-type-switch" data-card-type="id_card">ID Card</button>
                        <button type="button" class="btn {{ $isLibraryCard ? 'btn-primary active' : 'btn-outline-primary' }} js-card-type-switch" data-card-type="library_card">Library Card</button>
                    </div>
                    <span id="idCardSettingsDirtyBadge" class="badge badge-warning align-self-center d-none">Unsaved changes</span>
                    @if($settingsOnly)
                        <a href="{{ $settingsBackUrl }}" class="ds-btn ds-btn--secondary ds-btn--sm align-self-center js-id-card-settings-back">
                            <i class="fas fa-arrow-left mr-1"></i>Back to cards
                        </a>
                    @else
                        <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm id-card-settings-modal-close card-settings-modal-close" data-dismiss="modal" aria-label="Close">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>

                <div class="modal-body id-card-settings-modal-body card-settings-modal-body">
                    <x-flash />
                    @if($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <strong>{{ __('Settings were not saved.') }}</strong>
                            <ul class="mb-0 pl-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <input type="hidden" name="card_type" value="{{ $selectedCardType }}">
                    <div class="d-none" aria-hidden="true">
                        @foreach(\App\Models\AdmitSeatCardSetting::ID_CARD_POSITION_KEYS as $positionKey)
                            @foreach(['x', 'y'] as $axis)
                                <input type="hidden" name="card_element_positions[{{ $positionKey }}][{{ $axis }}]" data-element-position-key="{{ $positionKey }}" data-element-position-axis="{{ $axis }}" value="{{ old("card_element_positions.$positionKey.$axis", data_get($cardSettings?->card_element_positions, "$positionKey.$axis", 0)) }}">
                            @endforeach
                        @endforeach
                    </div>
                    <input type="hidden" name="card_exam_type_font_size" value="{{ old('card_exam_type_font_size', $cardSettings?->card_exam_type_font_size ?? 7.4) }}">
                    <input type="hidden" name="card_exam_name_font_size" value="{{ old('card_exam_name_font_size', $cardSettings?->card_exam_name_font_size ?? 6.8) }}">
                    <input type="hidden" name="card_exam_type_text_color" value="{{ old('card_exam_type_text_color', $cardSettings?->card_exam_type_text_color ?? '#ffffff') }}">
                    <input type="hidden" name="card_exam_name_text_color" value="{{ old('card_exam_name_text_color', $cardSettings?->card_exam_name_text_color ?? '#e5e7eb') }}">
                    <input type="hidden" name="card_show_exam_type_front" value="{{ old('card_show_exam_type_front', $cardSettings?->card_show_exam_type_front ?? true) ? 1 : 0 }}">
                    <input type="hidden" name="card_show_exam_name_front" value="{{ old('card_show_exam_name_front', $cardSettings?->card_show_exam_name_front ?? true) ? 1 : 0 }}">

                    <div class="row align-items-stretch admit-seat-cards-modal-layout">
                        <div class="col-12 col-lg-3 mb-3 admit-seat-cards-modal-preview">
                            <div class="csm-preview-sticky">
                                <div class="csm-preview-toolbar" role="toolbar" aria-label="Preview tools">
                                    @if(!$employeeMode && ($allStudents ?? collect())->isNotEmpty())
                                        <select id="idCardPreviewStudent" class="custom-select custom-select-sm csm-preview-toolbar__student" aria-label="Preview with a real student">
                                            <option value="">Sample student</option>
                                            @foreach($allStudents->take(300) as $pvStudent)
                                                <option value="{{ $pvStudent->id }}">{{ $pvStudent->academicInformations->first()?->roll ?: '—' }} · {{ $pvStudent->full_name_en }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <span class="csm-preview-toolbar__student text-muted small">Sample data</span>
                                    @endif
                                    <div class="btn-group btn-group-sm csm-side-toggle" role="group" aria-label="Card side">
                                        <button type="button" class="btn btn-outline-primary js-preview-side active" data-side="front" aria-pressed="true">Front</button>
                                        <button type="button" class="btn btn-outline-primary js-preview-side" data-side="back" aria-pressed="false">Back</button>
                                    </div>
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Zoom">
                                        <button type="button" class="btn btn-outline-secondary" id="idCardZoomOut" title="Zoom out" aria-label="Zoom out"><i class="fas fa-search-minus"></i></button>
                                        <button type="button" class="btn btn-outline-secondary csm-zoom-level" id="idCardZoomLevel" title="Fit to panel" aria-label="Fit to panel">Fit</button>
                                        <button type="button" class="btn btn-outline-secondary" id="idCardZoomIn" title="Zoom in" aria-label="Zoom in"><i class="fas fa-search-plus"></i></button>
                                    </div>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="idCardResetPositions" title="Put every dragged element back to its default place">
                                        <i class="fas fa-arrows-alt mr-1"></i>Reset positions
                                    </button>
                                    <a href="{{ $employeeMode ? route('hr.employee-id-cards.pdf', ['preview' => 1, 'inline' => 1]) : route('students.id-cards.pdf', ['preview_student_id' => 'first', 'card_type' => $selectedCardType, 'inline' => 1]) }}"
                                       class="btn btn-outline-primary btn-sm" id="idCardPreviewPdf" @if($employeeMode) data-employee="1" @endif target="_blank" rel="noopener"
                                       data-base-href="{{ $employeeMode ? route('hr.employee-id-cards.pdf') : route('students.id-cards.pdf') }}"
                                       title="Open the real PDF for one card, using the last saved settings">
                                        <i class="fas fa-file-pdf mr-1"></i>Preview PDF
                                    </a>
                                </div>
                                @include('pages.card-settings._live-preview', [
                                    'prefix' => 'idCard',
                                    'employeeMode' => $employeeMode,
                                    'previewType' => 'id',
                                    'cardType' => $selectedCardType,
                                    'showBack' => true,
                                    'previewLabel' => $previewLabel,
                                    'schoolName' => $setting?->name ?? 'School Name',
                                    'schoolDetailLine' => $setting?->address ?? '',
                                    'slogan' => $setting?->slogan ?? 'Stay Green, Be Bright',
                                    'frontTitle' => $frontTitle,
                                    'backTitle' => 'BACK',
                                    'backNotice' => 'If found, please return to the school.',
                                    'footerLine' => $setting?->whatsapp_number ?? '',
                                    'previewSettings' => $cardSettings?->toArray() ?? [],
                                    'logoUrl' => $currentCardLogoUrl,
                                    'cardPhotoFit' => $currentCardPhotoFit,
                                    'cardLogoFit' => $currentCardLogoFit,
                                    'principalSignatureUrl' => $currentCardPrincipalSignatureUrl,
                                    'schoolContactLine1' => $setting?->contact_number_1 ?? null,
                                    'schoolContactLine2' => $setting?->contact_number_2 ?? null,
                                    'schoolWhatsapp' => $setting?->whatsapp_number ?? null,
                                    'schoolEmail' => $setting?->email ?? null,
                                    'schoolWebsite' => $setting?->website ?? null,
                                    'schoolQrUrl' => $setting?->whatsapp_qr ? (file_exists(public_path($setting->whatsapp_qr)) ? asset($setting->whatsapp_qr) : null) : null,
                                    'showSchoolDetailFront' => $cardSettings?->card_show_school_detail_front ?? false,
                                    'showSchoolDetailBack' => $cardSettings?->card_show_school_detail_back ?? true,
                                    'showSloganFront' => $cardSettings?->card_show_slogan_front ?? true,
                                    'showSloganBack' => $cardSettings?->card_show_slogan_back ?? true,
                                    'showTitleFront' => $cardSettings?->card_show_title_front ?? true,
                                    'showTitleBack' => $cardSettings?->card_show_title_back ?? true,
                                    'showLogoFront' => $cardSettings?->card_show_logo_front ?? true,
                                    'showLogoBack' => $cardSettings?->card_show_logo_back ?? true,
                                    'showPhotoFront' => $cardSettings?->card_show_photo_front ?? true,
                                    'showBackNotice' => $cardSettings?->card_show_back_notice ?? true,
                                    'showBackStudentDetails' => $cardSettings?->card_show_back_student_details ?? true,
                                    'showBackSchoolContact' => $cardSettings?->card_show_back_school_contact ?? true,
                                    'showBackQr' => $cardSettings?->card_show_back_qr ?? true,
                                    'showBackSignature' => $cardSettings?->card_show_back_signature ?? true,
                                    'showFooterFront' => $cardSettings?->card_show_footer_front ?? true,
                                    'showFooterBack' => $cardSettings?->card_show_footer_back ?? true,
                                    'previewCardWidthValue' => $cardSettings?->card_width_value ?? 5.4,
                                    'previewCardHeightValue' => $cardSettings?->card_height_value ?? 8.56,
                                    'previewCardDimensionUnit' => $cardSettings?->card_dimension_unit ?? 'cm',
                                    'focusTargets' => [
                                        'logo' => 'cardLogoInput',
                                        'school_name' => 'cardSchoolNameColor',
                                        'school_detail' => 'cardSchoolDetailColor',
                                        'slogan' => 'cardSloganColor',
                                        'title' => 'cardTitleColor',
                                        'name' => 'cardNameColor',
                                        'student_detail_alignment' => 'cardStudentDetailAlignment',
                                        'student_detail_font_size' => 'cardStudentDetailFontSize',
                                        'student_detail_color' => 'cardStudentDetailColor',
                                        'back_notice' => 'cardBackNoticeColor',
                                        'footer' => 'cardFooterColor',
                                        'photo' => 'cardPhotoWidth',
                                        'principal_signature' => 'cardPrincipalSignatureInput',
                                        'photo_fit' => 'cardPhotoFit',
                                        'logo_fit' => 'cardLogoFit',
                                    ],
                                ])
                            </div>
                        </div>

                        <div class="col-12 col-lg-9 admit-seat-cards-modal-settings">
                            <ul class="nav nav-tabs csm-section-tabs mb-2" id="idCardSettingsTabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="idCardLayoutTab" data-toggle="tab" href="#idCardLayoutPane" role="tab" aria-controls="idCardLayoutPane" aria-selected="true">Paper &amp; card size</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="idCardPhotoTab" data-toggle="tab" href="#idCardPhotoPane" role="tab" aria-controls="idCardPhotoPane" aria-selected="false">Photo &amp; logo</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="idCardTypographyTab" data-toggle="tab" href="#idCardTypographyPane" role="tab" aria-controls="idCardTypographyPane" aria-selected="false">Text &amp; colors</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="idCardBackgroundTab" data-toggle="tab" href="#idCardBackgroundPane" role="tab" aria-controls="idCardBackgroundPane" aria-selected="false">Background</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="idCardVisibilityTab" data-toggle="tab" href="#idCardVisibilityPane" role="tab" aria-controls="idCardVisibilityPane" aria-selected="false">Show or hide</a>
                                </li>
                            </ul>

                            <div class="tab-content admit-seat-cards-settings-panel">
                                <div class="tab-pane fade show active" id="idCardLayoutPane" role="tabpanel" aria-labelledby="idCardLayoutTab">
                                    <div class="card mb-2 shadow-sm">
                                        <div class="card-header id-card-settings-section-header">
                                            <div class="d-flex align-items-center">
                                                <span class="badge badge-primary mr-2"><i class="fas fa-vector-square"></i></span>
                                                <div>
                                                        <h6 class="mb-0 font-weight-bold" style="font-size:12px;">Layout &amp; Grid</h6>
                                                    <small class="text-muted d-block">Tune the card grid, spacing, and page alignment.</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            @php
                                                $lv = fn ($name, $default) => old($name, $cardSettings?->{$name} ?? $default);
                                                $unit = $lv('card_dimension_unit', 'cm') === 'px' ? 'px' : 'cm';
                                                $num = function (string $name, string $id, string $label, string $tip, $default, array $attrs = [], string $col = 'col-6 col-xl-3') use ($lv, $unit) {
                                                    // Every *_value field is a length, so it is labelled with the chosen unit.
                                                    $suffix = str_ends_with($name, '_value') ? ' <span class="id-card-settings-unit">' . $unit . '</span>' : '';
                                                    $extra = collect($attrs)->map(fn ($v, $k) => $k . '="' . e($v) . '"')->implode(' ');
                                                    return '<div class="' . $col . ' mb-2"><div class="id-card-settings-field">'
                                                        . '<label class="id-card-settings-label" for="' . $id . '" data-toggle="tooltip" data-placement="top" title="' . e($tip) . '">' . e($label) . $suffix . '</label>'
                                                        . '<input type="number" name="' . $name . '" id="' . $id . '" class="form-control form-control-sm id-card-settings-control csm-input" ' . $extra . ' value="' . e($lv($name, $default)) . '">'
                                                        . '<div class="invalid-feedback" data-feedback-for="' . $name . '"></div>'
                                                        . '</div></div>';
                                                };
                                                $sel = function (string $name, string $id, string $label, string $tip, string $default, array $options, string $col = 'col-6 col-xl-3') use ($lv) {
                                                    $current = $lv($name, $default);
                                                    $opts = collect($options)->map(fn ($text, $value) => '<option value="' . $value . '"' . ($current === (string) $value ? ' selected' : '') . '>' . e($text) . '</option>')->implode('');
                                                    return '<div class="' . $col . ' mb-2"><div class="id-card-settings-field">'
                                                        . '<label class="id-card-settings-label" for="' . $id . '" data-toggle="tooltip" data-placement="top" title="' . e($tip) . '">' . e($label) . '</label>'
                                                        . '<select name="' . $name . '" id="' . $id . '" class="form-control form-control-sm id-card-settings-control csm-select">' . $opts . '</select>'
                                                        . '</div></div>';
                                                };
                                                $align = ['left' => 'Left', 'center' => 'Center', 'right' => 'Right'];
                                            @endphp

                                            <div class="csm-group">
                                                <div class="csm-group__title"><i class="fas fa-file-alt"></i>Sheet <small>paper and how many cards print on it</small></div>
                                                <div class="row align-items-start">
                                                    <div class="col-12 col-lg-9">
                                                        <div class="row">
                                                            {!! $sel('card_page_size', 'cardPageSize', 'Paper Size', 'Paper used for print and PDF.', 'a4', ['a4' => 'A4', 'letter' => 'Letter'], 'col-6 col-md-3') !!}
                                                            {!! $sel('card_page_orientation', 'cardPageOrientation', 'Orientation', 'Sheet orientation for print and PDF.', 'landscape', ['landscape' => 'Landscape', 'portrait' => 'Portrait'], 'col-6 col-md-3') !!}
                                                            {!! $num('cards_per_page', 'cardCardsPerPage', 'Cards per page', 'Total cards (front + back pairs) on a page.', 4, ['min' => 1, 'max' => 12], 'col-6 col-md-3') !!}
                                                            {!! $num('cards_per_row', 'cardCardsPerRow', 'Cards across', 'How many front + back pairs sit side by side.', 2, ['min' => 1, 'max' => 10], 'col-6 col-md-3') !!}
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-lg-3 mb-2">
                                                        <div class="csm-sheet" id="idCardSheetDiagram" role="img" aria-label="Sheet layout preview"></div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="csm-group">
                                                <div class="csm-group__title"><i class="fas fa-id-card"></i>Card size <small>one card, front and back are identical</small></div>
                                                <div class="row">
                                                    <div class="col-6 col-xl-3 mb-2">
                                                        <div class="id-card-settings-field">
                                                            <label class="id-card-settings-label" for="cardSizePreset" data-toggle="tooltip" data-placement="top" title="Standard card sizes. Picking one fills width and height.">Size Preset</label>
                                                            <select id="cardSizePreset" class="form-control form-control-sm id-card-settings-control csm-select">
                                                                <option value="cr80p">CR80 portrait · 54 × 85.6 mm</option>
                                                                <option value="cr80l">CR80 landscape · 85.6 × 54 mm</option>
                                                                <option value="custom">Custom</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    {!! $num('card_width_value', 'cardCardWidth', 'Card Width', 'Width of each rendered card.', 5.4, ['min' => 0.1, 'step' => 0.01]) !!}
                                                    {!! $num('card_height_value', 'cardCardHeight', 'Card Height', 'Height of each rendered card.', 8.56, ['min' => 0.1, 'step' => 0.01]) !!}
                                                    {!! $sel('card_dimension_unit', 'cardDimensionUnit', 'Unit', 'Unit for every measurement. Changing it converts the numbers.', 'cm', ['cm' => 'Centimeter (cm)', 'px' => 'Pixel (px)']) !!}
                                                </div>
                                            </div>

                                            <details class="csm-advanced csm-group mb-0">
                                                <summary><i class="fas fa-chevron-right" aria-hidden="true"></i>Alignment &amp; spacing <small>optional, the standard values suit most schools</small></summary>
                                                <div class="row">
                                                    {!! $num('grid_gap_value', 'cardGridGap', 'Space between cards', 'Spacing between cards on the sheet.', 0.5, ['min' => 0.1, 'step' => 0.01], 'col-6 col-xl-3') !!}
                                                    {!! $sel('card_front_alignment', 'cardFrontAlignment', 'Front text position', 'Controls the front card content alignment.', 'center', $align) !!}
                                                    {!! $sel('card_back_alignment', 'cardBackAlignment', 'Back text position', 'Controls the back card content alignment.', 'center', $align) !!}
                                                    {!! $num('card_front_padding_value', 'cardFrontPadding', 'Front edge space', 'Inner spacing around the front card content (photo, name, details).', 0.8, ['min' => 0, 'step' => 0.01]) !!}
                                                    {!! $num('card_back_padding_value', 'cardBackPadding', 'Back edge space', 'Inner spacing around the back card content.', 0.8, ['min' => 0, 'step' => 0.01]) !!}
                                                    {!! $num('card_front_header_padding_value', 'cardFrontHeaderPadding', 'Front top band space', 'Spacing inside the coloured header on the front (logo, school name, title).', 0.3, ['min' => 0, 'max' => 5, 'step' => 0.01]) !!}
                                                    {!! $num('card_back_header_padding_value', 'cardBackHeaderPadding', 'Back top band space', 'Spacing inside the coloured header on the back.', 0.3, ['min' => 0, 'max' => 5, 'step' => 0.01]) !!}
                                                </div>
                                            </details>

                                            <div id="idCardLayoutFitNotice" class="alert alert-info py-2 px-3 mt-3 mb-0" style="font-size:12px" role="status" aria-live="polite"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="idCardPhotoPane" role="tabpanel" aria-labelledby="idCardPhotoTab">
                                    @php
                                        $num = fn (string $name, $default) => old($name, $cardSettings?->{$name} ?? $default);
                                        $lengthUnit = $num('card_dimension_unit', 'cm') === 'px' ? 'px' : 'cm';
                                        $fits = ['cover' => 'Fill the frame', 'contain' => 'Show the whole image'];
                                        // [input id, file field, title, hint, accept, preview id, current url, empty text]
                                        $uploads = [
                                            ['cardLogoInput', 'card_logo', 'School logo', 'Shown in the top band.', 'image/*', 'cardLogoPreview', $currentCardLogoUrl, 'No logo'],
                                            ['cardPrincipalSignatureInput', 'card_principal_signature', 'Principal signature', 'Shown on the back. PNG or JPG.', 'image/png,image/jpeg', 'cardPrincipalSignaturePreview', $currentCardPrincipalSignatureUrl, 'No signature'],
                                        ];
                                    @endphp
                                    <div class="card mb-2 shadow-sm">
                                        <div class="card-body">
                                            <div class="csm-group">
                                                <div class="csm-group__title">Student photo</div>
                                                <div class="row">
                                                    @foreach([['card_photo_width_value', 'cardPhotoWidth', 'Width', 1.8], ['card_photo_height_value', 'cardPhotoHeight', 'Height', 2.7]] as [$name, $id, $label, $default])
                                                        <div class="col-6 col-md-4 mb-2">
                                                            <label class="id-card-settings-label" for="{{ $id }}">{{ $label }} <span class="id-card-settings-unit">{{ $lengthUnit }}</span></label>
                                                            <input type="number" name="{{ $name }}" id="{{ $id }}" class="form-control form-control-sm id-card-settings-control csm-input" min="0.1" step="0.01" value="{{ $num($name, $default) }}">
                                                        </div>
                                                    @endforeach
                                                    <div class="col-12 col-md-4 mb-2">
                                                        <label class="id-card-settings-label" for="cardPhotoFit">Fit</label>
                                                        <select name="card_photo_fit" id="cardPhotoFit" class="form-control form-control-sm id-card-settings-control csm-select">
                                                            @foreach($fits as $value => $text)
                                                                <option value="{{ $value }}" {{ $currentCardPhotoFit === $value ? 'selected' : '' }}>{{ $text }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>

                                            @foreach($uploads as [$inputId, $field, $title, $hint, $accept, $previewId, $url, $empty])
                                                <div class="csm-group {{ $loop->last ? 'mb-0' : '' }}">
                                                    <div class="csm-group__title">{{ $title }} <small>{{ $hint }}</small></div>
                                                    <div class="csm-upload">
                                                        <div class="id-card-upload-preview__stage id-card-upload-preview__stage--thumb">
                                                            <img id="{{ $previewId }}" src="{{ $url ?? '' }}" alt="{{ $title }} preview" class="{{ $url ? '' : 'd-none' }}" style="max-width:100%; object-fit: contain;">
                                                            <div class="small text-muted text-center {{ $url ? 'd-none' : '' }}">{{ $empty }}</div>
                                                        </div>
                                                        <div class="csm-upload__main">
                                                            <input type="file" name="{{ $field }}" id="{{ $inputId }}" class="d-none" accept="{{ $accept }}">
                                                            <div class="csm-upload__buttons">
                                                                <label class="ds-btn ds-btn--secondary ds-btn--sm mb-0" for="{{ $inputId }}"><i class="fas fa-upload mr-1"></i>Upload</label>
                                                                <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-edit-image="{{ $inputId }}"><i class="fas fa-crop-alt mr-1"></i>Crop / remove background</button>
                                                            </div>
                                                            @if($field === 'card_logo')
                                                                <div class="row mt-2">
                                                                    <div class="col-6">
                                                                        <label class="id-card-settings-label" for="cardLogoSize">Size <span class="id-card-settings-unit">{{ $lengthUnit }}</span></label>
                                                                        <input type="number" name="card_logo_size_value" id="cardLogoSize" class="form-control form-control-sm id-card-settings-control csm-input" min="0.1" step="0.01" value="{{ $num('card_logo_size_value', 0.8) }}">
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <label class="id-card-settings-label" for="cardLogoFit">Fit</label>
                                                                        <select name="card_logo_fit" id="cardLogoFit" class="form-control form-control-sm id-card-settings-control csm-select">
                                                                            @foreach(array_reverse($fits, true) as $value => $text)
                                                                                <option value="{{ $value }}" {{ $currentCardLogoFit === $value ? 'selected' : '' }}>{{ $text }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="idCardTypographyPane" role="tabpanel" aria-labelledby="idCardTypographyTab">
                                    @php
                                        $typo = fn (string $name, $default) => old($name, $cardSettings?->{$name} ?? $default);
                                        $who = $employeeMode ? 'Employee' : 'Student';
                                        // group => [label, where it shows, [size field, id, default] or null, [colour field, id, default]]
                                        $textGroups = [
                                            'Top band' => [
                                                ['School name', 'front and back', ['card_school_name_font_size', 'cardSchoolNameFontSize', 7.2], ['card_school_name_text_color', 'cardSchoolNameColor', '#ffffff']],
                                                ['School address', 'front, size also sets the return notice', ['card_school_detail_font_size', 'cardSchoolDetailFontSize', 5.4], ['card_school_detail_text_color', 'cardSchoolDetailColor', '#e5e7eb']],
                                                ['Slogan', 'front and back', ['card_slogan_font_size', 'cardSloganFontSize', 4.8], ['card_slogan_text_color', 'cardSloganColor', '#e5e7eb']],
                                                ['Card title', 'front and back', ['card_title_font_size', 'cardTitleFontSize', 4.7], ['card_title_text_color', 'cardTitleColor', '#ffffff']],
                                            ],
                                            $who => [
                                                [$who . ' name', 'front', ['card_name_font_size', 'cardNameFontSize', 7.2], ['card_name_text_color', 'cardNameColor', '#1e3a5f']],
                                                [$who . ' details', 'front and back', ['card_student_detail_font_size', 'cardStudentDetailFontSize', 4.6], ['card_student_detail_text_color', 'cardStudentDetailColor', '#111827']],
                                            ],
                                            'Back and footer' => [
                                                ['Return notice', 'back', null, ['card_back_notice_text_color', 'cardBackNoticeColor', '#94a3b8']],
                                                ['Footer', 'front and back', null, ['card_footer_text_color', 'cardFooterColor', '#e5e7eb']],
                                            ],
                                        ];
                                    @endphp
                                    <div class="card mb-2 shadow-sm">
                                        <div class="card-body">
                                            <div class="csm-text-row csm-text-row--head" aria-hidden="true">
                                                <span>Text</span><span>Size (pt)</span><span>Color</span>
                                            </div>
                                            @foreach($textGroups as $group => $items)
                                                <div class="csm-toggle-area">{{ $group }}</div>
                                                @foreach($items as [$label, $where, $size, $colour])
                                                    <div class="csm-text-row">
                                                        <label class="csm-text-row__name" for="{{ $size[1] ?? $colour[1] }}">{{ $label }} <small>{{ $where }}</small></label>
                                                        <div>
                                                            @if($size)
                                                                <input type="number" name="{{ $size[0] }}" id="{{ $size[1] }}" aria-label="{{ $label }} size in points" class="form-control form-control-sm id-card-settings-control csm-input" min="1" max="24" step="0.1" value="{{ $typo($size[0], $size[2]) }}">
                                                            @endif
                                                        </div>
                                                        <div>
                                                            <input type="color" name="{{ $colour[0] }}" id="{{ $colour[1] }}" aria-label="{{ $label }} color" class="id-card-settings-color-native csm-color-native" value="{{ $typo($colour[0], $colour[2]) }}">
                                                            <span id="{{ $colour[1] }}Preview" class="d-none"></span>
                                                        </div>
                                                    </div>
                                                @endforeach
                                                @if($group === $who)
                                                    <div class="csm-text-row">
                                                        <label class="csm-text-row__name" for="cardStudentDetailAlignment">Details position <small>front and back</small></label>
                                                        <div class="csm-text-row__wide">
                                                            <select name="card_student_detail_alignment" id="cardStudentDetailAlignment" class="form-control form-control-sm id-card-settings-control csm-select">
                                                                @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $value => $text)
                                                                    <option value="{{ $value }}" {{ $typo('card_student_detail_alignment', 'left') === $value ? 'selected' : '' }}>{{ $text }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                @endif
                                            @endforeach
                                            <p class="id-card-settings-note">Headings on the back use the Background color.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="idCardBackgroundPane" role="tabpanel" aria-labelledby="idCardBackgroundTab">
                                    <div class="card mb-2 shadow-sm">
                                        <div class="card-header id-card-settings-section-header">
                                            <div class="d-flex align-items-center">
                                                <span class="badge badge-primary mr-2"><i class="fas fa-fill-drip"></i></span>
                                                <h6 class="mb-0 font-weight-bold">Background</h6>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            @php
                                                // [name, solid / blend start, blend end]
                                                $colorPresets = [
                                                    ['Green', '#137a00', '#2fae1c'], ['Navy', '#1e3a5f', '#2563eb'], ['Blue', '#1d4ed8', '#38bdf8'],
                                                    ['Maroon', '#7f1d1d', '#b91c1c'], ['Purple', '#5b21b6', '#8b5cf6'], ['Charcoal', '#111827', '#475569'],
                                                ];
                                                $colorFields = [
                                                    ['card_solid_color', 'cardSolidColor', 'Color', '#1e3a5f', 'card-color-solid-field', $selectedColorType === 'solid'],
                                                    ['card_color_gradient_1', 'cardColorGradient1', 'From', '#1e3a5f', 'card-color-gradient-field', $selectedColorType !== 'solid'],
                                                    ['card_color_gradient_2', 'cardColorGradient2', 'To', '#2563eb', 'card-color-gradient-field', $selectedColorType !== 'solid'],
                                                ];
                                            @endphp
                                            <p class="csm-bg-intro">Color of the top and bottom bands on the card.</p>

                                            <div class="id-card-background-settings">
                                                <div class="csm-bg-row">
                                                    <span class="csm-bg-row__label">Style</span>
                                                    <div class="btn-group btn-group-toggle csm-bg-toggle d-flex" data-toggle="buttons">
                                                        @foreach(['solid' => 'One color', 'gradient' => 'Two-color blend'] as $type => $typeLabel)
                                                            <label class="btn btn-outline-primary btn-sm {{ $selectedColorType === $type ? 'active' : '' }}">
                                                                <input type="radio" name="card_color_type" value="{{ $type }}" {{ $selectedColorType === $type ? 'checked' : '' }}> {{ $typeLabel }}
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div class="csm-bg-row">
                                                    <span class="csm-bg-row__label">Quick picks</span>
                                                    <div class="csm-presets">
                                                        @foreach($colorPresets as [$presetName, $from, $to])
                                                            <button type="button" class="csm-preset js-color-preset" data-from="{{ $from }}" data-to="{{ $to }}">
                                                                <span style="background: {{ $from }}"></span>{{ $presetName }}
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div class="csm-bg-row">
                                                    <span class="csm-bg-row__label">Your own</span>
                                                    <div class="csm-bg-colors">
                                                        @foreach($colorFields as [$name, $id, $label, $default, $class, $visible])
                                                            @php $value = old($name, $cardSettings?->{$name} ?? $default); @endphp
                                                            <label class="csm-color-field {{ $class }} {{ $visible ? '' : 'd-none' }}" for="{{ $id }}">
                                                                <input type="color" name="{{ $name }}" id="{{ $id }}" class="id-card-settings-color-native csm-color-native" value="{{ $value }}">
                                                                <span>{{ $label }} <code data-hex-for="{{ $id }}">{{ $value }}</code></span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div class="csm-bg-row">
                                                    <span class="csm-bg-row__label">Result</span>
                                                    <div id="cardThemePreview" class="border rounded flex-fill" style="height: 30px;"></div>
                                                </div>
                                            </div>

                                            <div class="custom-control custom-switch csm-bg-none">
                                                <input type="checkbox" class="custom-control-input" name="card_is_transparent" id="cardIsTransparent" value="1" {{ $selectedTransparent ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="cardIsTransparent">Transparent Background<small>No band color; white text changes to dark.</small></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="idCardVisibilityPane" role="tabpanel" aria-labelledby="idCardVisibilityTab">
                                    <div class="row">
                                        @foreach(['front' => 'Front side', 'back' => 'Back side'] as $side => $sideTitle)
                                            <div class="col-12 col-md-6 mb-2">
                                                <div class="card shadow-sm h-100">
                                                    <div class="card-header id-card-settings-section-header">
                                                        <h6 class="mb-0 font-weight-bold">Visibility — {{ $sideTitle }}</h6>
                                                    </div>
                                                    <div class="card-body">
                                                        @foreach(collect($visibilityRows)->where('side', $side)->groupBy('area') as $area => $areaRows)
                                                            <div class="csm-toggle-area">{{ $area }}</div>
                                                            @foreach($areaRows as $row)
                                                                <div class="custom-control custom-switch csm-toggle">
                                                                    <input
                                                                        type="checkbox"
                                                                        class="custom-control-input"
                                                                        name="{{ $row['name'] }}"
                                                                        id="{{ $row['id'] }}"
                                                                        {{ ($errors->any() ? old($row['name']) : ($cardSettings?->{$row['name']} ?? ($row['default'] ?? true))) ? 'checked' : '' }}>
                                                                    <label class="custom-control-label" for="{{ $row['id'] }}">{{ $row['label'] }}</label>
                                                                </div>
                                                            @endforeach
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <p class="id-card-settings-note">Switch off anything you don't want printed on the card.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer id-card-settings-modal-footer card-settings-modal-footer">
                    <div class="mr-auto d-flex flex-wrap align-items-center" style="gap:8px">
                        <button type="button" class="ds-btn ds-btn--secondary" id="idCardResetDefaults" title="Restore the standard ID card preset (then press Save Settings)">
                            <i class="fas fa-undo mr-1"></i>Reset to defaults
                        </button>
                        @unless($employeeMode)
                            <button type="button" class="ds-btn ds-btn--secondary" id="idCardCopySettings" title="Copy layout, colours and visibility from the other card type (then press Save Settings)">
                                <i class="fas fa-copy mr-1"></i>Copy from <span id="idCardCopySourceLabel">{{ $isLibraryCard ? 'ID card' : 'Library card' }}</span>
                            </button>
                        @endunless
                    </div>
                    <span id="idCardFooterDirty" class="csm-dirty d-none" role="status"><i class="fas fa-circle"></i>Unsaved changes</span>
                    @if($settingsOnly)
                        <a href="{{ $settingsBackUrl }}" class="ds-btn ds-btn--secondary js-id-card-settings-back d-md-none">Back to cards</a>
                    @else
                        <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">Close</button>
                    @endif
                    <button type="submit" class="ds-btn ds-btn--primary">Save Settings</button>
                </div>
            </form>
            @include('pages.generate-id-cards._image-editor')
        </div>
    </div>
</div>
