@php
    $emp = $employee ?? null;
    $pi = $emp?->paymentInformation;
    $paymentMethod = old('payment_method', $pi?->payment_method ?? 'cash');
    $paymentMethod = $paymentMethod === 'bank' ? 'bank_transfer' : $paymentMethod;
    $selectedEmployeeType = old('employee_type', $emp?->employee_type);
    $assignedSessionIds = old('academic_session_ids', $emp?->academicSessions?->pluck('id')->all() ?? ($activeAcademicSessionId ? [$activeAcademicSessionId] : []));
    $qualificationRows = old('qualifications');
    if ($qualificationRows === null) {
        $qualificationRows = $emp?->qualifications?->map(fn ($item) => [
            'id' => $item->id,
            'qualification_id' => $item->qualification_id,
            'institution_name' => $item->institution_name,
            'passing_year' => $item->passing_year,
            'result' => $item->result,
            'document_original_name' => $item->document_original_name,
        ])->values()->all() ?? [];
    }
    if (empty($qualificationRows)) {
        $qualificationRows = [['id' => null, 'qualification_id' => null, 'institution_name' => null, 'passing_year' => null, 'result' => null]];
    }
@endphp

{{-- Shared add/edit employee page in the compact style: see docs/design/compact-admin-ui.md ("Form").
     create.blade.php and edit.blade.php only set $employee (null when adding). --}}
<style>
    /* Only what the design system has no class for: the password eye button, the file
       drop zones and the qualification rows. Colours come from the --c-* tokens. */
    .employee-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: var(--sp-3); }
    .employee-password { display: flex; gap: var(--sp-1); }
    .employee-password .ds-input { flex: 1; min-width: 0; }
    .employee-sessions { display: flex; flex-wrap: wrap; gap: 0 var(--sp-4); }
    .employee-sessions .ds-check-row { margin: 0; min-height: 30px; font-weight: var(--fw-regular); }

    /* The side column stays in view while the long main card scrolls. */
    @media (min-width: 992px) { .employee-form .ds-split__side { position: sticky; top: var(--sp-3); } }

    /* Certificate inputs shown as small drop zones. */
    .employee-file-dropzone { position: relative; width: 100%; min-width: 0; }
    .employee-file-dropzone__input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; clip-path: inset(50%); }
    .employee-file-dropzone__surface { display: flex; align-items: center; gap: var(--sp-2); height: 40px; margin: 0; padding: 0 var(--sp-3); border: 1.5px dashed var(--c-border); border-radius: var(--r-md); color: var(--c-text-muted); background: var(--c-surface-muted); font-size: var(--fs-sm); font-weight: var(--fw-regular); white-space: nowrap; overflow: hidden; cursor: pointer; transition: border-color .15s ease, background-color .15s ease; }
    .employee-file-dropzone__surface:hover, .employee-file-dropzone.is-dragging .employee-file-dropzone__surface, .employee-file-dropzone__input:focus-visible + .employee-file-dropzone__surface { border-color: var(--c-primary); background: var(--c-primary-soft); }
    .employee-file-dropzone__surface i { color: var(--c-primary); }
    .employee-file-dropzone.has-file .employee-file-dropzone__surface { border-style: solid; color: var(--c-text); }
    .employee-file-dropzone__filename { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .employee-file-dropzone__preview { display: none; margin-top: var(--sp-1); font-size: var(--fs-xs); }
    .employee-file-dropzone__preview.is-visible { display: block; }
    .employee-file-dropzone__preview > img, .employee-file-dropzone__preview > i, .employee-file-dropzone__preview > span { display: none; }
    .employee-file-dropzone__remove { padding: 0; border: 0; color: var(--c-danger); background: none; font-size: var(--fs-xs); cursor: pointer; }
    .employee-file-dropzone__remove i { display: none; }
    .employee-file-dropzone__remove::after { content: attr(aria-label); }
    .qualification-document-error { margin-top: var(--sp-1); color: var(--c-danger); font-size: var(--fs-xs); font-weight: var(--fw-semibold); }
    .qualification-document-error:empty { display: none; }

    /* Qualifications: one line each on wide screens, a small card each on narrow ones. */
    .employee-qualification-head, .employee-qualification-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 2fr) minmax(0, .9fr) minmax(0, 1.1fr) minmax(0, 1.6fr) 32px; gap: var(--sp-2); align-items: start; }
    .employee-qualification-head { padding-bottom: var(--sp-1); font-size: 11.5px; font-weight: var(--fw-semibold); color: var(--c-text-muted); }
    .employee-qualification-row + .employee-qualification-row { margin-top: var(--sp-2); }
    .employee-qualification-row .ds-field__label { display: none; }
    .remove-qualification-row { margin-top: 4px; }
    .remove-qualification-row:hover { color: var(--c-danger); }

    @media (max-width: 1199.98px) {
        .employee-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .employee-qualification-head { display: none; }
        .employee-qualification-row { padding: var(--sp-3); border: 1px solid var(--c-border); border-radius: var(--r-md); }
        .employee-qualification-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) 32px; }
        .employee-qualification-grid > .ds-field:nth-child(odd) { grid-column: 1; }
        .employee-qualification-grid > .ds-field:nth-child(even) { grid-column: 2; }
        .employee-qualification-grid > .remove-qualification-row { grid-column: 3; grid-row: 1; }
        .employee-qualification-row .ds-field__label { display: block; }
    }
    @media (max-width: 575.98px) {
        .employee-grid { grid-template-columns: minmax(0, 1fr); }
        .employee-qualification-grid { grid-template-columns: minmax(0, 1fr) 32px; }
        .employee-qualification-grid > .ds-field:nth-child(n) { grid-column: 1; }
        .employee-qualification-grid > .remove-qualification-row { grid-column: 2; grid-row: 1; }
    }
