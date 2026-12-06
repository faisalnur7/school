<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * BANBEIS survey settings for one session: students are counted as they stood on
 * the reference date, and ages are taken on the age reference date.
 */
class BanbeisSurvey extends Model
{
    protected $fillable = ['academic_session_id', 'reference_date', 'age_reference_date', 'notes'];

    protected $casts = [
        'academic_session_id' => 'integer',
        'reference_date' => 'date',
        'age_reference_date' => 'date',
    ];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public static function forSession(AcademicSession $session): ?self
    {
        return static::where('academic_session_id', $session->id)->first();
    }

    /** 15 September and 1 January of the session year. */
    public static function defaultsFor(AcademicSession $session): array
    {
        $year = $session->year();

        return ['reference_date' => "{$year}-09-15", 'age_reference_date' => "{$year}-01-01"];
    }
}
