<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $fillable = [
        'school_class_id',
        'name_en',
        'name_bn',
        'shift_id',
        'version_id',
    ];

    protected $casts = [
        'shift_id' => 'integer',
        'version_id' => 'integer',
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function version()
    {
        return $this->belongsTo(Version::class);
    }

    /** "Morning · Bangla", or null when neither is set. */
    public function shiftVersionLabel(): ?string
    {
        return collect([$this->shift?->label(), $this->version?->label()])->filter()->implode(' · ') ?: null;
    }
}