</style>

<div class="container-fluid py-3 employee-form">
    <form action="{{ $emp ? route('hr.employees.update', $emp) : route('hr.employees.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($emp) @method('PUT') @endif

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('hr.hub') }}">{{ __('HR') }}</a> / <a href="{{ route('hr.employees.index') }}">{{ __('Employees') }}</a> / {{ $emp ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $emp ? $emp->name : __('Add employee') }}</h1>
            </div>
            <div class="ds-page-header__actions">
                <a class="ds-btn ds-btn--secondary" href="{{ $emp ? route('hr.employees.show', $emp) : route('hr.employees.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $emp ? __('Save changes') : __('Save employee') }}</button>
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
                <section class="ds-section" aria-labelledby="employee-personal-heading">
                    <h2 class="ds-section__title" id="employee-personal-heading">{{ __('Personal') }}</h2>
                    <div class="employee-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="employees--form-name">{{ __('Full name') }} <b>*</b></label>
                            <input id="employees--form-name" type="text" name="name" class="ds-input @error('name') is-invalid @enderror" maxlength="150" value="{{ old('name', $emp?->name) }}" required>
                            @error('name')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeeGender">{{ __('Gender') }} <b>*</b></label>
                            <select id="employeeGender" name="gender" class="ds-input @error('gender') is-invalid @enderror" required>
                                <option value="">{{ __('Select gender') }}</option>
                                <option value="male" @selected(old('gender', $emp?->gender) === 'male')>{{ __('Male') }}</option>
                                <option value="female" @selected(old('gender', $emp?->gender) === 'female')>{{ __('Female') }}</option>
                                <option value="other" @selected(old('gender', $emp?->gender) === 'other')>{{ __('Other') }}</option>
                            </select>
                            @error('gender')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeeDob">{{ __('Date of birth') }}</label>
                            <input id="employeeDob" type="date" name="dob" class="ds-input @error('dob') is-invalid @enderror" max="{{ now()->toDateString() }}" value="{{ old('dob', $emp?->dob?->format('Y-m-d')) }}">
                            @error('dob')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="ds-section" aria-labelledby="employee-signin-heading">
                    <div class="ds-section__head">
                        <h2 class="ds-section__title" id="employee-signin-heading">{{ __('Sign-in') }}</h2>
                        <span class="ds-section__note">{{ $emp ? __('The employee signs in with this email.') : __("Creates the employee's login for this system.") }}</span>
                    </div>
                    <div class="employee-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="employees--form-email">{{ __('Email') }} <b>*</b></label>
                            <input id="employees--form-email" type="email" name="email" class="ds-input @error('email') is-invalid @enderror" value="{{ old('email', $emp?->user?->email) }}" required>
                            @error('email')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        @if(!$emp)
                            <div class="ds-field">
                                <label class="ds-field__label" for="employeePassword">{{ __('Password') }} <b>*</b></label>
                                <div class="employee-password">
                                    <input id="employeePassword" type="password" name="password" class="ds-input @error('password') is-invalid @enderror" minlength="6" autocomplete="new-password" placeholder="{{ __('At least 6 characters') }}" required>
                                    <button type="button" class="ds-btn ds-btn--secondary ds-btn--icon toggle-password" data-target="employeePassword" aria-label="{{ __('Show password') }}"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                </div>
                                @error('password')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                            <div class="ds-field">
                                <label class="ds-field__label" for="employeePasswordConfirmation">{{ __('Confirm password') }} <b>*</b></label>
                                <div class="employee-password">
                                    <input id="employeePasswordConfirmation" type="password" name="password_confirmation" class="ds-input @error('password_confirmation') is-invalid @enderror" minlength="6" autocomplete="new-password" required>
                                    <button type="button" class="ds-btn ds-btn--secondary ds-btn--icon toggle-password" data-target="employeePasswordConfirmation" aria-label="{{ __('Show password') }}"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                </div>
                                @error('password_confirmation')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                        @endif
                    </div>
                </section>

                <section class="ds-section" aria-labelledby="employee-employment-heading">
                    <h2 class="ds-section__title" id="employee-employment-heading">{{ __('Job') }}</h2>
                    <div class="employee-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeeType">{{ __('Employee type') }} <b>*</b></label>
                            <select name="employee_type" id="employeeType" class="ds-input @error('employee_type') is-invalid @enderror" required>
                                <option value="">{{ __('Select type') }}</option>
                                <option value="teacher" @selected($selectedEmployeeType === 'teacher')>{{ __('Teacher') }}</option>
                                <option value="staff" @selected($selectedEmployeeType === 'staff')>{{ __('Staff') }}</option>
                            </select>
                            @error('employee_type')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="designationSelect">{{ __('Designation') }} <b>*</b></label>
                            <select name="designation_id" id="designationSelect" class="ds-input @error('designation_id') is-invalid @enderror" required>
                                <option value="">{{ __('Select type first') }}</option>
                                @foreach($designations as $d)
                                    <option value="{{ $d->id }}" data-type="{{ $d->employee_type }}" {{ (string) old('designation_id', $emp?->designation_id) === (string) $d->id ? 'selected' : '' }}>{{ $d->name }}{{ $d->status === 'inactive' ? ' (' . __('inactive') . ')' : '' }}</option>
                                @endforeach
                            </select>
                            @error('designation_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                            @if($designations->isEmpty())
                                <p class="ds-field__hint"><a href="{{ route('hr.designations.create') }}">{{ __('Add a designation first') }}</a></p>
                            @endif
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeeJoiningDate">{{ __('Joining date') }} <b>*</b></label>
                            <input id="employeeJoiningDate" type="date" name="joining_date" class="ds-input @error('joining_date') is-invalid @enderror" value="{{ old('joining_date', $emp?->joining_date?->format('Y-m-d')) }}" required>
                            @error('joining_date')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeeDepartment">{{ __('Department') }}</label>
                            <select id="employeeDepartment" name="department_id" class="ds-input @error('department_id') is-invalid @enderror">
                                <option value="">{{ __('None') }}</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" @selected((string) old('department_id', $emp?->department_id) === (string) $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                            @error('department_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeeManager">{{ __('Reports to') }}</label>
                            <select id="employeeManager" name="reporting_manager_id" class="ds-input @error('reporting_manager_id') is-invalid @enderror">
                                <option value="">{{ __('No one') }}</option>
                                @foreach($managers as $m)
                                    <option value="{{ $m->id }}" @selected((string) old('reporting_manager_id', $emp?->reporting_manager_id) === (string) $m->id)>{{ $m->name }}{{ $m->designation ? ' (' . $m->designation->name . ')' : '' }}</option>
                                @endforeach
                            </select>
                            @error('reporting_manager_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        @if($emp)
                            <div class="ds-field">
                                <label class="ds-field__label" for="employees--form-status">{{ __('Status') }} <b>*</b></label>
                                <select id="employees--form-status" name="status" class="ds-input @error('status') is-invalid @enderror" required>
                                    <option value="active" @selected(old('status', $emp->status) === 'active')>{{ __('Active') }}</option>
                                    <option value="inactive" @selected(old('status', $emp->status) === 'inactive')>{{ __('Inactive') }}</option>
                                </select>
                                @error('status')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                        @endif
                    </div>
                    <div class="ds-field" id="teacherAcademicSessions" style="margin-top: var(--sp-3); display: {{ $selectedEmployeeType === 'teacher' ? '' : 'none' }}">
                        <span class="ds-field__label">{{ __('Teaching sessions') }} <b>*</b></span>
                        <div class="employee-sessions">
                            @foreach($academicSessions as $session)
                                <label class="ds-check-row"><input type="checkbox" name="academic_session_ids[]" value="{{ $session->id }}" {{ in_array($session->id, $assignedSessionIds) ? 'checked' : '' }}> {{ $session->name_en }}@if($session->status) <span class="ds-tag ds-tag--success">{{ __('Current') }}</span>@endif</label>
                            @endforeach
                        </div>
                        <span class="ds-field__hint">{{ __('The teacher can be put in routines only for these sessions.') }}</span>
                        @error('academic_session_ids')<p class="ds-field__error">{{ $message }}</p>@enderror
                        @error('academic_session_ids.*')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </section>

                <section class="ds-section" aria-labelledby="employee-hr-heading">
                    <h2 class="ds-section__title" id="employee-hr-heading">{{ __('Contact & ID') }}</h2>
                    <div class="employee-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeePhone">{{ __('Phone') }}</label>
                            <input id="employeePhone" type="tel" name="phone" class="ds-input @error('phone') is-invalid @enderror" maxlength="20" value="{{ old('phone', $emp?->phone) }}">
                            @error('phone')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeeNationalId">{{ __('National ID') }}</label>
                            <input id="employeeNationalId" type="text" name="national_id" class="ds-input @error('national_id') is-invalid @enderror" maxlength="50" value="{{ old('national_id', $emp?->national_id) }}">
                            @error('national_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="employeePassportNumber">{{ __('Passport number') }}</label>
                            <input id="employeePassportNumber" type="text" name="passport_number" class="ds-input @error('passport_number') is-invalid @enderror" maxlength="50" value="{{ old('passport_number', $emp?->passport_number) }}">
                            @error('passport_number')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="emergencyContactName">{{ __('Emergency contact') }}</label>
                            <input id="emergencyContactName" type="text" name="emergency_contact_name" class="ds-input @error('emergency_contact_name') is-invalid @enderror" maxlength="150" value="{{ old('emergency_contact_name', $emp?->emergency_contact_name) }}" placeholder="{{ __('Full name') }}">
                            @error('emergency_contact_name')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="emergencyContactPhone">{{ __('Emergency phone') }}</label>
                            <input id="emergencyContactPhone" type="tel" name="emergency_contact_phone" class="ds-input @error('emergency_contact_phone') is-invalid @enderror" maxlength="30" value="{{ old('emergency_contact_phone', $emp?->emergency_contact_phone) }}">
                            @error('emergency_contact_phone')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="emergencyContactRelation">{{ __('Relationship') }}</label>
                            <input id="emergencyContactRelation" type="text" name="emergency_contact_relation" class="ds-input @error('emergency_contact_relation') is-invalid @enderror" maxlength="50" value="{{ old('emergency_contact_relation', $emp?->emergency_contact_relation) }}" placeholder="{{ __('e.g. Brother') }}">
                            @error('emergency_contact_relation')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="ds-field" style="margin-top: var(--sp-3);">
                        <label class="ds-field__label" for="employeeAddress">{{ __('Address') }}</label>
                        <textarea id="employeeAddress" name="address" class="ds-input @error('address') is-invalid @enderror" rows="2">{{ old('address', $emp?->address) }}</textarea>
                        @error('address')<p class="ds-field__error">{{ $message }}</p>@enderror
                    </div>
                </section>

                <section class="ds-section" aria-labelledby="employee-qualifications-heading">
                    <div class="ds-section__head">
                        <h2 class="ds-section__title" id="employee-qualifications-heading">{{ __('Qualifications') }}</h2>
                        <button type="button" id="addQualificationRow" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add qualification') }}</button>
                    </div>
                    <div class="employee-qualification-head" aria-hidden="true">
                        <span>{{ __('Qualification') }}</span><span>{{ __('Institution') }}</span><span>{{ __('Passing year') }}</span><span>{{ __('Result / grade') }}</span><span>{{ __('Certificate') }}</span><span></span>
                    </div>
                    <div id="employeeQualifications">
                        @foreach($qualificationRows as $index => $row)
                            <div class="employee-qualification-row" data-qualification-row>
                                <input type="hidden" name="qualifications[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}">
                                <div class="employee-qualification-grid">
                                    <div class="ds-field">
                                        <label class="ds-field__label" for="qualification_{{ $index }}">{{ __('Qualification') }}</label>
                                        <select id="qualification_{{ $index }}" name="qualifications[{{ $index }}][qualification_id]" class="ds-input @error('qualifications.'.$index.'.qualification_id') is-invalid @enderror" aria-label="{{ __('Qualification') }}">
                                            <option value="">{{ __('Select qualification') }}</option>
                                            @foreach($qualificationOptions as $qualification)
                                                <option value="{{ $qualification->id }}" @selected((string) ($row['qualification_id'] ?? '') === (string) $qualification->id)>{{ $qualification->display_name }}</option>
                                            @endforeach
                                        </select>
                                        @error('qualifications.'.$index.'.qualification_id')<p class="ds-field__error">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="ds-field">
                                        <label class="ds-field__label" for="qualification_institution_{{ $index }}">{{ __('Institution') }}</label>
                                        <input id="qualification_institution_{{ $index }}" type="text" name="qualifications[{{ $index }}][institution_name]" class="ds-input" maxlength="150" value="{{ $row['institution_name'] ?? '' }}" placeholder="{{ __('School, college or university') }}">
                                    </div>
                                    <div class="ds-field">
                                        <label class="ds-field__label" for="qualification_year_{{ $index }}">{{ __('Passing year') }}</label>
                                        <input id="qualification_year_{{ $index }}" type="number" name="qualifications[{{ $index }}][passing_year]" class="ds-input @error('qualifications.'.$index.'.passing_year') is-invalid @enderror" min="1900" max="{{ now()->year }}" value="{{ $row['passing_year'] ?? '' }}" placeholder="{{ now()->year }}">
                                        @error('qualifications.'.$index.'.passing_year')<p class="ds-field__error">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="ds-field">
                                        <label class="ds-field__label" for="qualification_result_{{ $index }}">{{ __('Result / grade') }}</label>
                                        <input id="qualification_result_{{ $index }}" type="text" name="qualifications[{{ $index }}][result]" class="ds-input" maxlength="100" value="{{ $row['result'] ?? '' }}" placeholder="{{ __('e.g. First Class') }}">
                                    </div>
                                    <div class="ds-field qualification-document-dropzone">
                                        <label class="ds-field__label" for="qualification_document_{{ $index }}">{{ __('Certificate') }}</label>
                                        <div class="employee-file-dropzone" data-file-dropzone>
                                            <input id="qualification_document_{{ $index }}" type="file" name="qualifications[{{ $index }}][document]" class="employee-file-dropzone__input qualification-document-input" accept=".pdf,.jpg,.jpeg,.png,.webp" onchange="validateQualificationDocument(this)">
                                            <label class="employee-file-dropzone__surface" for="qualification_document_{{ $index }}" title="Maximum 2 MB. PDF, JPEG, PNG, or WebP only."><i class="fas fa-paperclip" aria-hidden="true"></i><span class="employee-file-dropzone__filename" data-empty="{{ __('Attach file') }}">{{ __('Attach file') }}</span></label>
                                            <div class="employee-file-dropzone__preview" data-file-preview></div>
                                            <div class="qualification-document-error" role="alert" aria-live="polite"></div>
                                            @if(!empty($row['document_original_name']))
                                                <small class="form-text ds-field__hint">{{ __('Saved: :name', ['name' => $row['document_original_name']]) }} <label class="ml-1 mb-0"><input type="checkbox" name="qualifications[{{ $index }}][remove_document]" value="1"> {{ __('Remove') }}</label></small>
                                            @endif
                                        </div>
                                        @error('qualifications.'.$index.'.document')<p class="ds-field__error">{{ $message }}</p>@enderror
                                    </div>
                                    <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm remove-qualification-row" aria-label="{{ __('Remove qualification') }}" title="{{ __('Remove qualification') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <span class="ds-field__hint" style="display: block; margin-top: var(--sp-2);">{{ __('Leave a row empty to skip it. Certificates: PDF, JPEG, PNG or WebP, up to 2 MB.') }}</span>
                    @error('qualifications')<p class="ds-field__error">{{ $message }}</p>@enderror
                </section>
            </div>

            <div class="ds-split__side">
                <div class="ds-card">
                    <section class="ds-section" aria-labelledby="employee-photo-heading">
                        <h2 class="ds-section__title" id="employee-photo-heading">{{ __('Photo') }}</h2>
                        @include('partials.photo-field', ['prefix' => 'employee', 'name' => 'photo', 'photoUrl' => $emp?->photo && file_exists(public_path($emp->photo)) ? asset($emp->photo) : null, 'alt' => __('Employee photo')])
                        @if($errors->any())
                            <p class="ds-field__hint">{{ __('If you had chosen a photo or certificates, choose them again: files are not kept when the form has errors.') }}</p>
                        @endif
                    </section>
                </div>

                <div class="ds-card" style="margin-top: var(--sp-3);">
                    <section class="ds-section" aria-labelledby="employee-salary-heading">
                        <h2 class="ds-section__title" id="employee-salary-heading">{{ __('Salary paid by') }}</h2>
                        <div class="ds-field">
                            <label class="ds-field__label" for="paymentMethod">{{ __('Payment Method') }} <b>*</b></label>
                            <select name="payment_method" id="paymentMethod" class="ds-input @error('payment_method') is-invalid @enderror" required>
                                <option value="cash" @selected($paymentMethod === 'cash')>{{ __('Cash') }}</option>
                                <option value="bank_transfer" @selected($paymentMethod === 'bank_transfer')>{{ __('Bank transfer') }}</option>
                                <option value="mobile_wallet" @selected($paymentMethod === 'mobile_wallet')>{{ __('Mobile wallet') }}</option>
                            </select>
                            @error('payment_method')<p class="ds-field__error">{{ $message }}</p>@enderror
                        </div>
                        <div id="bankFields">
                            <div class="ds-field" style="margin-top: var(--sp-3);">
                                <label class="ds-field__label" for="employees--form-bank-name">{{ __('Bank name') }}</label>
                                <input id="employees--form-bank-name" type="text" name="bank_name" class="ds-input @error('bank_name') is-invalid @enderror" maxlength="100" value="{{ old('bank_name', $pi?->bank_name) }}">
                                @error('bank_name')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                            <div class="ds-field" style="margin-top: var(--sp-3);">
                                <label class="ds-field__label" for="employees--form-account-number">{{ __('Account number') }}</label>
                                <input id="employees--form-account-number" type="text" name="account_number" class="ds-input @error('account_number') is-invalid @enderror" maxlength="50" value="{{ old('account_number', $pi?->account_number) }}">
                                @error('account_number')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div id="walletFields">
                            <div class="ds-field" style="margin-top: var(--sp-3);">
                                <label class="ds-field__label" for="employees--form-mobile-wallet-provider">{{ __('Wallet provider') }}</label>
                                <input id="employees--form-mobile-wallet-provider" type="text" name="mobile_wallet_provider" class="ds-input @error('mobile_wallet_provider') is-invalid @enderror" maxlength="50" value="{{ old('mobile_wallet_provider', $pi?->mobile_wallet_provider) }}" placeholder="{{ __('e.g. bKash, Nagad') }}">
                                @error('mobile_wallet_provider')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                            <div class="ds-field" style="margin-top: var(--sp-3);">
                                <label class="ds-field__label" for="employees--form-mobile-wallet-number">{{ __('Wallet number') }}</label>
                                <input id="employees--form-mobile-wallet-number" type="tel" name="mobile_wallet_number" class="ds-input @error('mobile_wallet_number') is-invalid @enderror" maxlength="20" value="{{ old('mobile_wallet_number', $pi?->mobile_wallet_number) }}">
                                @error('mobile_wallet_number')<p class="ds-field__error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </form>
    @include('partials.photo-crop', ['prefix' => 'employee'])
</div>

<script>
(function () {
    // Show only the designations that match the chosen employee type. Select2 ignores
    // option.style.display, so rebuild the option list and refresh the widget instead.
    const typeSelect = document.getElementById('employeeType');
    const designationSelect = document.getElementById('designationSelect');
    const allDesignations = Array.from(designationSelect.options).filter(option => option.value).map(option => option.cloneNode(true));

    function filterDesignations() {
        const type = typeSelect.value;
        const current = designationSelect.value;
        Array.from(designationSelect.options).forEach(option => { if (option.value) option.remove(); });
        allDesignations
            .filter(option => !type || option.dataset.type === type)
            .forEach(option => designationSelect.appendChild(option.cloneNode(true)));
        designationSelect.value = Array.from(designationSelect.options).some(option => option.value && option.value === current) ? current : '';
        if (window.refreshSelect2) window.refreshSelect2(designationSelect);
    }

    if (window.jQuery) {
        jQuery(typeSelect).on('change', filterDesignations);
    } else {
        typeSelect.addEventListener('change', filterDesignations);
    }
    filterDesignations();
})();
function toggleTeacherAcademicSessions() {
    const select = document.getElementById('employeeType');
    const select2Value = window.jQuery && jQuery.fn.select2 && jQuery(select).hasClass('select2-hidden-accessible')
        ? jQuery(select).select2('data')[0]?.id
        : null;
    const isTeacher = String(select2Value || select.value || '').toLowerCase() === 'teacher';
    const group = document.getElementById('teacherAcademicSessions');
    if (!group) return;
    group.style.display = isTeacher ? '' : 'none';
    group.querySelectorAll('input[name="academic_session_ids[]"]').forEach(input => { input.disabled = !isTeacher; });
}
document.getElementById('employeeType').addEventListener('change', toggleTeacherAcademicSessions);
if (window.jQuery) {
    jQuery('#employeeType').on('select2:select select2:clear', toggleTeacherAcademicSessions);
}
toggleTeacherAcademicSessions();
window.addEventListener('load', toggleTeacherAcademicSessions);
function clearFilePreview(input) {
    const preview = input.closest('[data-file-dropzone]')?.querySelector('[data-file-preview]');
    if (!preview) return;
    preview.innerHTML = '';
    preview.classList.remove('is-visible');
    preview.classList.add('d-none');
}
function updateFilePreview(input) {
    const file = input.files && input.files[0];
    const preview = input.closest('[data-file-dropzone]')?.querySelector('[data-file-preview]');
    if (!preview) return;
    if (!file) { clearFilePreview(input); return; }
    preview.classList.remove('d-none');
    preview.classList.add('is-visible');
    preview.replaceChildren();
    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = event => {
            const image = document.createElement('img');
            image.src = event.target.result;
            image.alt = 'Selected file preview';
            const name = document.createElement('span');
            name.textContent = file.name;
            preview.replaceChildren(image, name, createFileRemoveButton());
        };
        reader.readAsDataURL(file);
    } else {
        const icon = document.createElement('i');
        icon.className = 'fas fa-file-pdf';
        icon.setAttribute('aria-hidden', 'true');
        const name = document.createElement('span');
        name.textContent = file.name;
        preview.replaceChildren(icon, name, createFileRemoveButton());
    }
}
function createFileRemoveButton() {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'employee-file-dropzone__remove';
    button.setAttribute('aria-label', 'Remove selected file');
    button.title = 'Remove selected file';
    button.innerHTML = '<i class="fas fa-times" aria-hidden="true"></i>';
    return button;
}
function validateQualificationDocument(input) {
    const error = input.parentElement.querySelector('.qualification-document-error');
    const file = input.files && input.files[0];
    const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
    const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
    const extension = file ? file.name.split('.').pop().toLowerCase() : '';
    const isPdf = file && (file.type === 'application/pdf' || extension === 'pdf');
    // PDFs up to 2 MB; photos up to the image limit.
    const maxBytes = isPdf ? 2 * 1024 * 1024 : {{ \App\Rules\MaxImageSize::KB }} * 1024;
    error.textContent = '';
    input.setCustomValidity('');
    if (!file) return;
    if ((!allowedTypes.includes(file.type) && !allowedExtensions.includes(extension)) || file.size > maxBytes) {
        const reason = ((!allowedTypes.includes(file.type) && !allowedExtensions.includes(extension)))
            ? 'Only PDF, JPEG, PNG, or WebP files are allowed.'
            : (isPdf ? 'The PDF must be 2 MB or smaller.' : 'The photo must be {{ \App\Rules\MaxImageSize::KB }} KB or smaller.');
        error.textContent = reason;
        input.setCustomValidity(reason);
        input.value = '';
        clearFilePreview(input);
        return;
    }
    updateFilePreview(input);
}
function initEmployeeFileDropzone(dropzone) {
    if (dropzone.dataset.dropzoneReady === '1') return;
    const input = dropzone.querySelector('input[type="file"]');
    const filename = dropzone.querySelector('.employee-file-dropzone__filename');
    if (!input) return;
    const updateFilename = () => {
        const file = input.files && input.files[0];
        if (filename) filename.textContent = file ? file.name : (filename.dataset.empty || 'No file chosen');
        dropzone.classList.toggle('has-file', Boolean(file));
    };
    input.addEventListener('change', updateFilename);
    dropzone.addEventListener('click', event => {
        if (!event.target.closest('.employee-file-dropzone__remove')) return;
        event.preventDefault();
        input.value = '';
        input.setCustomValidity('');
        const error = dropzone.querySelector('.qualification-document-error');
        if (error) error.textContent = '';
        clearFilePreview(input);
        updateFilename();
    });
    ['dragenter', 'dragover'].forEach(eventName => dropzone.addEventListener(eventName, event => { event.preventDefault(); dropzone.classList.add('is-dragging'); }));
    ['dragleave', 'drop'].forEach(eventName => dropzone.addEventListener(eventName, event => { event.preventDefault(); dropzone.classList.remove('is-dragging'); }));
    dropzone.addEventListener('drop', event => {
        if (!event.dataTransfer.files.length) return;
        input.files = event.dataTransfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });
    dropzone.dataset.dropzoneReady = '1';
}
document.querySelectorAll('[data-file-dropzone]').forEach(initEmployeeFileDropzone);
function togglePaymentFields() {
    const method = document.getElementById('paymentMethod').value;
    document.getElementById('bankFields').style.display = method === 'bank_transfer' ? '' : 'none';
    document.getElementById('walletFields').style.display = method === 'mobile_wallet' ? '' : 'none';
    document.querySelectorAll('#bankFields input').forEach(input => { input.disabled = method !== 'bank_transfer'; });
    document.querySelectorAll('#walletFields input').forEach(input => { input.disabled = method !== 'mobile_wallet'; });
}
document.getElementById('paymentMethod').addEventListener('change', togglePaymentFields);
togglePaymentFields();

document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.target);
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        button.querySelector('i').className = showing ? 'fas fa-eye' : 'fas fa-eye-slash';
    });
});

