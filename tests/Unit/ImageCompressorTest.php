<?php

namespace Tests\Unit;

use App\Support\ImageCompressor;
use PHPUnit\Framework\TestCase;

class ImageCompressorTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is not installed.');
        }
        $this->dir = sys_get_temp_dir() . '/image-compressor-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*'));
        rmdir($this->dir);

        parent::tearDown();
    }

    /** A detailed picture, like a phone photo: random 4 px blocks, which compress poorly. */
    private function photo(int $width, int $height): \GdImage
    {
        $small = imagecreatetruecolor(intdiv($width, 4), intdiv($height, 4));
        mt_srand(7);
        for ($x = 0; $x < imagesx($small); $x++) {
            for ($y = 0; $y < imagesy($small); $y++) {
                imagesetpixel($small, $x, $y, mt_rand(0, 0xFFFFFF));
            }
        }
        $image = imagecreatetruecolor($width, $height);
        imagecopyresized($image, $small, 0, 0, 0, 0, $width, $height, imagesx($small), imagesy($small));

        return $image;
    }

    private function save(\GdImage $image, string $name): string
    {
        $path = "{$this->dir}/{$name}";
        match (pathinfo($name, PATHINFO_EXTENSION)) {
            'png' => imagepng($image, $path),
            'webp' => imagewebp($image, $path),
            default => imagejpeg($image, $path, 85),
        };

        return $path;
    }

    public function test_a_large_photo_becomes_a_jpeg_within_the_size_and_dimensions(): void
    {
        $path = $this->save($this->photo(2800, 2100), 'scan.png');
        $this->assertGreaterThan(400 * 1024, filesize($path));

        $this->assertTrue(ImageCompressor::shrink($path, 2000, 400 * 1024));

        [$width, $height, $type] = getimagesize($path);
        $this->assertSame(IMAGETYPE_JPEG, $type);
        $this->assertLessThanOrEqual(2000, max($width, $height));
        $this->assertSame(round(2800 / 2100, 2), round($width / $height, 2));
        $this->assertLessThanOrEqual(400 * 1024, filesize($path));
    }

    public function test_a_photo_larger_than_the_box_is_scaled_down_even_when_small_in_bytes(): void
    {
        $image = imagecreatetruecolor(600, 900);
        imagefill($image, 0, 0, imagecolorallocate($image, 30, 90, 160));
        $path = $this->save($image, 'student.jpg');

        $this->assertTrue(ImageCompressor::shrink($path, 450, 200 * 1024));

        $this->assertSame([300, 450], array_slice(getimagesize($path), 0, 2));
    }

    public function test_a_photo_already_made_small_is_not_re_encoded_again(): void
    {
        $path = $this->save($this->photo(800, 600), 'nid.jpg');
        $this->assertTrue(ImageCompressor::shrink($path, 2000, 400 * 1024));
        $before = md5_file($path);

        $this->assertFalse(ImageCompressor::shrink($path, 2000, 400 * 1024));

        $this->assertSame($before, md5_file($path));
    }

    public function test_files_the_field_does_not_take_or_that_are_not_images_are_left_alone(): void
    {
        $webp = $this->save($this->photo(400, 400), 'scan.webp');
        $pdf = "{$this->dir}/scan.pdf";
        file_put_contents($pdf, "%PDF-1.4\n%%EOF\n");

        $this->assertFalse(ImageCompressor::shrink($webp, 2000, 1024, [IMAGETYPE_JPEG, IMAGETYPE_PNG]));
        $this->assertFalse(ImageCompressor::shrink($pdf, 2000, 1024));
        $this->assertSame("%PDF-1.4\n%%EOF\n", file_get_contents($pdf));
    }

    public function test_transparent_parts_become_white_not_black(): void
    {
        $image = imagecreatetruecolor(300, 300);
        imagesavealpha($image, true);
        imagealphablending($image, false);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        $path = $this->save($image, 'logo.png');

        $this->assertTrue(ImageCompressor::shrink($path, 100, 200 * 1024));

        $rgb = imagecolorat(imagecreatefromjpeg($path), 50, 50);
        $this->assertGreaterThan(245, ($rgb >> 16) & 0xFF);
        $this->assertGreaterThan(245, $rgb & 0xFF);
    }

    public function test_a_sideways_phone_photo_is_turned_upright(): void
    {
        if (!function_exists('exif_read_data')) {
            $this->markTestSkipped('The exif extension is not installed.');
        }
        $image = imagecreatetruecolor(400, 200);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 200, 200));
        $path = $this->save($image, 'sideways.jpg');
        // An EXIF block whose only entry is Orientation = 6: "turn 90° clockwise to show it".
        $tiff = "II*\0" . pack('V', 8) . pack('v', 1) . pack('vvVvv', 0x0112, 3, 1, 6, 0) . pack('V', 0);
        $exif = "Exif\0\0" . $tiff;
        $jpeg = file_get_contents($path);
        file_put_contents($path, substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2));
        $this->assertSame(6, exif_read_data($path)['Orientation']);

        $this->assertTrue(ImageCompressor::shrink($path, 2000, 400 * 1024));

        $this->assertSame([200, 400], array_slice(getimagesize($path), 0, 2));
    }
}
