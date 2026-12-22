{{--
    Student form, shared by the create, admission and edit pages. Compact form style: docs/design/compact-admin-ui.md.
    Its behaviour (presets, roll lookup, guardian, documents) is in scripts/student/main_script;
    the photo picker and crop are in partials/photo-crop.
    $formAction: where the form posts to.
    @include passes every variable on this page to _field, so don't name one $options, $type, $value, $id or similar here.
--}}
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $student = $student ?? null;
    $academic = $academicInfo ?? null;
    $isEdit = (bool) $student;
    $title = $isEdit ? __('Edit student') : __('Add student');

    $names = fn ($items) => $items->pluck('name_en', 'id');
    $places = fn ($items) => $items->mapWithKeys(fn ($item) => [$item->id => $item->name . ' - ' . $item->bn_name]);
    $professionOptions = $professions->pluck('name', 'id');
    // Districts, police stations and post offices start with only what the selected parent needs
    // (App\Support\AddressOptions); scripts/common/load_location loads the rest when a parent changes.
    $placeOptionsFor = fn (string $kind) => [
        'division_id' => [__('Division'), $places($divisions)],
        'district_id' => [__('District'), $places($addressOptions[$kind]['districts'])],
        'police_station_id' => [__('Police Station'), $places($addressOptions[$kind]['policeStations'])],
        'post_office_id' => [__('Post Office'), $places($addressOptions[$kind]['postOffices'])],
    ];

    $guardianType = (int) old('guardian_type', $student?->guardian_type ?? 1);
    $photoUrl = $student?->image ? asset($student->image) : null;
    $documentLabels = [
        'birth_certificate_file' => __('Birth certificate'),
        'father_nid_file' => __("Father's NID"),
        'mother_nid_file' => __("Mother's NID"),
        'guardian_nid_file' => __("Guardian's NID"),
    ];
    // Uploading one of these fills in these fields: document => [kind of document, [what is read => [field id, label]]].
    $scannedFields = filled(config('services.gemini.key')) ? [
        'birth_certificate_file' => ['birth_certificate', [
            'name_en' => ['full_name_en', __('Full name (English)')],
            'name_bn' => ['full_name_bn', __('Full name (Bangla)')],
            'date_of_birth' => ['date_of_birth', __('Date of birth')],
            'gender' => ['gender', __('Gender')],
            'number' => ['birth_certificate_number', __('Birth certificate number')],
            'father_name' => ['father_name', __("Father's name")],
            'mother_name' => ['mother_name', __("Mother's name")],
            'permanent_address' => ['permanent_address', __('Permanent address')],
        ]],
    ] : [];
    // BANBEIS lists: active items, plus whatever this student already has (it may have been deactivated since).
    $ethnicGroupOptions = \App\Models\EthnicGroup::forDropdown($student?->ethnic_group_id)->mapWithKeys(fn ($item) => [$item->id => $item->label()]);
    $incomeRangeOptions = \App\Models\IncomeRange::forDropdown($student?->monthly_income_range_id)->mapWithKeys(fn ($item) => [$item->id => $item->label()]);
    $savedDisabilityTypeIds = $student ? $student->disabilityTypes->pluck('id')->all() : [];
    $disabilityTypeOptions = \App\Models\DisabilityType::forDropdown($savedDisabilityTypeIds);
    $checkedDisabilityTypeIds = array_map('intval', (array) old('disability_type_ids', $savedDisabilityTypeIds));
    $isDisabled = (int) old('disable', (int) ($student?->disable ?? 0)) === 1;
    $isEthnicMinority = (int) old('is_ethnic_minority', (int) ($student?->is_ethnic_minority ?? 0)) === 1;
    // The scans are served by a route that needs one of these permissions.
    $canViewDocuments = (bool) auth()->user()?->hasAnyPermission(['view_students', 'view_card_add_student']);
