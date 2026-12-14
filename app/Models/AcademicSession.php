<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_bn',
        'name_en',
        'status',
    ];

    /**
     * The school's current session: the one named after this year, else the newest active one,
     * else the newest. Several sessions can be active at once (next year's set up early), so
     * the status flag alone can't say which is current.
     */
    public static function current(): ?self
    {
        $sessions = static::orderByDesc('id')->get();

        return $sessions->first(fn (self $session) => $session->year() === (int) now()->year)
            ?? $sessions->firstWhere('status', 1)
            ?? $sessions->first();
    }

    /** The session whose year is one before this one ("2026" before "2027"), if it exists. */
    public function previous(): ?self
    {
        $year = $this->year() - 1;

        return static::whereKeyNot($this->id)->get()->first(fn (self $session) => $session->year() === $year);
    }

    /**
     * The calendar year the session starts in, read from its name
     * ("2027" → 2027, "2026-27" → 2026). Falls back to the current year.
     */
    public function year(): int
    {
        return preg_match('/\b(20\d{2})\b/', (string) $this->name_en, $matches)
            ? (int) $matches[1]
            : now()->year;
    }

    /** The year to date a session's fees in; this year when there is no session. */
    public static function yearFor(mixed $sessionId): int
    {
        return static::find($sessionId)?->year() ?? now()->year;
    }

    public function teachers()
    {
        return $this->belongsToMany(Employee::class, 'employee_academic_session')
            ->where('employee_type', 'teacher')
            ->withTimestamps();
    }
}
