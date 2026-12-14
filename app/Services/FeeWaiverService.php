<?php

namespace App\Services;

use App\Models\Fee;
use App\Models\FreeStudentship;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\StudentAcademicInformation;
use Illuminate\Support\Collection;

/**
 * Works out what a student still has to pay on each fee after their active scholarships and
 * free studentships. Fee collection charges exactly this, so anything that shows or requests a
 * fee's due amount should use it. Fee::due_amount ignores both unless apply() has been called.
 */
class FeeWaiverService
{
    /**
     * @param  Collection<int, Fee>  $fees  fees of this student
     * @return Collection<int, object> keyed by fee id; see forFees()
     */
    public function forStudent(Student $student, Collection $fees): Collection
    {
        return $this->forFees($fees);
    }

    /**
     * Work out the waivers and attach them to the fees, so $fee->due_amount and
     * $fee->waiver_amount include them.
     *
     * @param  Collection<int, Fee>  $fees
     * @return Collection<int, object> keyed by fee id; see forFees()
     */
    public function apply(Collection $fees): Collection
    {
        $waivers = $this->forFees($fees);
        foreach ($fees as $fee) {
            $fee->setWaiver($waivers[$fee->id] ?? null);
        }

        return $waivers;
    }

    /**
     * @param  Collection<int, Fee>  $fees  fees of one or more students
     * @return Collection<int, object{scholarship: float, free_studentship: float, remaining: float, due: float, categories: array}>
     *         keyed by fee id. remaining is amount − paid; due is remaining less the waivers.
     *         categories maps each fee category id in the fee set to
     *         ['amount' => its amount, 'waiver' => the scholarship + free studentship on it].
     */
    public function forFees(Collection $fees): Collection
    {
        if ($fees->isEmpty()) {
            return collect();
        }

        $fees = $fees instanceof \Illuminate\Database\Eloquent\Collection ? $fees : new \Illuminate\Database\Eloquent\Collection($fees->all());
        $fees->loadMissing('feeSet.items');
        $studentIds = $fees->pluck('student_id')->unique()->values()->all();

        // Each student's current session: used for fees whose fee set has no session.
        $sessionByStudent = StudentAcademicInformation::whereIn('student_id', $studentIds)
            ->get(['id', 'student_id', 'academic_session_id', 'is_current'])
            ->groupBy('student_id')
            ->map(fn ($rows) => ($rows->firstWhere('is_current', true) ?? $rows->sortByDesc('id')->first())?->academic_session_id);

        $scholarships = Scholarship::whereIn('student_id', $studentIds)->where('status', 'active')->get()->groupBy('student_id');
        $freeStudentships = FreeStudentship::whereIn('student_id', $studentIds)->where('status', 'active')->get()->groupBy('student_id');

        // A fee gets the waivers of its own session (its fee set's), so a fee carried over from
        // an earlier year is not reduced by this year's scholarship.
        $waiversFor = [];
        $waiversForFee = function (Fee $fee) use (&$waiversFor, $sessionByStudent, $scholarships, $freeStudentships) {
            $sessionId = $fee->feeSet?->academic_session_id ?? ($sessionByStudent[$fee->student_id] ?? null);
            $key = $fee->student_id . ':' . ($sessionId ?? '');
            if (! isset($waiversFor[$key])) {
                $inSession = fn ($rows) => ($rows ?? collect())
                    ->when($sessionId, fn ($c) => $c->where('academic_session_id', $sessionId))
                    ->values();
                $waiversFor[$key] = [
                    $this->split($inSession($scholarships[$fee->student_id] ?? null)),
                    $this->split($inSession($freeStudentships[$fee->student_id] ?? null)),
                ];
            }

            return $waiversFor[$key];
        };

        return $fees->mapWithKeys(function (Fee $fee) use ($waiversForFee) {
            [[$scholarshipsByCategory, $scholarshipsForAll], [$freeStudentshipsByCategory, $freeStudentshipsForAll]] = $waiversForFee($fee);

            $remaining = max(0, (float) $fee->amount - (float) $fee->paid_amount);
            $scholarship = 0.0;
            $freeStudentship = 0.0;
            $categories = [];

            // Category waivers apply to the category's full amount in the fee set.
            foreach ($fee->feeSet?->items ?? [] as $item) {
                $categoryWaiver = 0.0;
                if (isset($scholarshipsByCategory[$item->fee_category_id])) {
                    $discount = (float) $scholarshipsByCategory[$item->fee_category_id]->calculateDiscount($item->amount);
                    $scholarship += $discount;
                    $categoryWaiver += $discount;
                }
                if (isset($freeStudentshipsByCategory[$item->fee_category_id])) {
                    $discount = (float) $freeStudentshipsByCategory[$item->fee_category_id]->calculateDiscount($item->amount);
                    $freeStudentship += $discount;
                    $categoryWaiver += $discount;
                }
                $categories[$item->fee_category_id] = [
                    'amount' => (float) $item->amount + (float) ($categories[$item->fee_category_id]['amount'] ?? 0),
                    'waiver' => $categoryWaiver + (float) ($categories[$item->fee_category_id]['waiver'] ?? 0),
                ];
            }

            // Waivers for all categories apply to the fee after the category waivers. They are
            // worked out on the whole fee, not on what is left of it, so a part payment does not
            // change them.
            $base = (float) $fee->amount - (float) $fee->scholarship_discount;
            $forAll = 0.0;
            foreach ($scholarshipsForAll as $waiver) {
                $discount = (float) $waiver->calculateDiscount($base - $scholarship - $freeStudentship);
                $scholarship += $discount;
                $forAll += $discount;
            }
            foreach ($freeStudentshipsForAll as $waiver) {
                $discount = (float) $waiver->calculateDiscount($base - $scholarship - $freeStudentship);
                $freeStudentship += $discount;
                $forAll += $discount;
            }

            // Spread those over the categories by amount.
            $setTotal = array_sum(array_column($categories, 'amount'));
            if ($forAll > 0 && $setTotal > 0) {
                foreach ($categories as $categoryId => $category) {
                    $categories[$categoryId]['waiver'] += $forAll * $category['amount'] / $setTotal;
                }
            }

            return [$fee->id => (object) [
                'scholarship' => round($scholarship, 2),
                'free_studentship' => round($freeStudentship, 2),
                'remaining' => round($remaining, 2),
                'due' => round(max(0, $remaining - $scholarship - $freeStudentship), 2),
                'categories' => $categories,
            ]];
        });
    }

