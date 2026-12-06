<?php

namespace App\Support\Banbeis;

use Carbon\CarbonInterface;

class Age
{
    /** Whole years from the date of birth to the given date (a birthday on that date counts). */
    public static function completedYears(CarbonInterface $dateOfBirth, CarbonInterface $on): int
    {
        return (int) floor($dateOfBirth->copy()->startOfDay()->diffInYears($on->copy()->startOfDay(), false));
    }
}
