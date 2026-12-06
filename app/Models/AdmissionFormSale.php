<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An admission form sold at the office counter. Online applications pay through
 * AdmissionPayment instead; the Student Strength Report counts both.
 */
class AdmissionFormSale extends Model
{
    protected $fillable = [
        'academic_session_id',
        'admission_exam_id',
        'school_class_id',
        'sequence',
        'form_number',
        'buyer_name',
        'buyer_phone',
        'gross_amount',
        'discount_amount',
        'amount',
        'income_id',
        'sold_by',
        'sold_at',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'gross_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'amount' => 'decimal:2',
        'sold_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function exam()
    {
        return $this->belongsTo(AdmissionExam::class, 'admission_exam_id');
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function income()
    {
        return $this->belongsTo(Income::class)->withTrashed();
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'sold_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('cancelled_at');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public static function formNumber(AcademicSession $session, int $sequence): string
    {
        return sprintf('FS-%02d-%04d', $session->year() % 100, $sequence);
    }
}
