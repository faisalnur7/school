<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        // ================= BASIC INFO =================
        'student_cid',
        'full_name_bn',
        'full_name_en',
        'image',
        'date_of_birth',
        'gender',
        'birth_certificate_number',
        'religion',
        'blood_group',
        'disable',

        // ================= BANBEIS =================
        'admission_no',
        'admission_date',
        'nationality',
        'is_ethnic_minority',
        'ethnic_group_id',
        'monthly_income_range_id',
        'present_union_ward',
        'present_village',
        'permanent_union_ward',
        'permanent_village',

        // ================= FATHER =================
        'father_name',
        'father_nid_number',
        'fathers_profession_id',
        'father_phone',
        'father_email',

        // ================= MOTHER =================
        'mother_name',
        'mother_nid_number',
        'mothers_profession_id',
        'mother_phone',
        'mother_email',

        // ================= INCOME =================
        'annual_income',

        // ================= PRESENT ADDRESS =================
        'present_address',
        'present_division_id',
        'present_district_id',
        'present_police_station_id',
        'present_post_office_id',

        // ================= PERMANENT ADDRESS =================
        'permanent_address',
        'permanent_division_id',
        'permanent_district_id',
        'permanent_police_station_id',
        'permanent_post_office_id',

        // ================= GUARDIAN =================
        'guardian_type',
        'guardian_name',
        'guardian_relation',
        'guardian_profession_id',
        'guardian_address',
        'guardian_phone',
        'guardian_email',

        // ================= ACADEMIC HISTORY =================
        'previous_school',
        'previous_class_appeared',
        'tc_number',

        // ================= DOCUMENTS (paths on the private "local" disk) =================
        'birth_certificate_file',
        'father_nid_file',
        'mother_nid_file',
        'guardian_nid_file',

        'status',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'gender' => 'integer',
        'religion' => 'integer',
        'blood_group' => 'integer',
        'disable' => 'boolean',
        'admission_date' => 'date',
        'is_ethnic_minority' => 'boolean',
    ];

    const A_POSITIVE = 1;
    const B_POSITIVE = 2;
    const O_POSITIVE = 3;
    const AB_POSITIVE = 4;
    const A_NEGATIVE = 5;
    const B_NEGATIVE = 6;
    const O_NEGATIVE = 7;
    const AB_NEGATIVE = 8;

    const BLOOD_GROUPS = [
        self::A_POSITIVE => 'A+',
        self::B_POSITIVE => 'B+',
        self::O_POSITIVE => 'O+',
        self::AB_POSITIVE => 'AB+',
        self::A_NEGATIVE => 'A-',
        self::B_NEGATIVE => 'B-',
        self::O_NEGATIVE => 'O-',
        self::AB_NEGATIVE => 'AB-',
    ];

    /**
     * Document scans a student record can hold: column => label. The files live on the private
     * "local" disk and are served by StudentController::document.
     */
    const DOCUMENTS = [
        'birth_certificate_file' => 'Birth certificate',
        'father_nid_file' => "Father's NID",
        'mother_nid_file' => "Mother's NID",
        'guardian_nid_file' => "Guardian's NID",
    ];

    const DOCUMENT_MAX_KB = 2048;

    const MALE = 1;
    const FEMALE = 2;

    const GENDERS = [
        self::MALE => 'Male',
        self::FEMALE => 'Female',
    ];

    const ISLAM = 1;
    const HINDU = 2;
    const CHRISTIAN = 3;
    const BUDDHIST = 4;
    const OTHERS = 5;

    const RELIGIONS = [
        self::ISLAM => 'Islam',
        self::HINDU => 'Hindu',
        self::CHRISTIAN => 'Christian',
        self::BUDDHIST => 'Buddhist',
        self::OTHERS => 'Others',
    ];

    /**
     * Rules for the birth registration number, already passed through BanglaDigits::toAscii:
     * optional, 17 digits and not used by another student. A number a student already had
     * before this rule existed is left alone while it is not changed (students:check-birth-reg lists those).
     */
    public static function birthRegistrationRules(?self $student = null, ?string $submitted = null): array
    {
        // Compared after the same clean-up, so a stored "1234-56" or Bangla digits still count as unchanged.
        if ($student && $submitted !== null && $submitted === \App\Support\BanglaDigits::toAscii($student->getOriginal('birth_certificate_number'))) {
            return ['nullable', 'string', 'max:255'];
        }

        return ['nullable', 'digits:17', \Illuminate\Validation\Rule::unique('students', 'birth_certificate_number')->ignore($student?->id)];
    }

    public static function birthRegistrationMessages(): array
    {
        return [
            'birth_certificate_number.digits' => __('Birth registration number must be 17 digits'),
            'birth_certificate_number.unique' => __('This birth registration number is already used by another student'),
        ];
    }

    public static function religionTokenFromId(?int $religion): string
    {
        return match ((int) $religion) {
            self::ISLAM => 'islam',
            self::HINDU => 'hindu',
            self::CHRISTIAN => 'christian',
            self::BUDDHIST => 'buddhist',
            self::OTHERS => 'other',
            default => 'other',
        };
    }

    public static function religionIdFromToken(?string $token): ?int
    {
        $normalized = strtolower(trim((string) $token));

        return match ($normalized) {
            'islam', 'muslim' => self::ISLAM,
            'hindu', 'hinduism' => self::HINDU,
            'christian', 'christianity' => self::CHRISTIAN,
            'buddhist', 'buddhism' => self::BUDDHIST,
            'other', 'others' => self::OTHERS,
            default => null,
        };
    }

    public function getGenderTextAttribute(): string
    {
        return self::GENDERS[$this->gender] ?? 'N/A';
    }

    public function getReligionTextAttribute(): string
    {
        return self::RELIGIONS[$this->religion] ?? 'N/A';
    }

    public function getReligionTokenAttribute(): string
    {
        return self::religionTokenFromId($this->religion);
    }

    public function getBloodGroupTextAttribute(): string
    {
        return self::BLOOD_GROUPS[$this->blood_group] ?? 'N/A';
    }

    public function fathersProfession()
    {
        return $this->belongsTo(Profession::class, 'fathers_profession_id');
    }

    public function mothersProfession()
    {
        return $this->belongsTo(Profession::class, 'mothers_profession_id');
    }

    public function guardianProfession()
    {
        return $this->belongsTo(Profession::class, 'guardian_profession_id');
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function presentDivision()
    {
        return $this->belongsTo(Division::class, 'present_division_id');
    }

    public function presentDistrict()
    {
        return $this->belongsTo(District::class, 'present_district_id');
    }

    public function presentPoliceStation()
    {
        return $this->belongsTo(PoliceStation::class, 'present_police_station_id');
    }

    public function presentPostOffice()
    {
        return $this->belongsTo(PostOffice::class, 'present_post_office_id');
    }

    public function permanentDivision()
    {
        return $this->belongsTo(Division::class, 'permanent_division_id');
    }

    public function permanentDistrict()
    {
        return $this->belongsTo(District::class, 'permanent_district_id');
    }

    public function permanentPoliceStation()
    {
        return $this->belongsTo(PoliceStation::class, 'permanent_police_station_id');
    }

    public function permanentPostOffice()
    {
        return $this->belongsTo(PostOffice::class, 'permanent_post_office_id');
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function policeStation()
    {
        return $this->belongsTo(PoliceStation::class);
    }

    public function postOffice()
    {
        return $this->belongsTo(PostOffice::class);
    }

    public function ethnicGroup()
    {
        return $this->belongsTo(EthnicGroup::class);
    }

    public function monthlyIncomeRange()
    {
        return $this->belongsTo(IncomeRange::class, 'monthly_income_range_id');
    }

    public function disabilityTypes()
    {
        return $this->belongsToMany(DisabilityType::class, 'student_disability_type')->withTimestamps();
    }

    public function academicInformations()
    {
        return $this->hasMany(StudentAcademicInformation::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function devices()
    {
        return $this->hasMany(StudentDevice::class);
    }

    public function latestAcademicInformation()
    {
        return $this->hasOne(StudentAcademicInformation::class)->latestOfMany('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function inventorySales()
    {
        return $this->hasMany(InventorySale::class);
    }

    public function fees()
    {
        return $this->hasMany(\App\Models\Fee::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->image && file_exists(public_path($this->image))) {
            return asset($this->image);
        }

        return $this->gender == self::FEMALE
            ? asset('assets/img/female-placeholder.png')
            : asset('assets/img/male-placeholder.png');
    }

    public function scholarships()
    {
        return $this->hasMany(Scholarship::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'student_subjects', 'student_id', 'subject_id')
            ->withPivot(['school_class_id', 'academic_session_id', 'is_optional', 'is_mandatory'])
            ->withTimestamps();
    }

    public function studentSubjects()
    {
        return $this->hasMany(StudentSubject::class);
    }

    /**
     * Generate the next student CID from the highest numeric CID in the database.
     */
    public static function generateNextCid()
    {
        $maxCid = (int) (self::query()
            ->whereNotNull('student_cid')
            ->where('student_cid', '!=', '')
            ->max(DB::raw('CAST(student_cid AS UNSIGNED)')) ?? 0);

        return str_pad((string) ($maxCid + 1), 4, '0', STR_PAD_LEFT);
    }
}
