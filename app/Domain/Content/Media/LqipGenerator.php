<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

use App\Domain\Content\Support\Lqip;
use GdImage;

/**
 * LQIP: WebP 32 px ber-blur sebagai data URI (05 §2.1, BR-012).
 *
 * Ditulis dengan GD langsung agar tidak bergantung pada encoder yang
 * mungkin tidak terpasang; hasil selalu JPEG-safe (tidak menyimpan alfa)
 * dan tidak pernah membawa EXIF/GPS dari berkas asal.
 */
final class LqipGenerator
{
    public const TARGET_WIDTH = 32;

    public const QUALITY = 30;

    public static function fromFile(string $path): ?string
    {
        if (! is_file($path) || ! function_exists('imagewebp')) {
            return null;
        }

        $dimensions = @getimagesize($path);

        if ($dimensions === false) {
            return null;
        }

        [$width, $height] = $dimensions;

        if ($width <= 0 || $height <= 0) {
            return null;
        }

        $source = self::load($path);

        if (! $source instanceof GdImage) {
            return null;
        }

        $targetHeight = max(1, (int) round(self::TARGET_WIDTH * $height / $width));

        $canvas = imagecreatetruecolor(self::TARGET_WIDTH, $targetHeight);

        if (! $canvas instanceof GdImage) {
            imagedestroy($source);

            return null;
        }

        // Latar putih untuk gambar ber-alfa agar hasilnya opaque.
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, self::TARGET_WIDTH, $targetHeight, $width, $height);

        for ($pass = 0; $pass < 6; $pass++) {
            imagefilter($canvas, IMG_FILTER_GAUSSIAN_BLUR);
        }

        $stream = fopen('php://memory', 'r+b');

        if ($stream === false) {
            imagedestroy($canvas);
            imagedestroy($source);

            return null;
        }

        imagewebp($canvas, $stream, self::QUALITY);

        rewind($stream);
        $binary = stream_get_contents($stream);
        fclose($stream);

        imagedestroy($canvas);
        imagedestroy($source);

        if (! is_string($binary) || $binary === '') {
            return null;
        }

        return Lqip::fromBase64(base64_encode($binary));
    }

    private static function load(string $path): ?GdImage
    {
        $mime = @exif_imagetype($path);

        $image = match ($mime) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        return $image instanceof GdImage ? $image : null;
    }
}
