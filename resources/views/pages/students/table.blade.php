<div class="card">
    <div class="card-body px-0 pb-4 pt-0 students-card-body">

        <div class="table-responsive students-table-wrap d-none d-md-block">
            <table class="table align-middle mb-0 students-table">
                <thead>
                    <tr>
                        <th class="students-serial">#</th>
                        <th>{{ __('Student') }}</th>
                        <th>{{ __('Roll & Session') }}</th>
                        <th>{{ __('Contact') }}</th>
                        <th>{{ __('Guardian') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                        <th class="text-right"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>

                <tbody>
                    @php
                        $rowNumber = max(0, ($students->firstItem() ?? 1) - 1);
                    @endphp
                    @forelse ($groupedStudents as $classGroup)
                        @php
                            $classCount = collect($classGroup['sections'])->sum(fn ($sectionGroup) => $sectionGroup['students']->count());
                        @endphp
                        <tr class="students-group-row students-group-row--class">
                            <td colspan="7">
                                <div class="students-group-line">
                                    <span class="students-group-kicker">{{ __('Class') }}</span>
                                    <strong class="students-group-name">{{ $classGroup['class_name'] }}</strong>
                                    <span class="students-group-meta">{{ $classCount }} {{ \Illuminate\Support\Str::plural('student', $classCount) }}</span>
                                </div>
                            </td>
                        </tr>

                        @foreach ($classGroup['sections'] as $sectionGroup)
                            <tr class="students-group-row students-group-row--section">
                                <td colspan="7">
                                    <div class="students-group-line">
                                        <span class="students-group-kicker">{{ __('Section') }}</span>
                                        <strong class="students-group-name">{{ $sectionGroup['section_name'] }}</strong>
                                        <span class="students-group-meta">{{ $sectionGroup['students']->count() }} {{ \Illuminate\Support\Str::plural('student', $sectionGroup['students']->count()) }}</span>
                                    </div>
                                </td>
                            </tr>

                            @foreach ($sectionGroup['students'] as $student)
                                @php
                                    $rowNumber++;
                                    $academicInformation =
                                        $student->academicInformations && $student->academicInformations->isNotEmpty()
                                            ? $student->academicInformations->last()
                                            : null;
                                    $enrolmentStatus = $academicInformation
                                        ? $academicInformation->listStatus($student)
                                        : ($student->status ? null : 'Checked out');
                                    $isCheckedOut = $enrolmentStatus === 'Checked out';
                                    $phones = array_filter([
                                        __('Father') => $student->father_phone,
                                        __('Mother') => $student->mother_phone,
                                        __('Guardian') => $student->guardian_phone,
                                    ]);
                                    $email = $student->father_email ?: ($student->mother_email ?: $student->guardian_email);
                                    $guardianLabels = [1 => __('Father'), 2 => __('Mother'), 3 => __('Other')];
                                    $guardianTones = [1 => 'info', 2 => 'success', 3 => 'warning'];
                                @endphp
                                <tr class="students-row {{ $isCheckedOut ? 'is-checked-out' : '' }}">
                                    <td class="students-serial">{{ $rowNumber }}</td>

                                    <td class="students-col-student">
                                        <div class="student-row-main">
                                            <a href="{{ route('students.show', $student->id) }}" class="student-avatar-link" tabindex="-1" aria-hidden="true">
                                                @if ($student->image)
                                                    <img src="{{ asset($student->image) }}" alt="" class="student-avatar" loading="lazy"
                                                        onerror="this.outerHTML='<span class=&quot;student-avatar&quot;>{{ strtoupper(substr($student->full_name_en, 0, 1)) }}</span>'">
                                                @else
                                                    <span class="student-avatar">{{ strtoupper(substr($student->full_name_en, 0, 1)) }}</span>
                                                @endif
                                            </a>

                                            <div class="student-identity">
                                                <a href="{{ route('students.show', $student->id) }}" class="student-name">
                                                    {{ $student->full_name_en }}
                                                </a>
                                                @if ($enrolmentStatus)
                                                    <span class="student-chip student-chip--{{ ['Promoted' => 'success', 'Retained' => 'info'][$enrolmentStatus] ?? 'warning' }}">{{ __($enrolmentStatus) }}</span>
                                                @endif
                                                @if ($student->full_name_bn)
                                                    <span class="student-name-bn">{{ $student->full_name_bn }}</span>
                                                @endif
                                                <span class="student-facts">
                                                    <span class="student-cid" title="{{ __('Student ID') }}">{{ $student->student_cid ?? 'N/A' }}</span>
                                                    @if ($student->date_of_birth)
                                                        @php $dob = \Carbon\Carbon::parse($student->date_of_birth); @endphp
                                                        <span title="{{ $dob->format('d M Y') }}">{{ $dob->age <= 40 ? $dob->age . ' yrs' : $dob->format('d M Y') }}</span>
                                                    @endif
                                                    @if ($student->gender)
                                                        <span>{{ ucfirst($student->gender_text ?? $student->gender) }}</span>
                                                    @endif
                                                    @if ($student->blood_group_text && $student->blood_group_text !== 'N/A')
                                                        <span class="student-blood">{{ $student->blood_group_text }}</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="students-col-academic">
                                        @if ($academicInformation)
                                            <span class="student-roll">
                                                <small>{{ __('Roll') }}</small>{{ $academicInformation->roll ?? '—' }}
                                            </span>
                                            <span class="student-muted">
                                                {{ __('Session') }} {{ $academicInformation->academicSession->name_en ?? 'N/A' }}
                                            </span>
                                        @else
                                            <span class="student-muted">No academic info</span>
                                        @endif
                                    </td>

                                    <td class="students-col-contact">
                                        @forelse ($phones as $label => $phone)
                                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="student-phone">
                                                <span class="student-phone-label">{{ $label }}</span>{{ $phone }}
                                            </a>
                                        @empty
                                            @unless ($email)
                                                <span class="student-muted">No contact details</span>
                                            @endunless
                                        @endforelse
                                        @if ($email)
                                            <a href="mailto:{{ $email }}" class="student-email" title="{{ $email }}">{{ $email }}</a>
                                        @endif
                                    </td>

                                    <td class="students-col-guardian">
                                        @if (isset($guardianLabels[$student->guardian_type]))
                                            <span class="student-chip student-chip--{{ $guardianTones[$student->guardian_type] }}">{{ $guardianLabels[$student->guardian_type] }}</span>
                                        @else
                                            <span class="student-muted">Not set</span>
                                        @endif
                                        @if ($student->guardian_name)
                                            <span class="student-guardian-name">{{ $student->guardian_name }}</span>
                                        @endif
                                        <span class="student-muted student-added">Added {{ optional($student->created_at)->format('d M Y') ?? 'N/A' }}</span>
                                    </td>

                                    <td class="student-status-cell">
                                        <form action="{{ route('students.toggle-status', $student->id) }}" method="POST"
                                            class="student-status-form">
                                            @csrf
                                            <label class="student-switch" for="statusSwitch{{ $student->id }}" title="{{ $student->status ? __('Active') : __('Inactive') }}">
                                                <input type="checkbox" id="statusSwitch{{ $student->id }}"
                                                    aria-label="{{ __('Active') }}: {{ $student->full_name_en }}"
                                                    onchange="this.form.submit()" {{ $student->status ? 'checked' : '' }}>
                                                <span class="student-switch-track"></span>
                                            </label>
                                            <span class="student-status-text">{{ $student->status ? __('Active') : __('Inactive') }}</span>
                                        </form>
                                    </td>

                                    <td class="students-col-actions">
                                        <x-row-actions :label="__('Actions for :name', ['name' => $student->full_name_en])">
                                            <x-row-actions.item :href="route('students.show', $student->id)" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                                            <x-row-actions.item :href="route('students.edit', $student->id)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                            <x-row-actions.item :action="route('students.delete', $student->id)" method="DELETE" icon="fa-trash" danger
                                                :confirm="__('Delete student “:name”?', ['name' => $student->full_name_en])" :confirm-text="__('Their profile, fees and history will be removed.')"
                                                :confirm-action="__('Delete student')" :confirm-cancel="__('Keep student')">{{ __('Delete') }}</x-row-actions.item>
                                        </x-row-actions>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="students-empty">
                                    <i class="fas fa-user-slash"></i>
                                    <p class="mb-2">No students found for the current filters.</p>
                                    @if (request()->hasAny([
                                            'search',
                                            'academic_session_id',
                                            'school_class_id',
                                            'section_id',
                                            'group_id',
                                            'phone',
                                            'gender',
                                            'status',
                                            'present_division_id',
                                            'present_district_id',
                                            'present_police_station_id',
                                            'present_post_office_id',
                                        ]))
                                        <a href="{{ route('students.index') }}"
                                            class="btn btn-dark students-action-btn">
                                            Clear Filters
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-block d-md-none px-3 students-mobile-list">
            @php
                $mobileRowNumber = max(0, ($students->firstItem() ?? 1) - 1);
            @endphp

            @forelse ($groupedStudents as $classGroup)
                <div class="mb-3 border rounded-4 overflow-hidden bg-white shadow-sm">
                    <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <div>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="students-group-badge">Class</span>
                                <strong class="text-dark">{{ $classGroup['class_name'] }}</strong>
                            </div>
                            <div class="small text-muted mt-1">
                                {{ collect($classGroup['sections'])->sum(fn ($sectionGroup) => $sectionGroup['students']->count()) }}
                                students
                            </div>
                        </div>
                    </div>

                    @foreach ($classGroup['sections'] as $sectionGroup)
                        <div class="px-3 py-2 border-bottom bg-white">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="students-group-badge students-group-badge--section">Section</span>
                                <strong class="text-dark">{{ $sectionGroup['section_name'] }}</strong>
                                <span class="small text-muted">{{ $sectionGroup['students']->count() }} students</span>
                            </div>
                        </div>

                        <div class="p-3 students-mobile-section">
                            <div class="d-grid gap-3">
                                @foreach ($sectionGroup['students'] as $student)
                                    @php
                                        $mobileRowNumber++;
                                        $academicInformation =
                                            $student->academicInformations && $student->academicInformations->isNotEmpty()
                                                ? $student->academicInformations->last()
                                                : null;
                                        $enrolmentStatus = $academicInformation
                                            ? $academicInformation->listStatus($student)
                                            : ($student->status ? null : 'Checked out');
                                        $isCheckedOut = $enrolmentStatus === 'Checked out';
                                    @endphp

                                    <article class="border rounded-4 overflow-hidden bg-white shadow-sm">
                                        <div class="p-2">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <a href="{{ route('students.show', $student->id) }}" class="flex-shrink-0">
                                                    @if ($student->image)
                                                        <img src="{{ asset($student->image) }}" alt="{{ $student->full_name_en }}"
                                                            class="student-avatar" style="width:44px;height:56px;border-radius:12px;">
                                                    @else
                                                        <div class="student-avatar" style="width:44px;height:56px;border-radius:12px;font-size:0.9rem;">
                                                            {{ strtoupper(substr($student->full_name_en, 0, 1)) }}
                                                        </div>
                                                    @endif
                                                </a>

                                                <div style="min-width: 0; flex: 1 1 auto; text-align: left;">
                                                    <a href="{{ route('students.show', $student->id) }}" class="text-decoration-none">
                                                        <h4 class="mb-0 text-dark" style="font-size:0.92rem;font-weight:700;line-height:1.15;">
                                                            {{ $student->full_name_en }}
                                                            @if ($enrolmentStatus)
                                                                <span class="student-chip student-chip--{{ ['Promoted' => 'success', 'Retained' => 'info'][$enrolmentStatus] ?? 'warning' }} ml-1">{{ __($enrolmentStatus) }}</span>
                                                            @endif
                                                        </h4>
                                                    </a>

                                                    @if ($student->full_name_bn)
                                                        <div class="small text-muted" style="font-size:0.74rem;">{{ $student->full_name_bn }}</div>
                                                    @endif

                                                    <div class="small text-muted mt-1" style="font-size:0.72rem;">
                                                        #{{ $mobileRowNumber }} · CID: {{ $student->student_cid ?? 'N/A' }}
                                                    </div>
                                                </div>

                                            </div>

                                            <div class="row g-2 mt-2">
                                                <div class="col-6">
                                                    <div class="small text-muted" style="font-size:0.7rem;">Session</div>
                                                    <div class="fw-semibold text-dark small" style="font-size:0.78rem;">
                                                        {{ $academicInformation->academicSession->name_en ?? 'N/A' }}
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="small text-muted" style="font-size:0.7rem;">Class</div>
                                                    <div class="fw-semibold text-dark small" style="font-size:0.78rem;">
                                                        {{ $academicInformation->schoolClass->name_en ?? 'N/A' }}
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="small text-muted" style="font-size:0.7rem;">Section</div>
                                                    <div class="fw-semibold text-dark small" style="font-size:0.78rem;">
                                                        {{ $academicInformation->section->name_en ?? 'N/A' }}
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="small text-muted" style="font-size:0.7rem;">Roll</div>
                                                    <div class="fw-semibold text-dark small" style="font-size:0.78rem;">
                                                        {{ $academicInformation->roll ?? 'N/A' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="d-flex flex-wrap gap-1 mt-2">
                                                @if ($student->gender)
                                                    <span class="student-chip student-chip--light">{{ ucfirst($student->gender_text ?? $student->gender) }}</span>
                                                @endif
                                                @if ($student->blood_group_text)
                                                    <span class="student-chip student-chip--light">{{ $student->blood_group_text }}</span>
                                                @endif
                                                @if ($student->guardian_name)
                                                    <span class="student-chip student-chip--info">{{ $student->guardian_name }}</span>
                                                @endif
                                            </div>

                                            <details class="mt-2">
                                                <summary class="small fw-semibold text-secondary" style="font-size:0.76rem;">More details</summary>
                                                <div class="pt-2 small text-muted" style="font-size:0.74rem;">
                                                    @if ($student->date_of_birth)
                                                        <div class="d-flex gap-2 mb-1">
                                                            <i class="fas fa-birthday-cake mt-1"></i>
                                                            <span>
                                                                {{ \Carbon\Carbon::parse($student->date_of_birth)->format('d M Y') }}
                                                                ({{ \Carbon\Carbon::parse($student->date_of_birth)->age }} yrs)
                                                            </span>
                                                        </div>
                                                    @endif

                                                    @if ($student->father_phone || $student->mother_phone || $student->guardian_phone)
                                                        <div class="d-flex gap-2 mb-1">
                                                            <i class="fas fa-phone mt-1"></i>
                                                            <span>{{ $student->father_phone ?: ($student->mother_phone ?: $student->guardian_phone) }}</span>
                                                        </div>
                                                    @endif

                                                    @if ($student->father_email || $student->mother_email || $student->guardian_email)
                                                        <div class="d-flex gap-2 mb-1">
                                                            <i class="fas fa-envelope mt-1"></i>
                                                            <span>{{ $student->father_email ?: ($student->mother_email ?: $student->guardian_email) }}</span>
                                                        </div>
                                                    @endif

                                                    <div class="d-flex gap-2">
                                                        <i class="fas fa-user-shield mt-1"></i>
                                                        <span>
                                                            Guardian:
                                                            {{ $student->guardian_type == 1 ? 'Father' : ($student->guardian_type == 2 ? 'Mother' : ($student->guardian_type == 3 ? 'Other Guardian' : 'Not set')) }}
                                                            @if ($student->guardian_name)
                                                                · {{ $student->guardian_name }}
                                                            @endif
                                                        </span>
                                                    </div>
                                                </div>
                                            </details>
                                        </div>

                                        <div class="px-2 py-2 border-top bg-light d-flex align-items-center justify-content-between gap-2 flex-nowrap"
                                            style="display:flex !important; flex-direction:row !important; align-items:center !important; justify-content:space-between !important; width:100%; flex-wrap:nowrap !important;">
                                            <form action="{{ route('students.toggle-status', $student->id) }}" method="POST" class="student-status-form mb-0">
                                                @csrf
                                                <label class="student-switch" for="mobileStatusSwitch{{ $student->id }}">
                                                    <input type="checkbox" id="mobileStatusSwitch{{ $student->id }}"
                                                        onchange="this.form.submit()" {{ $student->status ? 'checked' : '' }}>
                                                    <span class="student-switch-track"></span>
                                                </label>
                                            </form>

                                            <div class="d-flex align-items-center gap-1 flex-nowrap ms-auto"
                                                style="display:flex !important; flex-direction:row !important; align-items:center !important; justify-content:flex-end !important; gap:0.35rem !important; flex-wrap:nowrap !important; margin-left:auto !important; width:auto !important;">
                                                <x-row-actions :label="__('Actions for :name', ['name' => $student->full_name_en])">
                                                    <x-row-actions.item :href="route('students.show', $student->id)" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                                                    <x-row-actions.item :href="route('students.edit', $student->id)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                                    <x-row-actions.item :action="route('students.delete', $student->id)" method="DELETE" icon="fa-trash" danger
                                                        :confirm="__('Delete student “:name”?', ['name' => $student->full_name_en])" :confirm-text="__('Their profile, fees and history will be removed.')"
                                                        :confirm-action="__('Delete student')" :confirm-cancel="__('Keep student')">{{ __('Delete') }}</x-row-actions.item>
                                                </x-row-actions>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="students-empty">
                    <i class="fas fa-user-slash"></i>
                    <p class="mb-2">No students found for the current filters.</p>
                    @if (request()->hasAny([
                            'search',
                            'academic_session_id',
                            'school_class_id',
                            'section_id',
                            'group_id',
                            'phone',
                            'gender',
                            'status',
                            'present_division_id',
                            'present_district_id',
                            'present_police_station_id',
                            'present_post_office_id',
                        ]))
                        <a href="{{ route('students.index') }}" class="btn btn-dark students-action-btn">
                            Clear Filters
                        </a>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="students-footer px-3 pt-3">
            <div>
                @if ($students->total() > 0)
                    Showing {{ $students->firstItem() }}-{{ $students->lastItem() }} of {{ $students->total() }}
                    students
                @else
                    0 students
                @endif
            </div>

            @if ($students->hasPages())
                <div class="students-pagination">
                    {{ $students->onEachSide(1)->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

{{-- PDF export: column picker lives here instead of permanently inside the filter bar. --}}
<div class="modal fade" id="studentsPdfModal" tabindex="-1" role="dialog" aria-labelledby="studentsPdfModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <form class="modal-content ds-card" method="GET" action="{{ route('students.list-pdf') }}" target="_blank" data-students-pdf-form>
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="studentsPdfModalLabel">{{ __('Download PDF list') }}</h2>
                    <span class="ds-sub">{{ __('Uses the current filters. Choose the columns to include.') }}</span>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <div class="modal-body ds-section">
                @foreach (request()->except(['pdf_columns', 'page']) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $item)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label class="ds-check-row" for="pdf-columns-toggle-all" style="margin: 0 0 var(--sp-2);">
                    <input type="checkbox" id="pdf-columns-toggle-all" checked>
                    <span>{{ __('Select all') }}</span>
                </label>
                <div class="ds-choice-grid students-pdf-checks">
                    @foreach ($pdfColumnOptions as $columnKey => $columnLabel)
                        <label class="ds-check-row students-pdf-option" for="pdf-column-{{ $columnKey }}">
                            <input class="pdf-column-checkbox" type="checkbox" name="pdf_columns[]"
                                value="{{ $columnKey }}" id="pdf-column-{{ $columnKey }}" checked>
                            <span>{{ $columnLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="ds-card__footer ds-modal-footer">
                <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="ds-btn ds-btn--primary"><i class="fas fa-file-pdf mr-1" aria-hidden="true"></i>{{ __('Download PDF') }}</button>
            </div>
        </form>
    </div>
</div>
