<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

use App\Domain\Content\Support\Lqip;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\MediaCollection as MediaCollectionConfig;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Koleksi & konversi foto sesuai 05 §3.3 (BR-012).
 *
 * Dipakai lewat `UseMediaCollections` pada model konten. Semua keluaran
 * konversi berformat WebP dan diturunkan dari berkas hasil `FileAdder`
 * (sudah diperiksa `MediaValidator`), sehingga payload/EXIF asal tidak
 * pernah ikut tersimpan.
 *
 * Kedua metode ini **protected** seperti yang dipanggil `InteractsWithMedia`
 * (`registerMediaCollections()` & `registerMediaConversions()`).
 */
trait PhotoConversions
{
    /**
     * Lebar konversi (px) per koleksi, 05 §3.3.
     *
     * @var array<string, list<int>>
     */
    protected const PHOTO_WIDTHS = [
        'model' => [480, 960, 1600],
        'hero2' => [480, 960, 1600],
        'hero3' => [480, 960, 1600],
        'image' => [480, 960, 1600],
        'photo' => [480, 960, 1600],
        'cover' => [480, 960, 1600],
        'inline' => [480, 960, 1600],
        'gallery' => [480, 960, 1600],
        'pending' => [480, 960, 1600],
    ];

    /**
     * Koleksi `photo` dipakai bersama `UnitProgram` (480/960), `Facility`
     * (480/960/1600), dan `Testimonial` (240/480); tiap model menimpakan
     * daftar lebarnya sendiri lewat `photoWidths()`.
     *
     * @return list<int>
     */
    abstract protected function photoWidths(): array;

    /**
     * Koleksi yang dikonversi untuk model ini.
     *
     * @return list<string>
     */
    abstract protected function photoCollections(): array;

    /**
     * Batas jumlah berkas per koleksi (05 §3.3 `1`); `null` = tanpa batas.
     */
    protected function photoCollectionLimit(string $collection): ?int
    {
        return in_array($collection, [MediaCollection::POST_INLINE, MediaCollection::ALBUM_GALLERY], true) ? null : 1;
    }

    /**
     * Dipanggil dari `registerMediaCollections()` milik model agar
     * `InteractsWithMedia` tetap memakai nama metode baku paket.
     */
    protected function registerPhotoCollections(): void
    {
        foreach ($this->photoCollections() as $collection) {
            /** @var MediaCollectionConfig $handler */
            $handler = $this->addMediaCollection($collection);

            if ($this->photoCollectionLimit($collection) !== null) {
                $handler->singleFile();
            }

            $handler->useDisk(config('media-library.disk_name'));
        }
    }

    protected function registerPhotoConversions(?Media $media = null): void
    {
        foreach ($this->photoWidths() as $width) {
            $conversion = $this->addMediaConversion('w'.$width);
            $conversion->nonQueued();
            $conversion->width($width)->format('webp')->quality(82);
        }

        // LQIP dibuat `LqipGenerator` sebagai data URI di custom_properties,
        // bukan berkas konversi terpisah, agar tidak ada dua sumber placeholder.
    }

    /**
     * Simpan satu unggahan yang sudah divalidasi ke `$this->media()`.
     *
     * Berkas ditulis ulang lewat `ImageSanitizer` agar EXIF/GPS dan payload
     * asal tidak ikut tersimpan (SEC-010). Nama berkas diacak; alt & dekoratif
     * disimpan di `custom_properties` bersama `has_alpha` hasil deteksi isi
     * (04 §5.4), lalu LQIP dibuat dari berkas hasil re-encode.
     */
    public function storeValidatedPhoto(
        UploadedFile $file,
        string $collection,
        MediaInfo $info,
        string $altText,
        bool $decorative = false,
    ): Media {
        $sanitized = app(ImageSanitizer::class)->sanitize($file, $info);

        try {
            $media = $this->addMedia($sanitized)
                ->usingFileName(bin2hex(random_bytes(16)).'.'.$info->extension)
                ->withCustomProperties([
                    'alt' => $decorative ? '' : trim($altText),
                    'decorative' => $decorative,
                    'has_alpha' => $info->hasAlpha,
                    'width' => $info->width,
                    'height' => $info->height,
                ])
                ->toMediaCollection($collection);
        } finally {
            @unlink($sanitized);
        }

        $this->generateLqip($media);

        return $media;
    }

    /**
     * Apakah koleksi ini dikonversi untuk model ini (dipakai `generateLqip`).
     */
    protected function isPhotoCollection(string $collection): bool
    {
        return in_array($collection, $this->photoCollections(), true);
    }

    /**
     * Buat LQIP (32 px, blur) dari berkas asli dan simpan sebagai data URI
     * di `custom_properties.lqip`. Dipanggil setelah media tersimpan.
     *
     * Memakai GD langsung lewat `LqipGenerator`, bukan jalur `spatie/image`,
     * karena jalur itu menulis hasil `format('webp')` tanpa menjamin encoder
     * WebP tersedia; GD di hosting sudah diverifikasi (`imagewebp`).
     */
    public function generateLqip(Media $media): ?string
    {
        if (! $this->isPhotoCollection($media->collection_name)) {
            return null;
        }

        $source = $media->getPath();

        if (! is_file($source)) {
            return null;
        }

        $lqip = LqipGenerator::fromFile($source);

        if ($lqip !== null) {
            $media->setCustomProperty('lqip', $lqip)->save();
        }

        return $lqip;
    }

    /**
     * Lebar konversi yang benar-benar dibuat model ini untuk sebuah koleksi;
     * dipakai `PageDataService` saat membangun `srcset` (T-025).
     *
     * @return list<int>
     */
    public function widthsFor(string $collection): array
    {
        return $this->isPhotoCollection($collection) ? $this->photoWidths() : [];
    }
}
