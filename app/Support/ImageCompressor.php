<?php

namespace App\Support;

/**
 * Makes an uploaded photo smaller by re-encoding it as a JPEG with GD, which shared hosting has.
 *
 * The file is rewritten in place (usually the upload's temporary file, before validation), so the
 * size and dimension rules check what is stored. Anything GD cannot read, or that would not fit in
 * memory, is left as it is for validation to judge.
 */
class ImageCompressor
{
    /** Tried for each size in turn: the largest, sharpest copy that fits wins. */
    private const QUALITIES = [85, 72, 60];

    /** Each smaller size tried, as a share of the first. */
    private const SCALES = [1, 0.8, 0.65, 0.5];

    /** A copy that is not at least this much smaller is not worth the loss of re-encoding. */
    private const MIN_SAVING = 0.9;

    /**
     * @param  string  $path      absolute path of the image; overwritten with a JPEG when that is worth it
     * @param  int     $maxSide   the longest side, in px, the stored image may have
     * @param  int     $maxBytes  the stored size to get under, trying smaller sizes and qualities in turn
     * @param  int[]   $types     IMAGETYPE_* constants this field accepts; other files are left alone
     * @return bool whether the file was rewritten
     */
    public static function shrink(string $path, int $maxSide, int $maxBytes, array $types = [IMAGETYPE_JPEG, IMAGETYPE_PNG]): bool
    {
        if (!extension_loaded('gd') || !is_file($path) || !is_writable($path)) {
            return false;
        }

        $info = @getimagesize($path);
        $type = $info[2] ?? null;
        if (!$info || !in_array($type, $types, true) || $info[0] < 1 || $info[1] < 1) {
            return false;
        }
        if (!self::fitsInMemory($info[0], $info[1], min($maxSide, max($info[0], $info[1])))) {
            return false;
        }

        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
        if (!$source) {
            return false;
        }

        $rotated = $type === IMAGETYPE_JPEG && self::applyOrientation($source, $path);
        $width = imagesx($source);
        $height = imagesy($source);
        $firstSide = min($maxSide, max($width, $height));
        $resized = $firstSide < max($width, $height);

        $bytes = null;
        foreach (self::SCALES as $scale) {
            $canvas = self::resample($source, $width, $height, (int) round($firstSide * $scale));
            foreach (self::QUALITIES as $quality) {
                ob_start();
                imagejpeg($canvas, null, $quality);
                $encoded = ob_get_clean();
                if (strlen($encoded) <= $maxBytes) {
                    $bytes = $encoded;
                    break 2;
                }
            }
        }
        // PHP 8 frees a GD image once nothing refers to it.
        unset($canvas, $source);

        $originalSize = filesize($path);
        // No copy fits: keep the original, and let validation say it is too large.
        if ($bytes === null) {
            return false;
        }
        // A photo that was already small is kept as it is, unless it had to be turned or scaled down.
        if (!$rotated && !$resized && strlen($bytes) > $originalSize * self::MIN_SAVING) {
            return false;
        }

        if (file_put_contents($path, $bytes) !== strlen($bytes)) {
            return false;
        }
        clearstatcache(true, $path);

        return true;
    }

    /**
     * A copy whose longest side is $side px, on white: JPEG has no transparency, and see-through parts would turn black.
     */
    private static function resample(\GdImage $source, int $width, int $height, int $side): \GdImage
    {
        $scale = min(1, $side / max($width, $height));
        $targetW = max(1, (int) round($width * $scale));
        $targetH = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $width, $height);
        imageinterlace($canvas, true);

        return $canvas;
    }

    /**
     * Phones save photos sideways with an EXIF note saying how to turn them; JPEG re-encoding drops the note, so turn the pixels.
     */
    private static function applyOrientation(\GdImage &$image, string $path): bool
    {
        if (!function_exists('exif_read_data')) {
            return false;
        }
        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        if ($orientation < 2 || $orientation > 8) {
            return false;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        // imagerotate() turns counter-clockwise.
        $angle = match ($orientation) {
            3 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };
        if ($angle) {
            $turned = imagerotate($image, $angle, 0);
            if ($turned) {
                $image = $turned;
            }
        }

        return true;
    }

    /**
     * Running out of memory is a fatal error that cannot be caught, so decline images too large for memory_limit.
     */
    private static function fitsInMemory(int $width, int $height, int $side): bool
    {
        $limit = self::bytes((string) ini_get('memory_limit'));
        if ($limit <= 0) {
            return true;
        }
        // GD keeps 4 bytes a pixel for a truecolor image; the decoder and a turned copy need about as much again.
        $needed = $width * $height * 4 * 2 + $side * $side * 4 + 8 * 1024 * 1024;

        return memory_get_usage() + $needed < $limit;
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
