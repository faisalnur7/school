<?php

namespace App\Support;

use App\Models\DisabilityType;
use App\Models\DropoutReason;
use App\Models\EthnicGroup;
use App\Models\IncomeRange;
use App\Models\Shift;
use App\Models\StipendProgramme;
use App\Models\Version;

/** The admin-editable lists shown on the Student Lists page, keyed by URL slug. */
class LookupLists
{
    private const LISTS = [
        'ethnic-groups' => ['model' => EthnicGroup::class, 'title' => 'Ethnic Groups'],
        'disability-types' => ['model' => DisabilityType::class, 'title' => 'Disability Types'],
        'shifts' => ['model' => Shift::class, 'title' => 'Shifts'],
        'versions' => ['model' => Version::class, 'title' => 'Versions'],
        'stipend-programmes' => ['model' => StipendProgramme::class, 'title' => 'Stipend Programmes'],
        'dropout-reasons' => ['model' => DropoutReason::class, 'title' => 'Dropout Reasons'],
        'income-ranges' => ['model' => IncomeRange::class, 'title' => 'Monthly Income Ranges'],
    ];

    public const DEFAULT = 'ethnic-groups';

    public static function all(): array
    {
        return self::LISTS;
    }

    /** @return class-string<\App\Models\LookupModel> */
    public static function model(string $slug): string
    {
        abort_unless(isset(self::LISTS[$slug]), 404);

        return self::LISTS[$slug]['model'];
    }

    public static function title(string $slug): string
    {
        return self::LISTS[$slug]['title'] ?? $slug;
    }
}
