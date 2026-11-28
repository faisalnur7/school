{{--
    The applicant's answers, grouped like the form's five steps.
    $data: applicant data array. $editUrl: optional fn(int $step): string, shows an Edit link per section (review page).
--}}
@php
    $editUrl = $editUrl ?? null;
    $text = function ($value) {
        $value = is_string($value) ? trim($value) : $value;
        return ($value === null || $value === '') ? null : $value;
    };
    $pick = fn (string $key) => $text($data[$key] ?? null);
    $dob = $pick('date_of_birth');
    if ($dob && preg_match('/^\d{4}-\d{2}-\d{2}/', $dob)) {
        $dob = \Carbon\Carbon::parse($dob)->format('d/m/Y');
    }
    $profession = fn (?string $key) => ($id = $pick($key)) ? \App\Models\Profession::find($id)?->name : null;
    $place = function (string $prefix) use ($pick) {
        $parts = [
            $pick($prefix . '_address'),
            ($id = $pick($prefix . '_post_office_id')) ? \App\Models\PostOffice::find($id)?->name : null,
            ($id = $pick($prefix . '_police_station_id')) ? \App\Models\PoliceStation::find($id)?->name : null,
            ($id = $pick($prefix . '_district_id')) ? \App\Models\District::find($id)?->name : null,
        ];
        return collect($parts)->filter()->implode(', ') ?: null;
    };
    $present = $place('present');
    $sameAddress = collect(['division_id', 'district_id', 'police_station_id', 'post_office_id', 'address'])
        ->every(fn ($key) => (string) ($data['present_' . $key] ?? '') === (string) ($data['permanent_' . $key] ?? ''));
    $guardianType = (int) ($data['guardian_type'] ?? 1);

    $sections = [
        1 => ['Applicant', [
            'Name (English)' => $pick('full_name_en'),
            'Name (Bangla)' => $pick('full_name_bn'),
            'Date of birth' => $dob,
            'Birth certificate no.' => $pick('birth_certificate_number'),
            'Gender' => \App\Models\Student::GENDERS[(int) ($data['gender'] ?? 0)] ?? null,
            'Religion' => \App\Models\Student::RELIGIONS[(int) ($data['religion'] ?? 0)] ?? null,
            'Blood group' => \App\Models\Student::BLOOD_GROUPS[(int) ($data['blood_group'] ?? 0)] ?? null,
            'Disability' => ! empty($data['disable']) ? 'Yes' : 'No',
        ]],
        2 => ['Parents', [
            'Father' => $pick('father_name'),
            "Father's mobile" => $pick('father_phone'),
            "Father's profession" => $profession('fathers_profession_id'),
            "Father's NID" => $pick('father_nid_number'),
            "Father's email" => $pick('father_email'),
            'Mother' => $pick('mother_name'),
            "Mother's mobile" => $pick('mother_phone'),
            "Mother's profession" => $profession('mothers_profession_id'),
            "Mother's NID" => $pick('mother_nid_number'),
            "Mother's email" => $pick('mother_email'),
            'Family yearly income' => $pick('annual_income'),
        ]],
        3 => ['Guardian', $guardianType === 3 ? [
            'Guardian' => $pick('guardian_name'),
            'Relation' => $pick('guardian_relation'),
            'Mobile' => $pick('guardian_phone'),
            'Profession' => $profession('guardian_profession_id'),
            'Email' => $pick('guardian_email'),
            'Address' => $pick('guardian_address'),
        ] : [
            'Guardian' => $guardianType === 2 ? 'Mother' : 'Father',
        ]],
        4 => ['Address', [
            'Present' => $present,
            'Permanent' => $sameAddress ? ($present ? 'Same as present' : null) : $place('permanent'),
        ]],
        5 => ['Previous school', [
            'School' => $pick('previous_school'),
            'Last class' => $pick('previous_class_appeared'),
            'TC number' => $pick('tc_number'),
        ]],
    ];
@endphp
@foreach($sections as $step => [$title, $rows])
    <section class="adx-sec">
        <div class="adx-sec__head">
            <h2>{{ $title }}</h2>
            @if($editUrl)<a class="adx-edit adx-noprint" href="{{ $editUrl($step) }}" aria-label="Edit {{ strtolower($title) }}">Edit</a>@endif
        </div>
        <dl class="adx-dl">
            @foreach($rows as $label => $value)
                <div><dt>{{ $label }}</dt><dd class="{{ $value === null ? 'is-empty' : '' }}">{{ $value ?? 'Not given' }}</dd></div>
            @endforeach
        </dl>
    </section>
@endforeach
