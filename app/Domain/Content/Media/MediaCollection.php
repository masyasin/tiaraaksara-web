<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

/**
 * Nama koleksi media 05 §3.3 sebagai konstanta, agar Resource, trait, dan uji
 * memakai string yang sama.
 */
final class MediaCollection
{
    /** Foto cutout model (wajib alfa) — `Unit`. */
    public const UNIT_MODEL = 'model';

    /** Foto hero kedua — `Unit`. */
    public const UNIT_HERO2 = 'hero2';

    /** Foto hero ketiga — `Unit`. */
    public const UNIT_HERO3 = 'hero3';

    /** Foto program unit — `UnitProgram`. */
    public const PROGRAM_PHOTO = 'photo';

    /** Foto blok portal — `ContentBlock`. */
    public const BLOCK_IMAGE = 'image';

    /** Versi tegak foto slide hero untuk ponsel — `ContentBlock`. */
    public const BLOCK_IMAGE_MOBILE = 'image_mobile';

    /** Foto fasilitas — `Facility`. */
    public const FACILITY_PHOTO = 'photo';

    /** Foto testimoni — `Testimonial`. */
    public const TESTIMONIAL_PHOTO = 'photo';

    /** Sampul berita (1 file) — `Post`. */
    public const POST_COVER = 'cover';

    /** Gambar di dalam isi berita — `Post`. */
    public const POST_INLINE = 'inline';

    /** Sampul halaman (1 file) — `Page`. */
    public const PAGE_COVER = 'cover';

    /** Gambar di dalam isi halaman — `Page`. */
    public const PAGE_INLINE = 'inline';

    /** Foto album (banyak) — `Album`. */
    public const ALBUM_GALLERY = 'gallery';

    /** Galeri foto fasilitas (banyak) — `Facility`. */
    public const FACILITY_GALLERY = 'gallery';

    /** Foto guru dan staf — `Staff`. */
    public const STAFF_PHOTO = 'photo';

    /** Foto prestasi — `Achievement`. */
    public const ACHIEVEMENT_PHOTO = 'photo';

    /** Foto agenda — `Event`. */
    public const EVENT_PHOTO = 'photo';

    /** Gambar popup — `Announcement`. */
    public const POPUP_IMAGE = 'popup';

    /** Foto dari revisi yang belum disetujui (ADR-005). */
    public const PENDING = 'pending';

    /**
     * Koleksi yang wajib ber-alfa (cutout), 05 §3.3 + BR-012.
     */
    public const ALPHA_REQUIRED = [self::UNIT_MODEL];

    /**
     * Koleksi publik (bukan `pending`); `pending` tidak pernah dirender situs.
     */
    public const PUBLIC_COLLECTIONS = [
        self::UNIT_MODEL,
        self::UNIT_HERO2,
        self::UNIT_HERO3,
        self::PROGRAM_PHOTO,
        self::BLOCK_IMAGE,
        self::BLOCK_IMAGE_MOBILE,
        self::FACILITY_PHOTO,
        self::TESTIMONIAL_PHOTO,
        self::POST_COVER,
        self::POST_INLINE,
        self::ALBUM_GALLERY,
        self::POPUP_IMAGE,
    ];

    public static function requiresAlpha(string $collection): bool
    {
        return in_array($collection, self::ALPHA_REQUIRED, true);
    }
}
