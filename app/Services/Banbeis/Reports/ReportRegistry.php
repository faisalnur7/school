<?php

namespace App\Services\Banbeis\Reports;

/** The 11 BANBEIS student reports, by number. */
class ReportRegistry
{
    public const REPORTS = [
        1 => Report01ByClass::class,
        2 => Report02ByShiftSection::class,
        3 => Report03ByGroup::class,
        4 => Report04ByReligion::class,
        5 => Report05ByEthnicity::class,
        6 => Report06ByAge::class,
        7 => Report07Disabilities::class,
        8 => Report08Repeaters::class,
        9 => Report09PreviousYearLeavers::class,
        10 => Report10Stipends::class,
        11 => Report11PublicExams::class,
    ];

    /** @return array<int, BanbeisReport> */
    public static function all(): array
    {
        return array_map(fn (string $class) => app($class), self::REPORTS);
    }

    public static function get(int $number): BanbeisReport
    {
        abort_unless(isset(self::REPORTS[$number]), 404);

        return app(self::REPORTS[$number]);
    }
}
