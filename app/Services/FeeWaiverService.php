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

        // Each student's current session, as fee collection picks it.
        $sessionByStudent = StudentAcademicInformation::whereIn('student_id', $studentIds)
            ->get(['id', 'student_id', 'academic_session_id', 'is_current'])
            ->groupBy('student_id')
            ->map(fn ($rows) => ($rows->firstWhere('is_current', true) ?? $rows->sortByDesc('id')->first())?->academic_session_id);

        $scholarships = Scholarship::whereIn('student_id', $studentIds)->where('status', 'active')->get()->groupBy('student_id');
        $freeStudentships = FreeStudentship::whereIn('student_id', $studentIds)->where('status', 'active')->get()->groupBy('student_id');

        $waiversByStudent = [];
        foreach ($studentIds as $studentId) {
            $sessionId = $sessionByStudent[$studentId] ?? null;
            $inSession = fn ($rows) => ($rows ?? collect())
                ->when($sessionId, fn ($c) => $c->where('academic_session_id', $sessionId))
                ->values();
            $waiversByStudent[$studentId] = [
                $this->split($inSession($scholarships[$studentId] ?? null)),
                $this->split($inSession($freeStudentships[$studentId] ?? null)),
            ];
        }

        return $fees->mapWithKeys(function (Fee $fee) use ($waiversByStudent) {
            [[$scholarshipsByCategory, $scholarshipsForAll], [$freeStudentshipsByCategory, $freeStudentshipsForAll]] = $waiversByStudent[$fee->student_id];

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

            // Waivers for all categories apply to what is left of the fee.
            $forAll = 0.0;
            foreach ($scholarshipsForAll as $waiver) {
                $discount = (float) $waiver->calculateDiscount($remaining - $scholarship - $freeStudentship);
                $scholarship += $discount;
                $forAll += $discount;
            }
            foreach ($freeStudentshipsForAll as $waiver) {
                $discount = (float) $waiver->calculateDiscount($remaining - $scholarship - $freeStudentship);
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
