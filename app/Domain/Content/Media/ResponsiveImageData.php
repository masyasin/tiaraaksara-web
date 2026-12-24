<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

use App\Domain\Content\Models\ContentBlock;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Bentuk `ResponsiveImage` (05 §2.1) untuk satu berkas media library.
 *
 * URL dikirim relatif akar (`/storage/...`): payload yang sama dipakai di
 * subdomain unit, dan CSP `img-src 'self'` memblokir URL absolut ke host lain.
 */
final class ResponsiveImageData
{
    /**
     * `null` bila tidak ada media, alt tidak valid (BR-005), ukuran asli tidak
     * tercatat, atau belum ada satu konversi pun.
     *
     * @param  list<int>  $widths  hasil `widthsFor()` model pemilik
     * @return array{src: string, srcset: string, width: int, height: int, alt: string, lqip: string|null}|null
     */
    public static function from(?Media $media, array $widths): ?array
    {
        // Metode statis milik trait dipanggil lewat salah satu model pemakainya.
        if ($media === null || ! ContentBlock::hasValidAlt($media)) {
            return null;
        }

        $width = (int) $media->getCustomProperty('width');
        $height = (int) $media->getCustomProperty('height');

        $urls = [];

        sort($widths);

        foreach ($widths as $conversionWidth) {
            if ($media->hasGeneratedConversion('w'.$conversionWidth)) {
                $urls[$conversionWidth] = self::rootRelative($media->getUrl('w'.$conversionWidth));
            }
        }

        if ($urls === [] || $width <= 0 || $height <= 0) {
            return null;
        }

        $lqip = $media->getCustomProperty('lqip');

        return [
            'src' => $urls[array_key_last($urls)],
            'srcset' => implode(', ', array_map(
                static fn (int $w, string $url): string => "{$url} {$w}w",
                array_keys($urls),
                $urls,
            )),
            'width' => $width,
            'height' => $height,
            'alt' => ContentBlock::isDecorative($media) ? '' : (string) ContentBlock::altOf($media),
            'lqip' => is_string($lqip) ? $lqip : null,
        ];
    }

    private static function rootRelative(string $url): string
    {
        $query = parse_url($url, PHP_URL_QUERY);

        return parse_url($url, PHP_URL_PATH).(is_string($query) ? '?'.$query : '');
    }
}
