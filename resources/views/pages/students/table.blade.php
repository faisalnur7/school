<div class="ds-table-wrap">
    <table class="ds-table ds-table--compact">
        <thead>
            <tr>
                <th data-stack-title>{{ __('Student') }}</th>
                <th>{{ __('Class') }}</th>
                <th>{{ __('Contact') }}</th>
                <th>{{ __('Guardian') }}</th>
                <th>{{ __('Status') }}</th>
                <th class="ds-actions">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $student)
                @php
                    $academicInformation = $student->academicInformations && $student->academicInformations->isNotEmpty()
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
                    $guardianTones = [1 => 'ds-tag--info', 2 => 'ds-tag--success', 3 => 'ds-tag--warning'];
                    $initial = strtoupper(mb_substr($student->full_name_en ?? '?', 0, 1));
                    $facts = array_filter([
                        $student->student_cid ?? null,
                        $student->date_of_birth ? (($age = \Carbon\Carbon::parse($student->date_of_birth)->age) <= 40 ? $age.' '.__('yrs') : \Carbon\Carbon::parse($student->date_of_birth)->format('d M Y')) : null,
                        $student->gender ? ucfirst($student->gender_text ?? $student->gender) : null,
                        ($student->blood_group_text && $student->blood_group_text !== 'N/A') ? $student->blood_group_text : null,
                    ]);
                @endphp
                <tr class="students-row {{ $isCheckedOut ? 'is-checked-out' : '' }}" @if($isCheckedOut) style="opacity: .75" @endif>
                    <td>
                        <div class="ds-person">
                            <a href="{{ route('students.show', $student->id) }}" class="ds-avatar ds-avatar--lg" tabindex="-1" aria-hidden="true">
                                @if ($student->image)
                                    <img src="{{ asset($student->image) }}" alt="" loading="lazy" onerror="this.replaceWith(document.createTextNode(@js($initial)))">
                                @else
                                    {{ $initial }}
                                @endif
                            </a>
                            <div>
                                <a href="{{ route('students.show', $student->id) }}" class="ds-person__name">{{ $student->full_name_en }}</a>
                                @if ($enrolmentStatus)
                                    <span class="ds-tag {{ ['Promoted' => 'ds-tag--success', 'Retained' => 'ds-tag--info'][$enrolmentStatus] ?? 'ds-tag--warning' }}" style="margin-left: var(--sp-1)">{{ __($enrolmentStatus) }}</span>
                                @endif
                                @if ($student->full_name_bn)<span class="ds-sub">{{ $student->full_name_bn }}</span>@endif
                                <span class="ds-sub">{{ implode(' · ', $facts) }}</span>
                            </div>
                        </div>
                    </td>

                    <td>
                        @if ($academicInformation)
                            <span class="ds-tag">{{ $academicInformation->schoolClass->name_en ?? '—' }}@if($academicInformation->section) · {{ $academicInformation->section->name_en }}@endif</span>
                            <span class="ds-sub">{{ __('Roll') }} {{ $academicInformation->roll ?? '—' }} · {{ $academicInformation->academicSession->name_en ?? '—' }}</span>
                        @else
                            <span class="ds-muted">{{ __('No academic info') }}</span>
                        @endif
                    </td>

                    <td>
                        @forelse ($phones as $label => $phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="ds-nowrap" style="display:block">{{ $phone }} <span class="ds-muted" style="font-size: var(--fs-xs)">{{ $label }}</span></a>
                        @empty
                            @unless ($email)<span class="ds-muted">—</span>@endunless
                        @endforelse
                        @if ($email)<a href="mailto:{{ $email }}" class="ds-sub" title="{{ $email }}">{{ $email }}</a>@endif
                    </td>

                    <td>
                        @if (isset($guardianLabels[$student->guardian_type]))
                            <span class="ds-tag {{ $guardianTones[$student->guardian_type] }}">{{ $guardianLabels[$student->guardian_type] }}</span>
                        @else
                            <span class="ds-muted">{{ __('Not set') }}</span>
                        @endif
                        @if ($student->guardian_name)<span class="ds-sub">{{ $student->guardian_name }}</span>@endif
                        <span class="ds-sub">{{ __('Added') }} {{ optional($student->created_at)->format('d M Y') ?? '—' }}</span>
                    </td>

                    <td>
                        @include('pages.academics._status-switch', [
                            'route' => route('students.toggle-status', $student->id),
                            'switchId' => 'statusSwitch'.$student->id,
                            'active' => (bool) $student->status,
                            'canEdit' => true,
                        ])
                    </td>

                    <td class="ds-actions">
                        <a href="{{ route('students.show', $student->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-eye" aria-hidden="true"></i>{{ __('View') }}</a>
                        <x-row-actions :label="__('More actions for :name', ['name' => $student->full_name_en])">
                            <x-row-actions.item :href="route('students.edit', $student->id)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                            <x-row-actions.item :action="route('students.delete', $student->id)" method="DELETE" icon="fa-trash" danger
                                :confirm="__('Delete student “:name”?', ['name' => $student->full_name_en])" :confirm-text="__('Their profile, fees and history will be removed.')"
                                :confirm-action="__('Delete student')" :confirm-cancel="__('Keep student')">{{ __('Delete') }}</x-row-actions.item>
                        </x-row-actions>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="ds-table__empty">
                        {{ $hasFilters ? __('No students match these filters.') : ($statusTab === 'inactive' ? __('No inactive students.') : __('No students yet.')) }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($students->hasPages())
    <div class="ds-pager-row">{{ $students->onEachSide(1)->appends(request()->query())->links() }}</div>
@endif
