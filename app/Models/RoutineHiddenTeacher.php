<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A teacher left out of the teacherwise routine playground.
 */
class RoutineHiddenTeacher extends Model
{
    protected $fillable = ['teacher_id'];

    protected $casts = ['teacher_id' => 'integer'];
}
