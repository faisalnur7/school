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

    private const MONTHS_BN = [
        1 => 'জানুয়ারি', 2 => 'ফেব্রুয়ারি', 3 => 'মার্চ', 4 => 'এপ্রিল', 5 => 'মে', 6 => 'জুন',
        7 => 'জুলাই', 8 => 'আগস্ট', 9 => 'সেপ্টেম্বর', 10 => 'অক্টোবর', 11 => 'নভেম্বর', 12 => 'ডিসেম্বর',
    ];

    /** "15 Sep 2026", or "১৫ সেপ্টেম্বর ২০২৬" when the UI is Bangla. */
    public static function date(?\Carbon\CarbonInterface $date): string
    {
        if (! $date) {
            return '—';
        }
        if (app()->getLocale() !== 'bn') {
            return $date->format('d M Y');
        }

        return self::bangla($date->format('d')) . ' ' . self::MONTHS_BN[$date->month] . ' ' . self::bangla($date->format('Y'));
    }

    public static function bangla(string $text): string
    {
        return strtr($text, self::DIGITS);
    }
}
