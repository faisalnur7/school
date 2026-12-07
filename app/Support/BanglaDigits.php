<?php

namespace App\Support;

class BanglaDigits
{
    private const MAP = ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'];

    /** Bangla digits as ASCII, without spaces or dashes; blank becomes null. Used for number-only IDs. */
    public static function toAscii(?string $value): ?string
    {
        $value = preg_replace('/[\s\-]+/u', '', strtr((string) $value, self::MAP));

        return $value === '' ? null : $value;
    }
}
