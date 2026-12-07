<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class HikvisionPhoto
{
    public const MAX_BYTES = 200 * 1024;

    public const MAX_EDGE = 1280;

    public function jpeg(UploadedFile $photo): string
    {
        $contents = $photo->get();
        $info = $contents ? @getimagesizefromstring($contents) : false;
        if (! $info || ! in_array($info['mime'] ?? null, ['image/jpeg', 'image/png'], true)) {
            throw new RuntimeException('Фото для Hikvision должно быть JPG или PNG.');
        }

        [$width, $height] = $info;
        $limit = ini_parse_quantity(ini_get('memory_limit'));
        $required = $width * $height * 8 + strlen($contents) * 2 + 16 * 1024 * 1024;
        if ($width * $height > 24_000_000 || ($limit > 0 && memory_get_usage(true) + $required > $limit)) {
            throw new RuntimeException('Разрешение фото слишком большое. Загрузите фото меньшего разрешения.');
        }

        $source = @imagecreatefromstring($contents);
        if (! $source) {
            throw new RuntimeException('Не удалось прочитать фото для Face ID.');
        }
        unset($contents);

        try {
            $scale = min(1, self::MAX_EDGE / max($width, $height));
            for ($attempt = 0; $attempt < 6; $attempt++, $scale *= 0.75) {
                $targetWidth = max(1, (int) round($width * $scale));
                $targetHeight = max(1, (int) round($height * $scale));
                $image = imagecreatetruecolor($targetWidth, $targetHeight);
                try {
                    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
                    imagecopyresampled($image, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
                    foreach ([88, 80, 72, 64] as $quality) {
                        ob_start();
                        try {
                            $encoded = imagejpeg($image, null, $quality);
                            $jpeg = ob_get_contents();
                        } finally {
                            ob_end_clean();
                        }
                        if ($encoded && is_string($jpeg) && $jpeg !== '' && strlen($jpeg) <= self::MAX_BYTES) {
                            return $jpeg;
                        }
                    }
                } finally {
                    imagedestroy($image);
                }
            }
        } finally {
            imagedestroy($source);
        }

        throw new RuntimeException('Не удалось сжать фото для Hikvision. Загрузите другое фото.');
    }
}
