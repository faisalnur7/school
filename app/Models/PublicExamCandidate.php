<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A student registered for (and maybe sitting) a public exam in a session. */
class PublicExamCandidate extends Model
{
    /** Exams in display order; JSC and JDC have no groups. */
    public const EXAMS = ['JSC', 'JDC', 'SSC', 'Dakhil'];
    public const GROUPLESS_EXAMS = ['JSC', 'JDC'];
    public const RESULT_STATUSES = ['passed', 'failed', 'absent'];

    protected $fillable = [
        'student_id', 'academic_session_id', 'exam', 'group_id', 'registration_no', 'exam_roll',
        'is_registered', 'has_appeared', 'result_status', 'gpa',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'academic_session_id' => 'integer',
        'group_id' => 'integer',
        'is_registered' => 'boolean',
        'has_appeared' => 'boolean',
        'gpa' => 'decimal:2',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }
}
