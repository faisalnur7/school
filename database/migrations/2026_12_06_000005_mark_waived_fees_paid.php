<?php

use App\Models\Fee;
use App\Services\FeeWaiverService;
use Illuminate\Database\Migrations\Migration;

/**
 * Some fees were paid at the reduced amount before the student's scholarship or free
 * studentship was entered (e.g. September tuition paid at 1,000 when the free studentship
 * was added in October). They stayed "partial" although nothing is left to pay. Mark every
 * fee whose payments plus waivers now cover it as paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Fee::query()
            ->whereIn('status', ['pending', 'partial'])
            ->where('paid_amount', '>', 0)
            ->with('feeSet.items')
            ->chunkById(500, function ($fees) {
                $waivers = app(FeeWaiverService::class)->forFees($fees);

                foreach ($fees as $fee) {
                    $waiver = $waivers[$fee->id] ?? null;
                    $waived = (float) ($waiver->scholarship ?? 0) + (float) ($waiver->free_studentship ?? 0);
                    if ($waived > 0 && ($waiver->due ?? 1) <= 0) {
                        Fee::whereKey($fee->id)->update(['status' => 'paid']);
                    }
                }
            });
    }

    public function down(): void
    {
        // Data fix; not reversed.
    }
};
