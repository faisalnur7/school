<?php

namespace App\Support\Banbeis;

/** Numbers for the BANBEIS pages: grouped, and in Bangla digits when the UI is Bangla. */
class Num
{
    private const DIGITS = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];

    public static function format(int|float|null $value, int $decimals = 0): string
    {
        if ($value === null) {
            return '—';
        }

        return self::digits(number_format($value, $decimals));
    }

    /** Any text with its digits in Bangla when the UI is Bangla. */
    public static function digits(string $text, ?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'bn' ? strtr($text, self::DIGITS) : $text;
    }

    public static function bangla(string $text): string
    {
        return strtr($text, self::DIGITS);
    }
}