let qualificationIndex = document.querySelectorAll('[data-qualification-row]').length;
document.getElementById('addQualificationRow').addEventListener('click', () => {
    const template = document.querySelector('[data-qualification-row]').cloneNode(true);
    template.querySelectorAll('.select2-container').forEach(element => element.remove());
    template.querySelectorAll('[data-file-dropzone]').forEach(dropzone => {
        delete dropzone.dataset.dropzoneReady;
    });
    template.querySelectorAll('input[type="file"]').forEach(input => {
        const cleanInput = document.createElement('input');
        Array.from(input.attributes).forEach(attribute => cleanInput.setAttribute(attribute.name, attribute.value));
        cleanInput.value = '';
        input.replaceWith(cleanInput);
    });
    template.querySelectorAll('.employee-file-dropzone__filename').forEach(filename => {
        filename.textContent = filename.dataset.empty || 'No file chosen';
    });
    template.querySelectorAll('.has-file').forEach(element => element.classList.remove('has-file'));
    template.querySelectorAll('[data-file-preview]').forEach(preview => {
        preview.innerHTML = '';
        preview.classList.remove('is-visible');
        preview.classList.add('d-none');
    });
    template.querySelectorAll('.qualification-document-error').forEach(error => {
        error.textContent = '';
    });
    template.querySelectorAll('select.select2-hidden-accessible').forEach(select => {
        select.classList.remove('select2-hidden-accessible');
        select.removeAttribute('data-select2-id');
        select.removeAttribute('style');
        select.removeAttribute('aria-hidden');
        select.querySelectorAll('[data-select2-id]').forEach(option => option.removeAttribute('data-select2-id'));
    });
    template.querySelectorAll('input, select').forEach(input => {
        input.name = input.name.replace(/qualifications\[\d+\]/, `qualifications[${qualificationIndex}]`);
        input.id = input.id.replace(/_\d+$/, `_${qualificationIndex}`);
        if (input.type === 'hidden' || input.type !== 'file') input.value = '';
        if (input.type === 'file') input.value = '';
        if (input.type === 'checkbox') input.checked = false;
    });
    template.querySelectorAll('label[for]').forEach(label => { label.htmlFor = label.htmlFor.replace(/_\d+$/, `_${qualificationIndex}`); });
    template.querySelectorAll('small.form-text, .ds-field__error').forEach(element => element.remove());
    template.querySelectorAll('.is-invalid').forEach(element => element.classList.remove('is-invalid'));
    document.getElementById('employeeQualifications').appendChild(template);
    template.querySelectorAll('[data-file-dropzone]').forEach(initEmployeeFileDropzone);
    if (window.reinitSelect2) {
        window.reinitSelect2(template);
    } else if (window.jQuery && typeof jQuery.fn.select2 === 'function') {
        jQuery(template).find('select').select2({ width: '100%', dropdownParent: jQuery(document.body) });
    }
    qualificationIndex++;
});
document.getElementById('employeeQualifications').addEventListener('click', event => {
    const button = event.target.closest('.remove-qualification-row');
    if (!button) return;
    const row = button.closest('[data-qualification-row]');
    const hasData = Array.from(row.querySelectorAll('input, select, textarea')).some(input => {
        if (input.type === 'file') return input.files.length > 0;
        if (input.type === 'checkbox') return input.checked;
        return input.value !== '';
    });
    const isEditForm = @json((bool) $emp);
    const removeRow = () => {
        const rows = document.querySelectorAll('[data-qualification-row]');
        if (rows.length === 1) {
            row.querySelector('input[type="hidden"]').value = '';
            row.querySelectorAll('input:not([type="hidden"]), textarea').forEach(input => { input.value = ''; if (input.type === 'checkbox') input.checked = false; });
            row.querySelectorAll('select').forEach(select => { select.value = ''; if (window.jQuery && jQuery.fn.select2) jQuery(select).val(null).trigger('change'); });
            row.querySelectorAll('[data-file-dropzone] input[type="file"]').forEach(input => { input.value = ''; clearFilePreview(input); });
            row.querySelectorAll('.employee-file-dropzone__filename').forEach(element => { element.textContent = element.dataset.empty || 'No file chosen'; });
            row.querySelectorAll('.has-file').forEach(element => element.classList.remove('has-file'));
            return;
        }
        row.remove();
    };
    if (!isEditForm || !hasData) {
        removeRow();
        return;
    }
    const dialog = window.Swal ? Swal.fire({
        title: 'Remove qualification?',
        text: 'This qualification will be removed when you save the employee.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Remove',
        cancelButtonText: 'Keep it',
        reverseButtons: true
    }) : Promise.resolve({ isConfirmed: window.confirm('Remove this qualification?') });
    dialog.then(result => { if (result.isConfirmed) removeRow(); });
});
</script>
