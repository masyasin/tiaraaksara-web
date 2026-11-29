<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

use App\Domain\Content\Exceptions\MediaException;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Menulis ulang berkas foto sebelum disimpan (SEC-010, BR-012).
 *
 * Re-encode lewat GD membuang seluruh metadata asal — EXIF/GPS, komentar,
 * profil ICC, dan payload yang menumpang di segmen JPEG — sekaligus
 * menormalkan orientasi sehingga foto tidak tampil miring saat EXIF hilang.
 * Nama berkas, MIME, dan dimensi tetap ditentukan `MediaValidator`, bukan
 * kiriman browser.
 */
final class ImageSanitizer
{
    /**
     * Kembalikan path berkas sementara hasil re-encode; pemanggil wajib
     * menghapusnya setelah dipakai.
     *
     * @throws MediaException
     */
    public function sanitize(UploadedFile $file, MediaInfo $info): string
    {
        $source = $file->getRealPath();

        if ($source === false || ! is_file($source)) {
            throw MediaException::unreadable();
        }

        $image = $this->load($source, $info->mime);

        if (! $image instanceof GdImage) {
            throw MediaException::unreadable();
        }

        $image = $this->orient($image, $source, $info->mime);

        $target = tempnam(sys_get_temp_dir(), 'tiara-photo-');

        if ($target === false) {
            imagedestroy($image);

            throw MediaException::unreadable();
        }

        $saved = match ($info->mime) {
            'image/jpeg' => imagejpeg($image, $target, 90),
            'image/png' => $this->savePng($image, $target),
            'image/webp' => imagewebp($image, $target, 90),
            default => false,
        };

        imagedestroy($image);

        if ($saved !== true) {
            @unlink($target);

            throw MediaException::unreadable();
        }

        return $target;
    }

    private function load(string $path, string $mime): ?GdImage
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => false,
        };

        return $image instanceof GdImage ? $image : null;
    }

    private function savePng(GdImage $image, string $target): bool
    {
        imagesavealpha($image, true);

        return imagepng($image, $target, 6);
    }

    /**
     * Terapkan orientasi EXIF sebelum metadata dibuang (foto ponsel).
     */
    private function orient(GdImage $image, string $path, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
