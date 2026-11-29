<?php

declare(strict_types=1);

namespace App\Domain\Content\Support;

use Illuminate\Support\Str;

/**
 * Nilai `lqip` di `custom_properties.media` (05 §2.1 `ResponsiveImage.lqip`).
 */
final class Lqip
{
    /**
     * LQIP adalah data URI berukuran kecil; batas ini menjaga kolom JSON
     * tetap ringan dan menolak payload asing yang disisipkan lewat manifest.
     */
    public const MAX_LENGTH = 4096;

    public const PREFIX = 'data:image/webp;base64,';

    public static function fromBase64(string $base64): ?string
    {
        $value = self::PREFIX.$base64;

        return Str::length($value) <= self::MAX_LENGTH ? $value : null;
    }

    /**
     * Terima hanya data URI WebP yang memang dihasilkan oleh konversi kita.
     */
    public static function isSafe(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        if (Str::length($value) > self::MAX_LENGTH) {
            return false;
        }

        return Str::startsWith($value, self::PREFIX);
    }
}
