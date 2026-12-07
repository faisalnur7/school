<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A checkout or restore of one enrolment, kept for history and the Student Strength Report. */
class StudentStatusLog extends Model
{
    public const ACTION_CHECKOUT = 'checkout';
    public const ACTION_RESTORE = 'restore';

    protected $fillable = [
        'student_id',
        'student_academic_information_id',
        'action',
        'status',
        'effective_date',
        'last_attended_date',
        'reason',
        'fee_ids',
        'user_id',
        'dropout_reason_id',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'last_attended_date' => 'date',
        'fee_ids' => 'array',
        'dropout_reason_id' => 'integer',
    ];

    public function dropoutReason()
    {
        return $this->belongsTo(DropoutReason::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicInformation()
    {
        return $this->belongsTo(StudentAcademicInformation::class, 'student_academic_information_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
