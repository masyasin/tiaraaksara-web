<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Penghubung `InteractsWithMedia` dengan aturan T-013 (BR-005, BR-012).
 *
 * Model konten cukup:
 *
 *   use InteractsWithMedia;
 *   use UsesPhotoCollections;
 *
 *   protected function photoCollections(): array { return [MediaCollection::FACILITY_PHOTO]; }
 *   protected function photoWidths(): array     { return [480, 960, 1600]; }
 *
 * `InteractsWithMedia` memanggil `registerMediaCollections()` dan
 * `registerMediaConversions()`; keduanya diarahkan ke `PhotoConversions`
 * agar aturan WebP/alt/LQIP berada di satu tempat.
 */
trait UsesPhotoCollections
{
    use InteractsWithMedia {
        registerMediaCollections as private registerMediaCollectionsFromPackage;
    }
    use PhotoConversions;

    public function registerMediaCollections(): void
    {
        $this->registerMediaCollectionsFromPackage();
        $this->registerPhotoCollections();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Hanya daftarkan konversi foto di sini. `registerMediaConversionsFromPackage`
        // sengaja tidak dipanggil: `InteractsWithMedia` sudah memanggil metode milik
        // kelas lewat nama metode yang sama, sehingga memanggil versi paket langsung
        // akan mendaftarkan konversi dua kali.
        $this->registerPhotoConversions();
    }

    /**
     * Kolom `alt` dan `decorative` ikut `custom_properties`; BR-005
     * mewajibkan alt terisi kecuali ditandai dekoratif.
     */
    public function mediaAlt(string $collection): ?string
    {
        $media = $this->getFirstMedia($collection);

        return $media === null ? null : self::altOf($media);
    }

    public static function altOf(Media $media): ?string
    {
        $alt = $media->getCustomProperty('alt');

        return is_string($alt) && trim($alt) !== '' ? $alt : null;
    }

    public static function isDecorative(Media $media): bool
    {
        return (bool) $media->getCustomProperty('decorative', false);
    }

    /**
     * BR-005: gambar tanpa alt wajib ditandai dekoratif sebelum disimpan.
     */
    public static function hasValidAlt(Media $media): bool
    {
        return self::isDecorative($media) || self::altOf($media) !== null;
    }
}
