<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

use App\Domain\Content\Exceptions\MediaException;
use Illuminate\Http\UploadedFile;

/**
 * Validasi unggahan foto (BR-012, SEC-010).
 *
 * Aturan yang ditegakkan **dari isi berkas**, bukan dari ekstensi atau
 * `Content-Type` kiriman browser:
 *  - MIME nyata ∈ jpeg|png|webp; SVG & lainnya ditolak,
 *  - ukuran ≤ 10 MB,
 *  - dimensi ≤ 25 megapiksel,
 *  - nama berkas tidak menyisipkan ekstensi berbahaya (`shell.php.jpg`),
 *  - koleksi `model` wajib PNG/WebP ber-alfa.
 *
 * Pemanggil wajib memakai hasil `inspect()` sebagai satu-satunya sumber
 * kebenaran (mime, dimensi, alfa).
 */
final class MediaValidator
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    public const MAX_MEGAPIXELS = 25;

    /**
     * MIME yang diterima, dipetakan ke ekstensi kanonik hasil re-encode.
     *
     * @var array<string, string>
     */
    public const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Ekstensi berbahaya di segmen mana pun pada nama berkas (SEC-010).
     *
     * @var list<string>
     */
    public const FORBIDDEN_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps',
        'pht', 'shtml', 'shtm', 'cgi', 'pl', 'py', 'rb', 'sh', 'asp', 'aspx',
        'jsp', 'exe', 'js', 'mjs', 'html', 'htm', 'svg',
    ];

    /**
     * Periksa satu berkas unggahan dan kembalikan fakta isinya.
     *
     * @throws MediaException
     */
    public function inspect(UploadedFile $file, string $collection): MediaInfo
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            throw MediaException::unreadable();
        }

        $this->guardFileName($file->getClientOriginalName());
        $this->guardSize((int) $file->getSize());

        $mime = $this->detectMime($path);

        if ($mime === null) {
            throw MediaException::unsupportedType();
        }

        [$width, $height] = $this->detectDimensions($path, $mime);

        $this->guardMegapixels($width, $height);

        $hasAlpha = $this->detectAlpha($path, $mime);

        if (MediaCollection::requiresAlpha($collection) && ! $hasAlpha) {
            throw MediaException::alphaRequired($collection);
        }

        return new MediaInfo(
            mime: $mime,
            extension: self::ALLOWED_MIME[$mime],
            width: $width,
            height: $height,
            size: (int) $file->getSize(),
            hasAlpha: $hasAlpha,
        );
    }

    /**
     * Ekstensi kanonik untuk MIME yang sudah divalidasi.
     */
    public function extensionFor(string $mime): string
    {
        return self::ALLOWED_MIME[$mime] ?? 'jpg';
    }

    /**
     * @throws MediaException
     */
    public function guardFileName(string $name): void
    {
        $segments = array_filter(explode('.', mb_strtolower($name)), static fn (string $part): bool => $part !== '');

        foreach ($segments as $segment) {
            if (in_array($segment, self::FORBIDDEN_EXTENSIONS, true)) {
                throw MediaException::forbiddenFile($name);
            }
        }
    }

    /**
     * @throws MediaException
     */
    public function guardSize(int $bytes): void
    {
        if ($bytes <= 0) {
            throw MediaException::emptyFile();
        }

        if ($bytes > self::MAX_BYTES) {
            throw MediaException::tooLarge($bytes);
        }
    }

    /**
     * @throws MediaException
     */
    public function guardMegapixels(int $width, int $height): void
    {
        if ($width <= 0 || $height <= 0) {
            throw MediaException::unsupportedType();
        }

        if (($width * $height) > self::MAX_MEGAPIXELS * 1_000_000) {
            throw MediaException::tooManyPixels($width, $height);
        }
    }

    private function detectMime(string $path): ?string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            return null;
        }

        $mime = finfo_file($finfo, $path);
        finfo_close($finfo);

        if (! is_string($mime)) {
            return null;
        }

        return array_key_exists($mime, self::ALLOWED_MIME) ? $mime : null;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function detectDimensions(string $path, string $mime): array
    {
        $size = @getimagesize($path);

        if ($size === false) {
            throw MediaException::unsupportedType();
        }

        [$width, $height] = $size;

        if ($width <= 0 || $height <= 0) {
            throw MediaException::unsupportedType();
        }

        // getimagesize() mengenali tipe lebih longgar dari finfo; pastikan sama.
        if ($size['mime'] !== $mime) {
            throw MediaException::unsupportedType();
        }

        return [$width, $height];
    }

    /**
     * Deteksi kanal alfa dari isi berkas.
     *
     * JPEG tidak pernah ber-alfa. PNG/WebP diperiksa dengan membaca piksel:
     * keberadaan satu piksel transparan sudah cukup untuk cutout, tetapi
     * foto PNG tanpa alfa (opaque) ditolak untuk koleksi `model`.
     */
    private function detectAlpha(string $path, string $mime): bool
    {
        if ($mime === 'image/jpeg') {
            return false;
        }

        if ($mime === 'image/png') {
            return $this->pngHasAlpha($path);
        }

        if ($mime === 'image/webp') {
            return $this->webpHasAlpha($path);
        }

        return false;
    }

    private function pngHasAlpha(string $path): bool
    {
        $data = @file_get_contents($path, false, null, 0, 33);

        if (! is_string($data) || strlen($data) < 26) {
            return false;
        }

        // IHDR: 8 byte tanda tangan + 4 panjang + 4 tipe + 4 lebar + 4 tinggi + 1 kedalaman + 1 tipe warna.
        $colorType = ord($data[25]);

        // 4 = grayscale+alpha, 6 = RGB+alpha. Tipe warna saja tidak cukup:
        // GD menulis PNG opaque sebagai tipe 6 dengan alfa penuh, jadi piksel
        // tetap diperiksa agar foto tanpa latar transparan ditolak.
        if ($colorType === 4 || $colorType === 6) {
            $image = @imagecreatefrompng($path);

            if (! $image instanceof \GdImage) {
                return false;
            }

            $hasAlpha = $this->gdHasAlpha($image);
            imagedestroy($image);

            return $hasAlpha;
        }

        // PNG palette (3) / grayscale (0) / RGB (2) bisa ber-alfa lewat tRNS.
        return str_contains((string) file_get_contents($path), 'tRNS');
    }

    private function webpHasAlpha(string $path): bool
    {
        $image = @imagecreatefromwebp($path);

        if ($image === false) {
            return false;
        }

        $hasAlpha = imagecolortransparent($image) !== -1 || $this->gdHasAlpha($image);

        imagedestroy($image);

        return $hasAlpha;
    }

    /**
     * Periksa sampel piksel truecolor untuk kanal alfa yang benar-benar
     * transparan. Sampel dibatasi ±64×64 agar foto 25 MP tetap murah.
     */
    private function gdHasAlpha(\GdImage $image): bool
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $stepX = max(1, (int) floor($width / 64));
        $stepY = max(1, (int) floor($height / 64));

        for ($y = 0; $y < $height; $y += $stepY) {
            for ($x = 0; $x < $width; $x += $stepX) {
                $rgba = imagecolorat($image, $x, $y);

                if (is_int($rgba) && (($rgba >> 24) & 0x7F) !== 0) {
                    return true;
                }
            }
        }

        return false;
    }
}
