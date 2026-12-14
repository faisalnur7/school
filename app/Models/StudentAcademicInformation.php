<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StudentAcademicInformation extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'academic_session_id',
        'school_class_id',
        'section_id',
        'group_id',
        'roll',
        'academic_status',
        'promotion_status',
        'is_current',
        'previous_academic_information_id',
        'checkout_date',
        'notes',
        'is_repeater',
    ];

    protected $casts = [
        'student_id'          => 'integer',
        'academic_session_id' => 'integer',
        'school_class_id'     => 'integer',
        'section_id'          => 'integer',
        'group_id'            => 'integer',
        'is_current'          => 'boolean',
        'checkout_date'       => 'date',
        'is_repeater'         => 'boolean',
    ];

    const ACADEMIC_STATUSES = ['active', 'graduated', 'withdrawn', 'transferred', 'expelled', 'dropout'];
    /** Statuses a checkout leaves an enrolment in. */
    const CHECKOUT_STATUSES = ['transferred', 'graduated', 'withdrawn', 'expelled', 'dropout'];
    /** Students who left without finishing; graduates are not counted as leavers. */
    const LEFT_STATUSES = ['transferred', 'withdrawn', 'expelled', 'dropout'];
    /** transfer_in: joined from another school with a transfer certificate. */
    const PROMOTION_STATUSES = ['promoted', 'retained', 'new_admission', 'transfer_in'];
    const PROMOTION_STATUS_LABELS = [
        'promoted' => 'Promoted',
        'retained' => 'Retained',
        'new_admission' => 'New admission',
        'transfer_in' => 'Transferred in',
    ];
    /** How a student joins when added directly (not by promotion). */
    const JOINING_STATUSES = ['new_admission', 'transfer_in'];

    /**
     * Whether a new enrolment should start ticked as a repeater: the student was retained,
     * or their previous enrolment (the linked one, else the one in the session before) was in the same class.
     */
    public static function suggestRepeater(int $studentId, int $sessionId, int $classId, ?int $previousId = null, ?string $promotionStatus = null): bool
    {
        if ($promotionStatus === 'retained') {
            return true;
        }

        $previous = $previousId ? static::find($previousId) : null;
        if (! $previous) {
            $previousSession = AcademicSession::find($sessionId)?->previous();
            $previous = $previousSession
                ? static::where('student_id', $studentId)->where('academic_session_id', $previousSession->id)->latest('id')->first()
                : null;
        }

        return $previous !== null && (int) $previous->school_class_id === $classId;
    }

    /* =========================
     | Relationships
     ========================= */

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function statusLogs()
    {
        return $this->hasMany(StudentStatusLog::class);
    }

    public function previousRecord()
    {
        return $this->belongsTo(StudentAcademicInformation::class, 'previous_academic_information_id');
    }

    public function nextRecords()
    {
        return $this->hasMany(StudentAcademicInformation::class, 'previous_academic_information_id');
    }

    /**
     * The student list's label for this enrolment: 'Checked out' only for students who left,
     * 'Promoted' or 'Retained' for a year that has been followed by the next one.
     */
    public function listStatus(Student $student): ?string
    {
        if (! $student->status || ($this->academic_status && $this->academic_status !== 'active')) {
            return 'Checked out';
        }

        if ($this->is_current !== false) {
            return null;
        }

        return match ($this->nextRecords->sortByDesc('id')->first()?->promotion_status) {
            'promoted' => 'Promoted',
            'retained' => 'Retained',
            default => null,
        };
    }

    /**
     * Get the next available roll number for a given academic session, class, section, and group.
     * Roll is calculated as: count of existing records + 1.
     */
    public static function getNextRoll($academicSessionId, $schoolClassId, $sectionId, $groupId = null)
    {
        $query = self::where('academic_session_id', $academicSessionId)
                      ->where('school_class_id', $schoolClassId)
                      ->where('section_id', $sectionId);

        if ($groupId) {
            $query->where('group_id', $groupId);
        }

        $count = $query->count();

        return $count + 1;
    }
}