    /**
     * Bring a student's fee statuses in line with their scholarships and free studentships,
     * after one is added, changed, switched off or deleted:
     * - a fee whose payments plus waivers cover it becomes paid;
     * - a paid fee that a removed waiver leaves short becomes partial (or pending if nothing
     *   was paid), unless a cart discount was given on it, which is not stored per fee;
     * - otherwise pending / partial follow whether anything was paid.
     *
     * @return int how many fees changed
     */
    public function syncStatuses(int $studentId, ?int $sessionId = null): int
    {
        $fees = Fee::with('feeSet.items')
            ->where('student_id', $studentId)
            ->when($sessionId, fn ($q) => $q->whereHas('feeSet', fn ($set) => $set->where('academic_session_id', $sessionId)))
            ->get();
        if ($fees->isEmpty()) {
            return 0;
        }

        $waivers = $this->forFees($fees);
        $discounted = \App\Models\PaymentItem::query()
            ->join('payments', 'payments.id', '=', 'payment_items.payment_id')
            ->whereIn('payment_items.fee_id', $fees->pluck('id')->all())
            ->where('payments.discount_amount', '>', 0)
            ->pluck('payment_items.fee_id')
            ->flip();

        $changed = 0;
        foreach ($fees as $fee) {
            $waiver = $waivers[$fee->id];
            $paid = (float) $fee->paid_amount;
            $waived = $waiver->scholarship + $waiver->free_studentship;

            if ($waiver->due <= 0 && ($paid > 0 || $waived > 0)) {
                $status = 'paid';
            } elseif ($fee->status === 'paid' && isset($discounted[$fee->id])) {
                continue;
            } else {
                $status = $paid > 0 ? 'partial' : 'pending';
            }

            if ($status !== $fee->status) {
                Fee::whereKey($fee->id)->auditedUpdate(['status' => $status]);
                $changed++;
            }
        }

        return $changed;
    }

    /**
     * Split a fee over its fee-set items after waivers, for reports that show fees by category.
     * Each line is ['item' => FeeSetItem, 'net' => its charge after waivers,
     * 'paid_share' => the part of the fee's payments that belongs to it]. Payments are spread
     * in proportion to the charges after waivers, so a fully paid fee leaves no line due.
     *
     * @param  object|null  $waiver  this fee's entry from forFees()
     */
    public function lines(Fee $fee, ?object $waiver): array
    {
        $items = $fee->feeSet?->items ?? collect();
        $setTotal = (float) $items->sum('amount');
        if ($setTotal <= 0) {
            return [];
        }

        $base = (float) $fee->amount - (float) $fee->scholarship_discount;
        $lines = [];
        foreach ($items as $item) {
            $category = $waiver->categories[$item->fee_category_id] ?? null;
            $itemWaiver = $category && $category['amount'] > 0
                ? $category['waiver'] * (float) $item->amount / $category['amount']
                : 0.0;
            $lines[] = ['item' => $item, 'net' => max(0, $base * (float) $item->amount / $setTotal - $itemWaiver)];
        }

        $netTotal = array_sum(array_column($lines, 'net'));
        foreach ($lines as $i => $line) {
            $lines[$i]['paid_share'] = $netTotal > 0
                ? $line['net'] / $netTotal
                : (float) $line['item']->amount / $setTotal;
        }

        return $lines;
    }

    private function split(Collection $waivers): array
    {
        $byCategory = [];
        $forAll = [];
        foreach ($waivers as $waiver) {
            if ($waiver->fee_category_id === null) {
                $forAll[] = $waiver;
            } else {
                $byCategory[$waiver->fee_category_id] = $waiver;
            }
        }

        return [$byCategory, $forAll];
    }
}