@endphp

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" id="studentForm">
    @csrf
    {{-- Enter in a text field uses the form's first submit button; this keeps it a plain save. --}}
    <button type="submit" hidden tabindex="-1" aria-hidden="true"></button>

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.index') }}">{{ __('Students') }}</a> / {{ $isEdit ? ($student->full_name_en ?: $student->student_cid) : __('New') }}</div>
            <h1 class="ds-page-header__title">{{ $title }}</h1>
        </div>
        <div class="ds-page-header__actions">
            @unless($isEdit)
                <label class="ds-check-row" for="minimalView" style="margin: 0;" title="{{ __('Show only the fields marked *') }}"><input type="checkbox" id="minimalView">{{ __('Required fields only') }}</label>
                <button type="button" id="savePresetBtn" class="ds-btn ds-btn--ghost" title="{{ __('Remember the class, address and other repeated choices on this device') }}">{{ __('Save preset') }}</button>
                <button type="button" id="clearPresetBtn" class="ds-btn ds-btn--ghost">{{ __('Clear preset') }}</button>
            @endunless
            <a class="ds-btn ds-btn--secondary" href="{{ route('students.index') }}">{{ __('Cancel') }}</a>
            @if($isEdit)<span class="ds-unsaved ds-hide-phone" data-unsaved hidden><i class="fas fa-circle" aria-hidden="true"></i>{{ __('Unsaved changes') }}</span>@endif
            <button class="ds-btn ds-btn--primary ds-hide-phone" type="submit" @if($isEdit) data-save-changes disabled @endif><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Save student') }}</button>
        </div>
    </header>

    @if($errors->any())
        <div class="ds-alert-inline" role="alert" style="margin-bottom: var(--sp-3);">
            <strong>{{ __('Please check the form.') }}</strong>
            <ul class="mb-0 mt-1 pl-3">
                @foreach($errors->getMessages() as $field => $messages)
                    @foreach($messages as $message)
                        <li><a href="#" style="color: inherit; text-decoration: underline;" data-error-field="{{ $field }}">{{ $message }}</a></li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Side first when the columns stack: the birth certificate upload fills most of the form. --}}
    <div class="ds-split ds-split--side-first">
        <div class="ds-card ds-split__main">
            <section class="ds-section">
                <div class="ds-section__head">
                    <h2 class="ds-section__title">{{ __('Class placement') }}</h2>
                    @unless($isEdit)<span class="ds-section__note">{{ __('Student ID and roll are filled in automatically') }}</span>@endunless
                </div>
                <div class="ds-form-grid ds-form-grid--pairs ds-form-grid--one-row">
                    {{-- A new student starts as admitted today; editing keeps the saved date, even an empty one. --}}
                    @include('pages.students._field', ['name' => 'admission_date', 'label' => __('Admission date'), 'type' => 'date', 'value' => $isEdit ? $student?->admission_date?->format('Y-m-d') : now()->toDateString()])
                    @include('pages.students._field', ['name' => 'academic_session_id', 'id' => 'academicSessionSelect', 'label' => __('Academic session'), 'options' => $names($academicSessions), 'empty' => __('Select session'), 'value' => $academic?->academic_session_id, 'required' => true])
                    @include('pages.students._field', ['name' => 'school_class_id', 'id' => 'classSelect', 'label' => __('Class'), 'options' => $names($classes), 'empty' => __('Select class'), 'value' => $academic?->school_class_id, 'required' => true])
                    @include('pages.students._field', ['name' => 'section_id', 'id' => 'sectionSelect', 'label' => __('Section'), 'options' => $names($sections), 'empty' => __('Select section'), 'value' => $academic?->section_id, 'required' => true])
                    @include('pages.students._field', ['name' => 'group_id', 'id' => 'groupSelect', 'label' => __('Group'), 'options' => $names($groups), 'empty' => __('No group'), 'value' => $academic?->group_id])
                    @include('pages.students._field', ['name' => 'roll', 'label' => __('Roll number'), 'value' => $academic?->roll, 'attrs' => ['readonly' => $isEdit ? null : 'readonly']])
                    @include('pages.students._field', ['name' => 'student_cid', 'label' => __('Student ID'), 'value' => $student?->student_cid ?? ($nextStudentCid ?? ''), 'attrs' => ['readonly' => $isEdit ? null : 'readonly']])
                </div>
            </section>

            <section class="ds-section">
                <div class="ds-section__head"><h2 class="ds-section__title">{{ __('Student') }}</h2></div>
                <div class="ds-form-grid ds-form-grid--pairs">
                    @include('pages.students._field', ['name' => 'full_name_en', 'label' => __('Full name (English)'), 'value' => $student?->full_name_en, 'required' => true, 'class' => 'ds-phone-full'])
                    @include('pages.students._field', ['name' => 'full_name_bn', 'label' => __('Full name (Bangla)'), 'value' => $student?->full_name_bn, 'class' => 'ds-phone-full'])
                    @include('pages.students._field', ['name' => 'date_of_birth', 'label' => __('Date of birth'), 'type' => 'date', 'value' => $student?->date_of_birth?->format('Y-m-d')])
                    @include('pages.students._field', ['name' => 'birth_certificate_number', 'label' => __('Birth certificate number'), 'value' => $student?->birth_certificate_number, 'attrs' => ['inputmode' => 'numeric'], 'hint' => __('17 digits. Bangla digits are fine.'), 'class' => 'ds-phone-full'])
                    @include('pages.students._field', ['name' => 'gender', 'label' => __('Gender'), 'options' => \App\Models\Student::GENDERS, 'empty' => __('Select gender'), 'value' => $student?->gender, 'required' => true])
                    @include('pages.students._field', ['name' => 'religion', 'label' => __('Religion'), 'options' => \App\Models\Student::RELIGIONS, 'empty' => __('Select religion'), 'value' => $student?->religion, 'required' => true])
                    @include('pages.students._field', ['name' => 'blood_group', 'label' => __('Blood group'), 'options' => \App\Models\Student::BLOOD_GROUPS, 'empty' => __('Not known'), 'value' => $student?->blood_group])
                    @include('pages.students._field', ['name' => 'is_ethnic_minority', 'id' => 'isEthnicMinority', 'label' => __('Ethnic minority'), 'options' => [0 => __('No'), 1 => __('Yes')], 'value' => (int) ($student?->is_ethnic_minority ?? 0)])
                    <div id="ethnicGroupField" class="ds-field" @unless($isEthnicMinority) hidden @endunless>
                        @include('pages.students._field', ['name' => 'ethnic_group_id', 'label' => __('Ethnic group'), 'options' => $ethnicGroupOptions, 'empty' => __('Select ethnic group'), 'value' => $student?->ethnic_group_id, 'required' => true, 'disabled' => ! $isEthnicMinority])
                    </div>
                    @include('pages.students._field', ['name' => 'disable', 'id' => 'disableSelect', 'label' => __('Disability'), 'options' => [0 => __('No'), 1 => __('Yes')], 'value' => (int) ($student?->disable ?? 0)])
                </div>
                <fieldset id="disabilityTypesField" class="ds-field {{ $errors->has('disability_type_ids') ? 'has-error' : '' }}" data-field="disability_type_ids" style="margin-top: var(--sp-3);" @unless($isDisabled) hidden @endunless>
                    <legend class="ds-field__label">{{ __('Type of disability') }} <b>*</b></legend>
                    <div style="display: flex; flex-wrap: wrap; gap: var(--sp-1) var(--sp-4);">
                        @foreach($disabilityTypeOptions as $disabilityType)
                            <label class="ds-check-row" style="margin: 0;">
                                <input type="checkbox" name="disability_type_ids[]" value="{{ $disabilityType->id }}" @checked(in_array($disabilityType->id, $checkedDisabilityTypeIds, true))>{{ $disabilityType->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('disability_type_ids')<p class="ds-field__error">{{ $message }}</p>@enderror
                </fieldset>
            </section>

            <section class="ds-section">
                <div class="ds-section__head"><h2 class="ds-section__title">{{ __('Parents') }}</h2></div>
                <div class="ds-form-columns">
                    @foreach(['mother' => __('Mother'), 'father' => __('Father')] as $parent => $parentLabel)
                        <div role="group" aria-labelledby="{{ $parent }}Heading">
                            <h3 class="ds-subhead" id="{{ $parent }}Heading">{{ $parentLabel }}</h3>
                            <div class="ds-form-grid ds-form-grid--pairs">
                                @include('pages.students._field', ['name' => $parent . '_name', 'label' => __('Name'), 'value' => $student?->{$parent . '_name'}, 'required' => true, 'class' => 'ds-field--full'])
                                @include('pages.students._field', ['name' => $parent . '_phone', 'label' => __('Phone'), 'value' => $student?->{$parent . '_phone'}, 'attrs' => ['inputmode' => 'tel']])
                                @include('pages.students._field', ['name' => $parent . '_nid_number', 'label' => __('NID number'), 'value' => $student?->{$parent . '_nid_number'}, 'attrs' => ['inputmode' => 'numeric']])
                                @include('pages.students._field', ['name' => $parent . 's_profession_id', 'label' => __('Profession'), 'options' => $professionOptions, 'empty' => __('Select profession'), 'value' => $student?->{$parent . 's_profession_id'}])
                                @include('pages.students._field', ['name' => $parent . '_email', 'label' => __('Email'), 'type' => 'email', 'value' => $student?->{$parent . '_email'}, 'class' => 'ds-phone-full'])
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="ds-form-grid ds-form-grid--pairs" style="margin-top: var(--sp-3);">
                    @include('pages.students._field', ['name' => 'monthly_income_range_id', 'label' => __('Family monthly income (Tk)'), 'options' => $incomeRangeOptions, 'empty' => __('Select income range'), 'value' => $student?->monthly_income_range_id])
                    @if(filled($student?->annual_income))
                        <div class="ds-field">
                            <span class="ds-field__label">{{ __('Family annual income (old record)') }}</span>
                            <div class="ds-input" style="display: flex; align-items: center;" aria-readonly="true">{{ $student->annual_income }}</div>
                        </div>
                    @endif
                </div>
            </section>

            <section class="ds-section" data-minimal-hide>
                <div class="ds-section__head"><h2 class="ds-section__title" id="guardianHeading">{{ __('Guardian') }}</h2></div>
                <div data-field="guardian_type" style="max-width: 360px;">
                    <div class="ds-seg {{ $errors->has('guardian_type') ? 'is-invalid' : '' }}" role="radiogroup" aria-labelledby="guardianHeading">
                        @foreach([1 => __('Father'), 2 => __('Mother'), 3 => __('Other')] as $typeId => $typeLabel)
                            <input type="radio" name="guardian_type" id="guardian_type_{{ $typeId }}" value="{{ $typeId }}" @checked($guardianType === $typeId)>
                            <label for="guardian_type_{{ $typeId }}">{{ $typeLabel }}</label>
                        @endforeach
                    </div>
                    @error('guardian_type')<p class="ds-field__error">{{ $message }}</p>@enderror
                </div>
                <div id="guardianInfoFields" class="ds-form-grid ds-form-grid--pairs" style="margin-top: var(--sp-3);" @if($guardianType !== 3) hidden @endif>
                    @include('pages.students._field', ['name' => 'guardian_name', 'label' => __('Guardian name'), 'value' => $student?->guardian_name, 'class' => 'ds-phone-full'])
                    @include('pages.students._field', ['name' => 'guardian_relation', 'label' => __('Relation to student'), 'value' => $student?->guardian_relation])
                    @include('pages.students._field', ['name' => 'guardian_phone', 'label' => __('Phone'), 'value' => $student?->guardian_phone, 'attrs' => ['inputmode' => 'tel']])
                    @include('pages.students._field', ['name' => 'guardian_email', 'label' => __('Email'), 'type' => 'email', 'value' => $student?->guardian_email, 'class' => 'ds-phone-full'])
                    @include('pages.students._field', ['name' => 'guardian_profession_id', 'label' => __('Profession'), 'options' => $professionOptions, 'empty' => __('Select profession'), 'value' => $student?->guardian_profession_id])
                    @include('pages.students._field', ['name' => 'guardian_address', 'label' => __('Guardian address'), 'type' => 'textarea', 'value' => $student?->guardian_address, 'class' => 'ds-field--full'])
                </div>
            </section>

            <section class="ds-section" data-minimal-hide>
                <div class="ds-section__head"><h2 class="ds-section__title">{{ __('Address') }}</h2></div>
                <div class="ds-form-columns">
                    @foreach(['present' => __('Present address'), 'permanent' => __('Permanent address')] as $kind => $kindLabel)
                        <div role="group" aria-labelledby="{{ $kind }}Heading">
                            <div class="ds-subhead-row">
                                <h3 class="ds-subhead" id="{{ $kind }}Heading">{{ $kindLabel }}</h3>
                                @if($kind === 'permanent')
                                    <label class="ds-check-row" for="same_address"><input type="checkbox" id="same_address">{{ __('Same as present address') }}</label>
                                @endif
                            </div>
                            <div id="{{ $kind }}_address_section">
                                <div class="ds-form-grid ds-form-grid--pairs">
                                    @foreach($placeOptionsFor($kind) as $suffix => [$placeLabel, $placeList])
                                        @include('pages.students._field', ['name' => $kind . '_' . $suffix, 'label' => $placeLabel, 'options' => $placeList, 'empty' => $placeLabel, 'value' => $student?->{$kind . '_' . $suffix}])
                                    @endforeach
                                    @include('pages.students._field', ['name' => $kind . '_union_ward', 'label' => __('Union / ward'), 'value' => $student?->{$kind . '_union_ward'}])
                                    @include('pages.students._field', ['name' => $kind . '_village', 'label' => __('Village / area'), 'value' => $student?->{$kind . '_village'}])
                                    @include('pages.students._field', ['name' => $kind . '_address', 'label' => __('Road, house'), 'type' => 'textarea', 'value' => $student?->{$kind . '_address'}, 'class' => 'ds-field--full'])
                                </div>
                            </div>
                            @if($kind === 'permanent')
                                <div class="ds-same-note">{{ __('Copied from the present address.') }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="ds-section" data-minimal-hide>
                <div class="ds-section__head">
                    <h2 class="ds-section__title">{{ __('Previous school') }}</h2>
                    <span class="ds-section__note">{{ __('Optional') }}</span>
                </div>
                <div class="ds-form-grid ds-form-grid--pairs">
                    @include('pages.students._field', ['name' => 'previous_school', 'label' => __('School name'), 'value' => $student?->previous_school, 'class' => 'ds-phone-full'])
                    @include('pages.students._field', ['name' => 'previous_class_appeared', 'label' => __('Class'), 'id' => 'previous_class_appeared', 'value' => $student?->previous_class_appeared])
                    @include('pages.students._field', ['name' => 'tc_number', 'label' => __('TC number'), 'value' => $student?->tc_number])
                </div>
            </section>
        </div>

        <div class="ds-split__side" data-minimal-hide>
            <div class="ds-card">
                <section class="ds-section" data-field="image">
                    <div class="ds-section__head"><h2 class="ds-section__title">{{ __('Photo') }}</h2></div>
                    @include('partials.photo-field', ['prefix' => 'student', 'name' => 'image', 'photoUrl' => $photoUrl, 'alt' => __('Student photo')])
                </section>

                <section class="ds-section">
                    <div class="ds-section__head">
                        <h2 class="ds-section__title">{{ __('Documents') }}</h2>
                        <span class="ds-section__note">{{ __('Optional') }}</span>
                    </div>
                    <div class="ds-docs">
                        @foreach($documentLabels as $column => $documentLabel)
                            @php
                                $hasFile = filled($student?->{$column});
                                $removing = $hasFile && old('remove_' . $column);
                            @endphp
                            <div class="ds-doc {{ $hasFile && ! $removing ? 'is-done' : '' }} {{ $removing ? 'is-removing' : '' }}"
                                data-field="{{ $column }}" data-doc data-has-file="{{ $hasFile ? '1' : '0' }}"
                                @isset($scannedFields[$column]) data-scan-type="{{ $scannedFields[$column][0] }}" data-scan-fields="{{ json_encode($scannedFields[$column][1]) }}" @endisset
                                @if($column === 'guardian_nid_file') data-guardian-doc @if($guardianType !== 3 && ! $hasFile) hidden @endif @endif>
                                <span class="ds-doc__icon"><i class="fas fa-file-alt" aria-hidden="true"></i></span>
                                <span class="ds-doc__body">
                                    <span class="ds-doc__label">{{ $documentLabel }}</span>
                                    <span class="ds-doc__meta" data-doc-meta aria-live="polite">{{ $removing ? __('Will be removed when you save') : ($hasFile ? __('Uploaded') : __('Not uploaded')) }}</span>
                                    <span class="ds-doc__error" data-doc-error role="alert">@error($column){{ $message }}@enderror</span>
                                </span>
                                <span class="ds-doc__actions">
                                    @if($hasFile && $canViewDocuments)
                                        <a class="ds-btn ds-btn--ghost ds-btn--sm" href="{{ route('students.document', [$student->id, $column]) }}" target="_blank" rel="noopener" aria-label="{{ __('View :document', ['document' => $documentLabel]) }}">{{ __('View') }}</a>
                                    @endif
                                    <input type="file" id="{{ $column }}" name="{{ $column }}" accept=".pdf,.jpg,.jpeg,.png" aria-label="{{ __('Upload :document', ['document' => $documentLabel]) }}">
                                    <label class="ds-btn ds-btn--secondary ds-btn--sm mb-0" for="{{ $column }}">{{ $hasFile ? __('Replace') : __('Upload') }}</label>
                                    <button type="button" class="ds-btn ds-btn--ghost ds-btn--sm" data-doc-remove aria-label="{{ __('Remove :document', ['document' => $documentLabel]) }}" @unless($hasFile) hidden @endunless>{{ $removing ? __('Undo') : __('Remove') }}</button>
                                    @if($hasFile)<input type="hidden" name="remove_{{ $column }}" value="{{ $removing ? 1 : 0 }}" data-doc-remove-flag>@endif
                                </span>
                                @isset($scannedFields[$column])<span class="ds-doc__scan" data-doc-scan role="status"></span>@endisset
                            </div>
                        @endforeach
                        <p class="ds-doc-note">{{ __('PDF up to :pdf MB, or a JPG or PNG photo: larger photos are made smaller than :image KB. Only staff can open them.', ['pdf' => \App\Models\Student::DOCUMENT_MAX_KB / 1024, 'image' => \App\Rules\MaxImageSize::KB]) }}
                            @if($scannedFields) {{ __('Birth certificates are sent to Google Gemini to fill in the form.') }} @endif
                        </p>
                    </div>
                    @if($errors->any())
                        <p class="ds-note">{{ __('If you had chosen a photo or documents, choose them again: files are not kept when the form has errors.') }}</p>
                    @endif
                </section>
            </div>
        </div>
    </div>

    {{-- Stays at the bottom of the screen, so Save is always in reach on this long form. --}}
    <div class="ds-form-bar">
        <span class="ds-form-bar__note">{{ __('Fields marked * are required.') }}</span>
        @unless($isEdit)
            <button class="ds-btn ds-btn--secondary" type="submit" name="save_action" value="another">{{ __('Save and add another') }}</button>
        @endunless
        @if($isEdit)<span class="ds-unsaved" data-unsaved hidden><i class="fas fa-circle" aria-hidden="true"></i>{{ __('Unsaved changes') }}</span>@endif
        <button class="ds-btn ds-btn--primary" type="submit" @if($isEdit) data-save-changes disabled @endif><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Save student') }}</button>
    </div>
</form>

@unless($isEdit)
<style>
    #studentForm.is-minimal [data-minimal-hide] { display: none !important; }
    /* Few fields left: keep them in one column grid shared by every section, across the full width. */
    #studentForm.is-minimal .ds-split__main { flex-basis: 100%; }
    #studentForm.is-minimal .ds-section { padding-block: var(--sp-4); }
    #studentForm.is-minimal .ds-form-grid--pairs,
    #studentForm.is-minimal .ds-form-columns { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: var(--sp-3) var(--sp-4); }
    #studentForm.is-minimal .ds-form-columns .ds-form-grid { grid-template-columns: minmax(0, 1fr); }
    #studentForm.is-minimal .ds-form-columns .ds-subhead { margin-bottom: var(--sp-2); }
    @media (max-width: 700px) {
        #studentForm.is-minimal .ds-form-grid--pairs,
        #studentForm.is-minimal .ds-form-columns { grid-template-columns: minmax(0, 1fr); }
    }
</style>
<script>
    // "Required fields only" hides every field without a *, and the sections that have none (guardian, address, previous school, photo, documents).
    // The choice is remembered on this device. A page that came back with errors shows everything, since an error may sit on a hidden field.
    (function () {
        const form = document.getElementById('studentForm');
        const toggle = document.getElementById('minimalView');
        const key = 'studentFormMinimal';
        const hasErrors = @json($errors->any());

        form.querySelectorAll('.ds-section .ds-field').forEach(field => {
            if (!field.closest('[data-minimal-hide]') && !field.querySelector('[required]')) field.setAttribute('data-minimal-hide', '');
        });
        // Optional fields inside the Class placement and Student sections, or a section left with no field at all.
        form.querySelectorAll('.ds-section').forEach(section => {
            if (!section.hasAttribute('data-minimal-hide') && !section.querySelector('.ds-field:not([data-minimal-hide])')) section.setAttribute('data-minimal-hide', '');
        });

        function apply(on) {
            form.classList.toggle('is-minimal', on);
            toggle.checked = on;
        }
        apply(!hasErrors && localStorage.getItem(key) === '1');
        toggle.addEventListener('change', () => {
            localStorage.setItem(key, toggle.checked ? '1' : '0');
            apply(toggle.checked);
        });
    })();
</script>
@endunless

@if($isEdit)
<script>
    // Save changes stays dimmed until something on the form changes; "Unsaved changes" shows beside it meanwhile.
    (function () {
        const form = document.getElementById('studentForm');
        const buttons = form.querySelectorAll('[data-save-changes]');
        const notes = form.querySelectorAll('[data-unsaved]');
        const forced = @json($errors->any());  // the page came back with errors: the typed values are not saved yet
        let baseline = null;

        function state() {
            const parts = [];
            new FormData(form).forEach((value, key) => {
                if (key === '_token') return;
                parts.push(key + '=' + (value instanceof File ? 'file:' + value.name + ':' + value.size + ':' + value.lastModified : value));
            });
            return parts.join('&');
        }

        function refresh() {
            if (baseline === null) return;
            const dirty = forced || state() !== baseline;
            buttons.forEach(button => { button.disabled = !dirty; });
            notes.forEach(note => { note.hidden = !dirty; });
        }

        // Other scripts fill and cascade fields while the page loads: take the baseline once they are done.
        function start() { baseline = state(); refresh(); }
        if (document.readyState === 'complete') setTimeout(start, 800); else window.addEventListener('load', () => setTimeout(start, 800));

        ['input', 'change'].forEach(type => form.addEventListener(type, refresh));
        if (window.jQuery) window.jQuery(form).on('input change', refresh);  // Select2 and friends trigger jQuery events only
        form.addEventListener('submit', () => { baseline = null; });
    })();
</script>
@endif

@include('partials.photo-crop', ['prefix' => 'student'])
