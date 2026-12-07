<?php

namespace Tests\Feature;

use App\Services\HikvisionPhoto;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Tests\TestCase;

class HikvisionPhotoTest extends TestCase
{
    public function test_large_png_becomes_bounded_jpeg_without_changing_original(): void
    {
        $photo = UploadedFile::fake()->image('phone.png', 1320, 2868);
        $original = hash_file('sha256', $photo->getRealPath());
        $jpeg = app(HikvisionPhoto::class)->jpeg($photo);
        $info = getimagesizefromstring($jpeg);

        $this->assertSame('image/jpeg', $info['mime']);
        $this->assertLessThanOrEqual(HikvisionPhoto::MAX_BYTES, strlen($jpeg));
        $this->assertSame(1280, $info[1]);
        $this->assertEqualsWithDelta(1320 / 2868, $info[0] / $info[1], 0.001);
        $this->assertSame($original, hash_file('sha256', $photo->getRealPath()));
    }

    public function test_small_jpeg_is_not_upscaled(): void
    {
        $photo = UploadedFile::fake()->image('portrait.jpg', 300, 400);
        $jpeg = app(HikvisionPhoto::class)->jpeg($photo);
        $info = getimagesizefromstring($jpeg);
        $this->assertSame([300, 400], [$info[0], $info[1]]);
        $this->assertLessThanOrEqual(HikvisionPhoto::MAX_BYTES, strlen($jpeg));
    }

    public function test_transparent_png_has_a_white_background(): void
    {
        $photo = UploadedFile::fake()->image('transparent.png', 100, 100);
        $image = imagecreatetruecolor(100, 100);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagepng($image, $photo->getRealPath());
        imagedestroy($image);

        $result = imagecreatefromstring(app(HikvisionPhoto::class)->jpeg($photo));
        $color = imagecolorsforindex($result, imagecolorat($result, 0, 0));
        imagedestroy($result);
        $this->assertGreaterThan(245, min($color['red'], $color['green'], $color['blue']));
    }

    public function test_non_image_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        app(HikvisionPhoto::class)->jpeg(UploadedFile::fake()->createWithContent('fake.jpg', 'not an image'));
    }

    public function test_noisy_png_is_compressed_to_the_byte_limit(): void
    {
        $photo = UploadedFile::fake()->image('noisy.png', 1000, 1000);
        $image = imagecreatetruecolor(1000, 1000);
        for ($y = 0; $y < 1000; $y++) {
            for ($x = 0; $x < 1000; $x++) {
                imagesetpixel($image, $x, $y, ($x * 73856093 ^ $y * 19349663) & 0xFFFFFF);
            }
        }
        imagepng($image, $photo->getRealPath(), 0);
        imagedestroy($image);
        $originalSize = strlen($photo->get());
        $jpeg = app(HikvisionPhoto::class)->jpeg($photo);

        $this->assertGreaterThan(HikvisionPhoto::MAX_BYTES, $originalSize);
        $this->assertLessThanOrEqual(HikvisionPhoto::MAX_BYTES, strlen($jpeg));
        $this->assertSame('image/jpeg', getimagesizefromstring($jpeg)['mime']);
    }
}
