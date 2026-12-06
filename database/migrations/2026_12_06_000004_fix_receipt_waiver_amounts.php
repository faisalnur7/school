<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fee collection used to (1) store scholarship + free studentship together in
 * payments.scholarship_amount and (2) record a fee's full waiver again on every instalment.
 * Receipts then showed free studentship as scholarship and took the waiver off more than once.
 *
 * This keeps each fee's waiver on its first payment item only, and leaves only the scholarship
 * in payments.scholarship_amount. Payments without a per-item breakdown (from before
 * payment_items had the waiver columns) are left as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $items = DB::table('payment_items')
                ->join('payments', 'payments.id', '=', 'payment_items.payment_id')
                ->where(fn ($q) => $q->where('payment_items.scholarship_amount', '>', 0)
                    ->orWhere('payment_items.free_studentship_amount', '>', 0))
                ->orderBy('payment_items.fee_id')
                ->orderBy('payments.payment_date')
                ->orderBy('payments.id')
                ->orderBy('payment_items.id')
                ->get([
                    'payment_items.id',
                    'payment_items.fee_id',
                    'payment_items.payment_id',
                    'payment_items.scholarship_amount',
                    'payment_items.free_studentship_amount',
                ]);

            $paymentIds = $items->pluck('payment_id')->unique()->values();

            foreach ($items->groupBy('fee_id') as $feeItems) {
                $scholarshipSoFar = 0.0;
                $freeStudentshipSoFar = 0.0;

                foreach ($feeItems as $item) {
                    $scholarship = round(max(0, (float) $item->scholarship_amount - $scholarshipSoFar), 2);
                    $freeStudentship = round(max(0, (float) $item->free_studentship_amount - $freeStudentshipSoFar), 2);
                    $scholarshipSoFar += $scholarship;
                    $freeStudentshipSoFar += $freeStudentship;

                    if ($scholarship != (float) $item->scholarship_amount || $freeStudentship != (float) $item->free_studentship_amount) {
                        DB::table('payment_items')->where('id', $item->id)->update([
                            'scholarship_amount' => $scholarship,
                            'free_studentship_amount' => $freeStudentship,
                        ]);
                    }
                }
            }

            foreach ($paymentIds->chunk(500) as $chunk) {
                $scholarshipByPayment = DB::table('payment_items')
                    ->whereIn('payment_id', $chunk->all())
                    ->groupBy('payment_id')
                    ->selectRaw('payment_id, SUM(scholarship_amount) as scholarship')
                    ->pluck('scholarship', 'payment_id');

                foreach ($chunk as $paymentId) {
                    DB::table('payments')->where('id', $paymentId)->update([
                        'scholarship_amount' => round((float) ($scholarshipByPayment[$paymentId] ?? 0), 2),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Data fix; the old amounts were wrong and are not restored.
    }
};
