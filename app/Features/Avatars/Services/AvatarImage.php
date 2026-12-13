<?php

declare(strict_types=1);

namespace App\Features\Avatars\Services;

use GdImage;
use RuntimeException;

final readonly class AvatarImage
{
    /**
     * The side of the stored square, in pixels: smaller pictures are not scaled up.
     */
    public const int SIZE = 512;

    /**
     * Re-encode an uploaded picture as a square WebP, turned upright, cropped
     * to its centre and scaled down. Only the pixels are kept: the original
     * bytes and their metadata (EXIF, location, camera) never reach storage.
     *
     * The picture is cropped and scaled before it is turned, which gives the
     * same square, so the full size bitmap is never held twice in memory.
     */
    public function encode(string $path): string
    {
        $contents = file_get_contents($path);
        $image = is_string($contents) ? imagecreatefromstring($contents) : false;
        unset($contents);

        if ($image === false) {
            throw new RuntimeException('The picture could not be decoded.');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $side = min($width, $height);
        $size = max(1, min($side, self::SIZE));

        $avatar = imagecreatetruecolor($size, $size);
        $transparent = imagecolorallocatealpha($avatar, 0, 0, 0, 127);

        imagealphablending($avatar, false);
        imagesavealpha($avatar, true);
        imagefill($avatar, 0, 0, $transparent === false ? 0 : $transparent);
        imagecopyresampled($avatar, $image, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);
        unset($image);

        $avatar = $this->upright($avatar, $path);

        ob_start();
        imagewebp($avatar, null, 80);

        return (string) ob_get_clean();
    }

    /**
     * Turn a JPEG the way its EXIF orientation says it is displayed, since that tag is not kept.
     */
    private function upright(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data') || exif_imagetype($path) !== IMAGETYPE_JPEG) {
            return $image;
        }

        // Broken EXIF data only means the picture is kept as it is...
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) && is_int($exif['Orientation'] ?? null) ? $exif['Orientation'] : 1;

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3, 4 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            throw new RuntimeException('The picture could not be turned upright.');
        }

        return $rotated;
    }
}
