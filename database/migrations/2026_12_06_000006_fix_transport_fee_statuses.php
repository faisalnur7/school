<?php

use App\Models\Fee;
use App\Services\FeeWaiverService;
use Illuminate\Database\Migrations\Migration;

/**
 * Saving a student's transport assignment used to set all twelve monthly transport fees back
 * to "pending", including months already paid (439 fees when this was written). Recalculate
 * the statuses of every student who has a "pending" fee with money taken against it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $service = app(FeeWaiverService::class);

        Fee::query()
            ->where('status', 'pending')
            ->where('paid_amount', '>', 0)
            ->distinct()
            ->pluck('student_id')
            ->each(fn ($studentId) => $service->syncStatuses((int) $studentId));
    }

    public function down(): void
    {
        // Data fix; not reversed.
    }
};
