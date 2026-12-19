@extends('layouts.master')

@section('contents')
    @php
        $currentAcademicInfo = $currentAcademicInfo ?? $student->academicInformations->sortByDesc('id')->first();
        $academicCount = $student->academicInformations->count();
        $feeCount = $student->fees->count();
        $transportCount = $transports->count();
        $inventorySaleCount = $inventorySales->count();
        $paymentCount = $student->payments->count();
        $na = __('N/A');
        $dash = '—';
        $hasPhoto = $student->image && file_exists(public_path($student->image));
        $avatarUrl = $student->photo_url ?? asset('assets/dist/img/avatar.png');
        $location = fn ($div, $dist, $ps, $po) => collect([$div?->name_en, $dist?->name_en, $ps?->name_en, $po?->name_en])->filter()->implode(', ') ?: $na;

        $basicItems = [
            [__('Full Name'), $student->full_name_en ?? $na],
            [__('Bangla Name'), $student->full_name_bn ?? $na],
            [__('Gender'), $student->gender_text ?? $na],
            [__('Religion'), $student->religion_text ?? $na],
            [__('Date of Birth'), $student->date_of_birth ? $student->date_of_birth->format('d M, Y') . ' (' . __(':n years', ['n' => $student->date_of_birth->age]) . ')' : $na],
            [__('Blood Group'), $student->blood_group_text ?? $na],
            [__('Birth Certificate'), $student->birth_certificate_number ?? $na],
            [__('CID'), $student->student_cid ?? $na],
            [__('Admission number'), $student->admission_no ?: $dash],
            [__('Admission date'), $student->admission_date?->format('d M Y') ?? $dash],
            [__('Nationality'), $student->nationality ?: $dash],
            [__('Ethnic minority'), $student->is_ethnic_minority ? __('Yes') . ($student->ethnicGroup ? ' · ' . $student->ethnicGroup->label() : '') : __('No')],
            [__('Disability'), $student->disable ? __('Yes') . ($student->disabilityTypes->isNotEmpty() ? ' · ' . $student->disabilityTypes->map->label()->implode(', ') : '') : __('No')],
        ];

        $fatherItems = [
            [__('Father Name'), $student->father_name ?? $na],
            [__('Father Profession'), $student->fathersProfession?->name ?? $na],
            [__('Father Phone'), $student->father_phone ?? $na],
            [__('Father Email'), $student->father_email ?? $na],
        ];
        $motherItems = [
            [__('Mother Name'), $student->mother_name ?? $na],
            [__('Mother Profession'), $student->mothersProfession?->name ?? $na],
            [__('Mother Phone'), $student->mother_phone ?? $na],
            [__('Mother Email'), $student->mother_email ?? $na],
        ];
        $guardianItems = [
            [__('Guardian Name'), $student->guardian_name ?? $na],
            [__('Guardian Relation'), $student->guardian_relation ?? $na],
            [__('Guardian Profession'), $student->guardianProfession?->name ?? $na],
            [__('Guardian Phone'), $student->guardian_phone ?? $na],
            [__('Guardian Email'), $student->guardian_email ?? $na],
            [__('Guardian Address'), $student->guardian_address ?? $na],
            [__('Family monthly income (Tk)'), $student->monthlyIncomeRange?->label() ?? $dash],
        ];
        if (filled($student->annual_income)) {
            $guardianItems[] = [__('Family annual income (old record)'), $student->annual_income];
        }

        $contactItems = [
            [__('Present Address'), $student->present_address ?? $na],
            [__('Permanent Address'), $student->permanent_address ?? $na],
            [__('Present union / ward, village'), collect([$student->present_union_ward, $student->present_village])->filter()->implode(', ') ?: $dash],
            [__('Permanent union / ward, village'), collect([$student->permanent_union_ward, $student->permanent_village])->filter()->implode(', ') ?: $dash],
            [__('Present Location'), $location($student->presentDivision, $student->presentDistrict, $student->presentPoliceStation, $student->presentPostOffice)],
            [__('Permanent Location'), $location($student->permanentDivision, $student->permanentDistrict, $student->permanentPoliceStation, $student->permanentPostOffice)],
        ];

        $academicItems = $currentAcademicInfo ? [
            [__('Session'), $currentAcademicInfo->academicSession->name_en ?? $na],
            [__('Class'), $currentAcademicInfo->schoolClass->name_en ?? $na],
            [__('Section'), $currentAcademicInfo->section->name_en ?? $na],
            [__('Group'), $currentAcademicInfo->group->name_en ?? $na],
            [__('Shift · version'), $currentAcademicInfo->section?->shiftVersionLabel() ?? $dash],
            [__('Joined as'), __(\App\Models\StudentAcademicInformation::PROMOTION_STATUS_LABELS[$currentAcademicInfo->promotion_status] ?? '—')],
            [__('Repeater'), $currentAcademicInfo->is_repeater ? __('Yes') : __('No')],
        ] : [];

        $feeStatusTag = fn ($status) => $status === 'paid' ? 'ds-tag--success' : 'ds-tag--warning';
    @endphp

    <div class="container-fluid py-3 student-profile-page">
        <header class="ds-page-header student-profile-hero" style="margin-bottom: var(--sp-3);">
            <div class="student-profile-identity">
                @if ($hasPhoto)
                    <span class="ds-avatar ds-avatar--lg student-profile-photo"><img src="{{ $avatarUrl }}" alt="{{ $student->full_name_en }}"></span>
                @else
                    <span class="ds-avatar ds-avatar--lg student-profile-photo" aria-hidden="true">{{ strtoupper(mb_substr($student->full_name_en ?? 'S', 0, 1)) }}</span>
                @endif
                <div>
                    <div class="ds-crumb"><a href="{{ route('students.index') }}">{{ __('Students') }}</a> / {{ __('Profile') }}</div>
                    <h1 class="ds-page-header__title">{{ $student->full_name_en }}</h1>
                    <div class="ds-sub">
                        @if ($student->full_name_bn){{ $student->full_name_bn }} · @endif
                        CID {{ $student->student_cid ?? $na }}
                    </div>
                    <div class="student-profile-facts">
                        @if ($student->date_of_birth)<span><i class="fas fa-birthday-cake" aria-hidden="true"></i> {{ $student->date_of_birth->format('d M Y') }} · {{ __(':n years', ['n' => $student->date_of_birth->age]) }}</span>@endif
                        @if ($student->gender_text)<span><i class="fas fa-venus-mars" aria-hidden="true"></i> {{ $student->gender_text }}</span>@endif
                        @if ($student->blood_group_text)<span><i class="fas fa-tint" aria-hidden="true"></i> {{ $student->blood_group_text }}</span>@endif
                        @php $quickPhone = $student->father_phone ?: ($student->mother_phone ?: $student->guardian_phone); @endphp
                        @if ($quickPhone)<a href="tel:{{ preg_replace('/\s+/', '', $quickPhone) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $quickPhone }}</a>@endif
                    </div>
                    <div class="student-profile-meta">
                        <span class="ds-tag {{ $student->status ? 'ds-tag--success' : 'ds-tag--danger' }}">{{ $student->status ? __('Active') : __('Inactive') }}</span>
                        @if ($currentAcademicInfo)
                            <span class="ds-tag ds-tag--primary">{{ $currentAcademicInfo->schoolClass->name_en ?? __('Class N/A') }}@if($currentAcademicInfo->section) · {{ $currentAcademicInfo->section->name_en }}@endif</span>
                            <span class="ds-tag">{{ __('Roll') }} {{ $currentAcademicInfo->roll ?? $na }}</span>
                            <span class="ds-tag">{{ $currentAcademicInfo->academicSession->name_en ?? __('Session N/A') }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="ds-page-header__actions">
                <a href="{{ route('students.index') }}" class="ds-btn ds-btn--secondary"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('Back') }}</a>
                <a href="{{ route('students.pdf', $student->id) }}" class="ds-btn ds-btn--secondary"><i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('PDF') }}</a>
                @if($currentAcademicInfo?->is_current && $currentAcademicInfo->academic_status === 'active')
                    <a href="{{ route('students.checkout', ['student_cid' => $student->student_cid, 'type' => 'dropout']) }}" class="ds-btn ds-btn--secondary"><i class="fas fa-user-slash" aria-hidden="true"></i>{{ __('Mark as dropout') }}</a>
                @endif
                <a href="{{ route('students.edit', $student->id) }}" class="ds-btn ds-btn--primary"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit Profile') }}</a>
            </div>
        </header>

        <div class="ds-stat-chips student-profile-stats" style="margin-bottom: var(--sp-3);">
            <span class="ds-stat-chip">{{ __('Academic Records') }} <strong>{{ number_format($academicCount) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Fees') }} <strong>{{ number_format($feeCount) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Payments') }} <strong>{{ number_format($paymentCount) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Transport') }} <strong>{{ number_format($transportCount) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Inventory Sales') }} <strong>{{ number_format($inventorySaleCount) }}</strong></span>
            @if ($totalDue > 0)
                <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Total Due') }} <strong>৳{{ number_format($totalDue, 2) }}</strong></span>
            @else
                <span class="ds-stat-chip ds-stat-chip--success">{{ __('Fees') }} <strong>{{ __('Clear') }}</strong></span>
            @endif
        </div>

        <div class="ds-card student-profile-tabs-shell">
            <div class="ds-tabs student-profile-tabs" role="tablist" aria-label="{{ __('Student profile sections') }}">
                <button type="button" class="ds-tab is-active" id="student-tab-basic" role="tab" aria-controls="student-profile-panel-basic" aria-selected="true" data-student-tab="basic">{{ __('Profile') }}</button>
                <button type="button" class="ds-tab" id="student-tab-academic" role="tab" aria-controls="student-profile-panel-academic" aria-selected="false" data-student-tab="academic">{{ __('Academic Information') }} <span class="ds-tab__count">{{ $academicCount }}</span></button>
                <button type="button" class="ds-tab" id="student-tab-fees" role="tab" aria-controls="student-profile-panel-fees" aria-selected="false" data-student-tab="fees">{{ __('Fee Summary') }} <span class="ds-tab__count">{{ $feeCount }}</span></button>
                <button type="button" class="ds-tab" id="student-tab-transport" role="tab" aria-controls="student-profile-panel-transport" aria-selected="false" data-student-tab="transport">{{ __('Transport Assignments') }} <span class="ds-tab__count">{{ $transportCount }}</span></button>
                <button type="button" class="ds-tab" id="student-tab-inventory" role="tab" aria-controls="student-profile-panel-inventory" aria-selected="false" data-student-tab="inventory">{{ __('Inventory Purchases') }} <span class="ds-tab__count">{{ $inventorySaleCount }}</span></button>
            </div>
            <div id="student-profile-tab-content" class="student-profile-tab-content"></div>
        </div>

        {{-- Source panels. The script at the bottom moves each one into the tab area above, in this order. --}}
        <div class="student-profile-grid">
            <div class="student-profile-panel student-profile-panel--cols">
                <div class="ds-section ds-section--full">
                    <h2 class="ds-section__title"><i class="fas fa-id-card" aria-hidden="true"></i> {{ __('Basic Information') }}</h2>
                    <dl class="ds-dl">
                        @foreach ($basicItems as [$label, $value])
                            <div><dt>{{ $label }}</dt><dd @class(['is-empty' => in_array($value, [$na, $dash], true)])>@if (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Phone'))<a href="tel:{{ preg_replace('/\s+/', '', $value) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $value }}</a>@elseif (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Email'))<a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
                        @endforeach
                    </dl>
                </div>
                <div class="ds-section">
                    <h2 class="ds-section__title"><i class="fas fa-male" aria-hidden="true"></i> {{ __('Father') }}</h2>
                    <dl class="ds-dl">
                        @foreach ($fatherItems as [$label, $value])
                            <div><dt>{{ $label }}</dt><dd @class(['is-empty' => in_array($value, [$na, $dash], true)])>@if (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Phone'))<a href="tel:{{ preg_replace('/\s+/', '', $value) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $value }}</a>@elseif (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Email'))<a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
                        @endforeach
                    </dl>
                </div>
                <div class="ds-section">
                    <h2 class="ds-section__title"><i class="fas fa-female" aria-hidden="true"></i> {{ __('Mother') }}</h2>
                    <dl class="ds-dl">
                        @foreach ($motherItems as [$label, $value])
                            <div><dt>{{ $label }}</dt><dd @class(['is-empty' => in_array($value, [$na, $dash], true)])>@if (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Phone'))<a href="tel:{{ preg_replace('/\s+/', '', $value) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $value }}</a>@elseif (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Email'))<a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
                        @endforeach
                    </dl>
                </div>
                <div class="ds-section ds-section--full">
                    <h2 class="ds-section__title"><i class="fas fa-user-shield" aria-hidden="true"></i> {{ __('Guardian') }}</h2>
                    <dl class="ds-dl">
                        @foreach ($guardianItems as [$label, $value])
                            <div><dt>{{ $label }}</dt><dd @class(['is-empty' => in_array($value, [$na, $dash], true)])>@if (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Phone'))<a href="tel:{{ preg_replace('/\s+/', '', $value) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $value }}</a>@elseif (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Email'))<a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
                        @endforeach
                    </dl>
                </div>
                <div class="ds-section ds-section--full">
                    <h2 class="ds-section__title"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ __('Contact and Address') }}</h2>
                    <dl class="ds-dl ds-dl--wide">
                        @foreach ($contactItems as [$label, $value])
                            <div><dt>{{ $label }}</dt><dd @class(['is-empty' => in_array($value, [$na, $dash], true)])>@if (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Phone'))<a href="tel:{{ preg_replace('/\s+/', '', $value) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $value }}</a>@elseif (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Email'))<a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
                        @endforeach
                    </dl>
                </div>
            </div>

            <div class="student-profile-panel">
                @if ($currentAcademicInfo)
                    <div class="ds-section">
                        <h2 class="ds-section__title"><i class="fas fa-school" aria-hidden="true"></i> {{ __('Current Record') }}</h2>
                        <dl class="ds-dl">
                            @foreach ($academicItems as [$label, $value])
                                <div><dt>{{ $label }}</dt><dd @class(['is-empty' => in_array($value, [$na, $dash], true)])>@if (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Phone'))<a href="tel:{{ preg_replace('/\s+/', '', $value) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $value }}</a>@elseif (! in_array($value, [$na, $dash], true) && \Illuminate\Support\Str::contains($label, 'Email'))<a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endif
                <div class="ds-section">
                    <h2 class="ds-section__title"><i class="fas fa-history" aria-hidden="true"></i> {{ __('Academic history') }}</h2>
                    <div class="ds-table-wrap">
                        <table class="ds-table ds-table--compact">
                            <thead>
                                <tr>
                                    <th>{{ __('Session') }}</th>
                                    <th>{{ __('Class') }}</th>
                                    <th>{{ __('Section') }}</th>
                                    <th>{{ __('Group') }}</th>
                                    <th>{{ __('Roll') }}</th>
                                    <th>{{ __('Current') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($student->academicInformations->sortByDesc('id') as $info)
                                    <tr>
                                        <td>{{ $info->academicSession->name_en ?? $na }}</td>
                                        <td>{{ $info->schoolClass->name_en ?? $na }}</td>
                                        <td>{{ $info->section->name_en ?? $na }}</td>
                                        <td>{{ $info->group->name_en ?? $na }}</td>
                                        <td>{{ $info->roll ?? $na }}</td>
                                        <td><span class="ds-tag {{ $info->is_current ? 'ds-tag--success' : '' }}">{{ $info->is_current ? __('Yes') : __('No') }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="ds-table__empty">{{ __('No academic record found.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="student-profile-panel">
                <div class="ds-section">
                    @include('pages.students._session-filter', ['key' => 'Fees'])
                    <div class="ds-section__head">
                        <div class="ds-stat-chips">
                            <span class="ds-stat-chip">{{ __('Total Fees') }} <strong>৳{{ number_format($totalAmount, 2) }}</strong></span>
                            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Total Paid') }} <strong>৳{{ number_format($totalPaid, 2) }}</strong></span>
                            <span class="ds-stat-chip {{ $totalDue > 0 ? 'ds-stat-chip--danger' : 'ds-stat-chip--success' }}">{{ __('Total Due') }} <strong>৳{{ number_format($totalDue, 2) }}</strong></span>
                            <span class="ds-stat-chip {{ $totalDue > 0 ? 'ds-stat-chip--danger' : 'ds-stat-chip--success' }}">{{ __('Balance') }} <strong>{{ $totalDue > 0 ? __('Due') : __('Clear') }}</strong></span>
                        </div>
                        <div class="ds-page-header__actions">
                            <a href="{{ route('fees.collect_payment', ['student_id' => $student->id]) }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-money-bill-wave" aria-hidden="true"></i>{{ __('Collect') }}</a>
                            <a href="{{ route('payments.index') }}?student_id={{ $student->id }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-receipt" aria-hidden="true"></i>{{ __('Payments') }}</a>
                        </div>
                    </div>

                    @php
                        $feeGroups = $regularFees->groupBy(fn ($fee) => $fee->feeSet->name ?? 'Unknown Fee Set');
                    @endphp

                    @if ($feeGroups->isNotEmpty())
                        <div class="student-profile-fee-tabs">
                            <ul class="nav nav-tabs" role="tablist">
                                @foreach ($feeGroups as $group => $fees)
                                    <li class="nav-item" role="presentation">
                                        <a class="nav-link {{ $loop->first ? 'active' : '' }}" id="fee-tab-{{ Str::slug($group) }}" data-toggle="tab" href="#fee-content-{{ Str::slug($group) }}" role="tab">
                                            {{ $group }}
                                            <span class="badge badge-secondary ml-1">{{ $fees->count() }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="tab-content pt-3">
                                @foreach ($feeGroups as $group => $fees)
                                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="fee-content-{{ Str::slug($group) }}" role="tabpanel">
                                        <div class="ds-table-wrap">
                                            <table class="ds-table ds-table--compact">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th class="ds-num">{{ __('Amount') }}</th>
                                                        <th class="ds-num">{{ __('Scholarship / Free Studentship') }}</th>
                                                        <th class="ds-num">{{ __('Paid') }}</th>
                                                        <th class="ds-num">{{ __('Due') }}</th>
                                                        <th>{{ __('Due Date') }}</th>
                                                        <th>{{ __('Active') }}</th>
                                                        <th>{{ __('Status') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($fees as $fee)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td class="ds-num">৳{{ number_format($fee->amount, 2) }}</td>
                                                            <td class="ds-num">৳{{ number_format($fee->waiver_amount, 2) }}</td>
                                                            <td class="ds-num" style="color: var(--c-success);">৳{{ number_format($fee->paid_amount, 2) }}</td>
                                                            <td class="ds-num" style="color: var(--c-danger);">৳{{ number_format($fee->due_amount, 2) }}</td>
                                                            <td class="ds-nowrap">{{ optional($fee->due_date)->format('d M, Y') ?? $na }}</td>
                                                            <td>
                                                                @if ($fee->status !== 'paid')
                                                                    <form action="{{ route('fees.toggle-status', $fee->id) }}" method="POST">
                                                                        @csrf
                                                                        <div class="custom-control custom-switch">
                                                                            <input type="checkbox" class="custom-control-input" id="regularFeeSwitch{{ $fee->id }}" onchange="this.form.submit()" {{ $fee->is_active ? 'checked' : '' }}>
                                                                            <label class="custom-control-label" for="regularFeeSwitch{{ $fee->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                                                        </div>
                                                                    </form>
                                                                @else
                                                                    <span class="ds-tag ds-tag--success">{{ __('Locked') }}</span>
                                                                @endif
                                                            </td>
                                                            <td><span class="ds-tag {{ $feeStatusTag($fee->status) }}">{{ __(ucfirst($fee->status)) }}</span></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="ds-table__empty">{{ __('No regular fee records found.') }}</div>
                    @endif
                </div>
            </div>

            <div class="student-profile-panel">
                <div class="ds-section" style="padding-bottom: 0; border-bottom: 0;">
                    @include('pages.students._session-filter', ['key' => 'Transport'])
                </div>
                @if ($transports->isEmpty() && $transportFeesFromBilling->isEmpty())
                    <div class="ds-section">
                        <div class="ds-table__empty">{{ __('No transport fee assignments found.') }}</div>
                        <div style="text-align: center;">
                            <a href="{{ route('transports.create') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Assign Transport') }}</a>
                        </div>
                    </div>
                @else
                    @if ($transportFeesFromBilling->isNotEmpty())
                        <div class="ds-section">
                            <div class="ds-section__head">
                                <h2 class="ds-section__title">{{ __('Transport Fee Schedule') }}</h2>
                                <a href="{{ route('transports.create') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Assign Transport') }}</a>
                            </div>
                            <div class="ds-table-wrap">
                                <table class="ds-table ds-table--compact">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ __('Due Date') }}</th>
                                            <th class="ds-num">{{ __('Amount') }}</th>
                                            <th class="ds-num">{{ __('Paid') }}</th>
                                            <th class="ds-num">{{ __('Due') }}</th>
                                            <th>{{ __('Status') }}</th>
                                            <th>{{ __('Active') }}</th>
                                            <th>{{ __('Fee Set') }}</th>
                                            <th class="ds-actions">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transportFeesFromBilling as $fee)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td class="ds-nowrap">{{ optional($fee->due_date)->format('d M, Y') ?? $na }}</td>
                                                <td class="ds-num">৳{{ number_format($fee->amount, 2) }}</td>
                                                <td class="ds-num" style="color: var(--c-success);">৳{{ number_format($fee->paid_amount, 2) }}</td>
                                                <td class="ds-num" style="color: var(--c-danger);">৳{{ number_format($fee->due_amount, 2) }}</td>
                                                <td><span class="ds-tag {{ $feeStatusTag($fee->status) }}">{{ __(ucfirst($fee->status)) }}</span></td>
                                                <td>
                                                    @if ($fee->status !== 'paid')
                                                        <form action="{{ route('fees.toggle-status', $fee->id) }}" method="POST">
                                                            @csrf
                                                            <div class="custom-control custom-switch">
                                                                <input type="checkbox" class="custom-control-input" id="feeSwitch{{ $fee->id }}" onchange="this.form.submit()" {{ $fee->is_active ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="feeSwitch{{ $fee->id }}"><span class="sr-only">{{ __('Active') }}</span></label>
                                                            </div>
                                                        </form>
                                                    @else
                                                        <span class="ds-tag ds-tag--success">{{ __('Paid') }}</span>
                                                    @endif
                                                </td>
                                                <td>{{ optional($fee->feeSet)->name ?? $na }}</td>
                                                <td class="ds-actions">
                                                    @if ($fee->status !== 'paid')
                                                        <x-row-actions :label="__('Actions for :name', ['name' => optional($fee->feeSet)->name ?? __('fee')])">
                                                            <x-row-actions.item href="{{ route('fees.edit', $fee->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                                            <x-row-actions.item action="{{ route('fees.delete', $fee->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this fee record?') }}" confirm-action="{{ __('Delete fee record') }}" confirm-cancel="{{ __('Keep fee record') }}">{{ __('Delete') }}</x-row-actions.item>
                                                        </x-row-actions>
                                                    @else
                                                        <span class="ds-muted">{{ __('No actions') }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if ($transports->isNotEmpty())
                        <div class="ds-section">
                            <h2 class="ds-section__title">{{ __('Assigned Transport Records') }}</h2>
                            <div class="ds-table-wrap">
                                <table class="ds-table ds-table--compact">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ __('Session') }}</th>
                                            <th>{{ __('Category') }}</th>
                                            <th class="ds-num">{{ __('Amount') }}</th>
                                            <th>{{ __('Status') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transports as $transport)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $transport->academicSession->name_en ?? $na }}</td>
                                                <td>{{ $transport->feeCategory->name ?? $na }}</td>
                                                <td class="ds-num">৳{{ number_format($transport->amount ?? 0, 2) }}</td>
                                                <td><span class="ds-tag {{ ($transport->status ?? null) === 'active' ? 'ds-tag--success' : '' }}">{{ __(ucfirst($transport->status ?? 'inactive')) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            <div class="student-profile-panel">
                <div class="ds-section">
                    @include('pages.students._session-filter', ['key' => 'Inventory'])
                    @if ($inventorySales->isEmpty())
                        <div class="ds-table__empty">{{ __('No inventory purchase records found for this student.') }}</div>
                    @else
                        <div class="ds-table-wrap">
                            <table class="ds-table ds-table--compact">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Receipt') }}</th>
                                        <th>{{ __('Items') }}</th>
                                        <th class="ds-num">{{ __('Gross') }}</th>
                                        <th class="ds-num">{{ __('Paid') }}</th>
                                        <th class="ds-num">{{ __('Due') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($inventorySales as $sale)
                                        @php
                                            $itemLabels = ($sale->items ?? collect())->map(function ($item) {
                                                $name = $item->inventoryItem?->name ?? 'Item';
                                                $category = $item->inventoryItem?->category?->name;

                                                return $name . ($category ? ' • ' . $category : '');
                                            })->unique()->values();
                                        @endphp
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <span style="font-weight: var(--fw-semibold)">{{ $sale->payment?->receipt_no ?? $na }}</span>
                                                <span class="ds-sub">{{ optional($sale->payment?->payment_date)->format('d M, Y') ?? $na }}</span>
                                            </td>
                                            <td>
                                                @foreach ($itemLabels->take(4) as $label)
                                                    <span class="ds-tag">{{ $label }}</span>
                                                @endforeach
                                                @if ($itemLabels->count() > 4)
                                                    <span class="ds-tag ds-tag--info">+{{ $itemLabels->count() - 4 }} {{ __('more') }}</span>
                                                @endif
                                            </td>
                                            <td class="ds-num">৳{{ number_format($sale->total_amount, 2) }}</td>
                                            <td class="ds-num" style="color: var(--c-success);">৳{{ number_format($sale->paid_amount, 2) }}</td>
                                            <td class="ds-num" style="color: var(--c-danger);">৳{{ number_format($sale->due_amount, 2) }}</td>
                                            <td><span class="ds-tag {{ $sale->due_amount > 0 ? 'ds-tag--warning' : 'ds-tag--success' }}">{{ $sale->due_amount > 0 ? __('Due') : __('Paid') }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (() => {
            const initializeStudentProfileTabs = () => {
                const page = document.querySelector('.student-profile-page');
                const tabContent = page?.querySelector('#student-profile-tab-content');
                const tabList = page?.querySelector('[role="tablist"]');
                const grid = page?.querySelector('.student-profile-grid');

                if (!page || !tabContent || !tabList || !grid) {
                    return;
                }

                const tabKeys = ['basic', 'academic', 'fees', 'transport', 'inventory'];
                const panels = Array.from(page.querySelectorAll('.student-profile-panel'));
                const tabs = Array.from(tabList.querySelectorAll('[data-student-tab]'));

                panels.forEach((panel, index) => {
                    const key = tabKeys[index];

                    if (!key) {
                        return;
                    }

                    panel.id = `student-profile-panel-${key}`;
                    panel.dataset.studentTabPanel = key;
                    panel.classList.add('student-profile-tab-panel');
                    tabContent.appendChild(panel);
                });

                grid.classList.add('student-profile-grid--tabs-source');

                const activateTab = (key, updateHash = true) => {
                    tabs.forEach((tab) => {
                        const isActive = tab.dataset.studentTab === key;
                        tab.classList.toggle('is-active', isActive);
                        tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                        tab.tabIndex = isActive ? 0 : -1;
                    });

                    page.querySelectorAll('[data-student-tab-panel]').forEach((panel) => {
                        panel.hidden = panel.dataset.studentTabPanel !== key;
                    });

                    if (updateHash && window.history.replaceState) {
                        window.history.replaceState(null, '', `#student-tab-${key}`);
                    }
                };

                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => activateTab(tab.dataset.studentTab));
                    tab.addEventListener('keydown', (event) => {
                        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) {
                            return;
                        }

                        event.preventDefault();
                        const offset = event.key === 'ArrowLeft' ? -1 : event.key === 'ArrowRight' ? 1 : 0;
                        const nextIndex = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + offset + tabs.length) % tabs.length;
                        tabs[nextIndex].focus();
                        activateTab(tabs[nextIndex].dataset.studentTab);
                    });
                });

                // Session switch: reload with ?session=ID and stay on the current tab.
                page.querySelectorAll('[data-session-switch]').forEach((select) => {
                    const go = () => {
                        const url = new URL(window.location.href);
                        select.value ? url.searchParams.set('session', select.value) : url.searchParams.delete('session');
                        const active = tabs.find((tab) => tab.classList.contains('is-active'));
                        url.hash = active ? `student-tab-${active.dataset.studentTab}` : '';
                        window.location.href = url.toString();
                    };
                    window.jQuery ? window.jQuery(select).on('change', go) : select.addEventListener('change', go);
                });

                const hashKey = window.location.hash.replace('#student-tab-', '');
                activateTab(tabKeys.includes(hashKey) ? hashKey : 'basic', false);
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeStudentProfileTabs);
            } else {
                initializeStudentProfileTabs();
            }
        })();
    </script>
@endsection
