<?php

namespace App\Services;

use App\Models\Fee;
use App\Models\FreeStudentship;
use App\Models\Scholarship;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * Works out what a student still has to pay on each fee after their active scholarships and
 * free studentships. Fee collection charges exactly this, so anything that shows or requests a
 * fee's due amount should use it instead of Fee::due_amount, which ignores both.
 */
class FeeWaiverService
{
    /**
     * @param  Collection<int, Fee>  $fees  fees of this student
     * @return Collection<int, object{scholarship: float, free_studentship: float, remaining: float, due: float}>
     *         keyed by fee id. remaining is amount − paid; due is remaining less the waivers.
     */
    public function forStudent(Student $student, Collection $fees): Collection
    {
        if ($fees->isEmpty()) {
            return collect();
        }

        $fees->loadMissing('feeSet.items');
        $student->loadMissing('academicInformations');
        $academic = $student->academicInformations->firstWhere('is_current', true)
            ?? $student->academicInformations->sortByDesc('id')->first();
        $sessionId = $academic?->academic_session_id;

        [$scholarshipsByCategory, $scholarshipsForAll] = $this->split(
            Scholarship::where('student_id', $student->id)
                ->where('status', 'active')
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->get()
        );
        [$freeStudentshipsByCategory, $freeStudentshipsForAll] = $this->split(
            FreeStudentship::where('student_id', $student->id)
                ->where('status', 'active')
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->get()
        );

        return $fees->mapWithKeys(function (Fee $fee) use ($scholarshipsByCategory, $scholarshipsForAll, $freeStudentshipsByCategory, $freeStudentshipsForAll) {
            $remaining = max(0, (float) $fee->amount - (float) $fee->paid_amount);
            $scholarship = 0.0;
            $freeStudentship = 0.0;

            // Category waivers apply to the category's full amount in the fee set.
            foreach ($fee->feeSet?->items ?? [] as $item) {
                if (isset($scholarshipsByCategory[$item->fee_category_id])) {
                    $scholarship += (float) $scholarshipsByCategory[$item->fee_category_id]->calculateDiscount($item->amount);
                }
                if (isset($freeStudentshipsByCategory[$item->fee_category_id])) {
                    $freeStudentship += (float) $freeStudentshipsByCategory[$item->fee_category_id]->calculateDiscount($item->amount);
                }
            }

            // Waivers for all categories apply to what is left of the fee.
            foreach ($scholarshipsForAll as $waiver) {
                $scholarship += (float) $waiver->calculateDiscount($remaining - $scholarship - $freeStudentship);
            }
            foreach ($freeStudentshipsForAll as $waiver) {
                $freeStudentship += (float) $waiver->calculateDiscount($remaining - $scholarship - $freeStudentship);
            }

            return [$fee->id => (object) [
                'scholarship' => round($scholarship, 2),
                'free_studentship' => round($freeStudentship, 2),
                'remaining' => round($remaining, 2),
                'due' => round(max(0, $remaining - $scholarship - $freeStudentship), 2),
            ]];
        });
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
