<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * The size limit for every uploaded image. Fields that take only images use 'max:' . MaxImageSize::KB;
 * fields that also take PDFs or other documents use this rule, so that only their images are held to it.
 */
class MaxImageSize implements ValidationRule
{
    public const KB = 400;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value instanceof UploadedFile && str_starts_with((string) $value->getMimeType(), 'image/') && $value->getSize() > self::KB * 1024) {
            $fail(__('Images must be :size KB or smaller.', ['size' => self::KB]));
        }
    }
}
