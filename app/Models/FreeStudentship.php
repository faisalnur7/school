<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\DiscountCategory;

class FreeStudentship extends Model
{
    protected $fillable = [
        'student_id',
        'student_academic_information_id',
        'name',
        'type',
        'amount',
        'percentage',
        'academic_session_id',
        'fee_category_id',
        'discount_category_id',
        'attachment',
        'permitted_by',
        'status',
        'remarks',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'percentage' => 'decimal:2',
    ];

    const TYPE_FIXED = 'fixed';
    const TYPE_PERCENTAGE = 'percentage';

    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_EXPIRED = 'expired';

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function studentAcademicInformation()
    {
        return $this->belongsTo(StudentAcademicInformation::class);
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function feeCategory()
    {
        return $this->belongsTo(FeeCategory::class);
    }

    public function discountCategory()
    {
        return $this->belongsTo(DiscountCategory::class);
    }

    /**
     * Fee statuses depend on the student's waivers: recalculate them whenever one changes.
     */
    protected static function booted(): void
    {
        $sync = function (self $waiver) {
            $service = app(\App\Services\FeeWaiverService::class);
            $service->syncStatuses((int) $waiver->student_id, $waiver->academic_session_id ? (int) $waiver->academic_session_id : null);

            $before = (int) $waiver->getOriginal('student_id');
            if ($waiver->wasChanged('student_id') && $before && $before !== (int) $waiver->student_id) {
                $service->syncStatuses($before);
            }
        };

        static::saved($sync);
        static::deleted($sync);
    }

    public function calculateDiscount($feeAmount)
    {
        if ($this->type === self::TYPE_FIXED) {
            return min($this->amount, $feeAmount);
        }
        
        return ($feeAmount * $this->percentage) / 100;
    }
}
