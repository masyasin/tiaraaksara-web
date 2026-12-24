<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Pembaca `database/seeders/data/prototype.json` (T-014).
 *
 * Data berasal dari prototipe v5.1 lewat `tools/extract-prototype.mjs`,
 * sehingga seeder tidak menyalin teks secara manual dan bisa diperbarui
 * dengan menjalankan ulang skrip itu.
 */
final class PrototypeData
{
    /**
     * Judul dan kalimat slide pertama portal (`resources/js/site/data/hero.ts`).
     */
    public const HERO_TITLE = 'Mahkota ilmu untuk generasi berakhlak mulia.';

    public const HERO_BODY = 'Sekolah Islam ramah anak di Kota Tangerang. Dari TKQ hingga pesantren, dalam satu yayasan sejak 1997.';

    /**
     * Foto yang tampil di situs tetapi tidak ada di prototipe v5.1, sehingga
     * tidak ikut `prototype.json` (berkas hasil ekstraksi).
     *
     * @var array<string, string>
     */
    private const EXTRA_PHOTOS = [
        'fac-uks' => 'photos/fac-uks.webp',
        'fac-gazebo' => 'photos/fac-gazebo.webp',
    ];

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $data = null;

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $path = __DIR__.'/data/prototype.json';
        $json = is_file($path) ? file_get_contents($path) : false;

        if (! is_string($json)) {
            throw new RuntimeException('prototype.json tidak ditemukan; jalankan tools/extract-prototype.mjs.');
        }

        /** @var array<string, mixed> $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return self::$data = $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function units(): array
    {
        /** @var list<array<string, mixed>> $units */
        $units = self::all()['units'] ?? [];

        return $units;
    }

    /**
     * @return array<string, mixed>
     */
    public static function site(): array
    {
        /** @var array<string, mixed> $site */
        $site = self::all()['site'] ?? [];

        return $site;
    }

    /**
     * Path foto untuk sebuah kunci prototipe (`sdit`, `fac-lab`, ...).
     */
    public static function photoPath(string $key): ?string
    {
        /** @var list<array{key: string, file: string}> $photos */
        $photos = self::all()['photos'] ?? [];

        $file = array_column($photos, 'file', 'key')[$key] ?? self::EXTRA_PHOTOS[$key] ?? null;

        if ($file === null) {
            return null;
        }

        $path = __DIR__.'/data/'.$file;

        return is_file($path) ? $path : null;
    }

    /**
     * Blok portal (04 §5.2 `content_blocks`, `unit_id` NULL) beserta foto
     * prototipe yang menempel padanya.
     *
     * @return list<array<string, mixed>>
     */
    public static function portalBlocks(): array
    {
        $site = self::site();
        $blocks = [];
        $order = 0;

        $heroes = [
            [self::HERO_TITLE, self::HERO_BODY, 'hero-1', 'Siswi Tiara Aksara dalam upacara bendera'],
            ['Belajar dengan adab dan prestasi', 'Kurikulum nasional terbaru yang terpadu dengan nilai Islam dan tahfidz.', 'hero-2', 'Siswa TKIT bermain bersama guru'],
            ['Satu keluarga, enam jenjang', 'TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren Tiara Aksara.', 'hero-3', 'Siswa SDIT membaca bersama'],
        ];

        foreach ($heroes as [$title, $body, $photo, $alt]) {
            $blocks[] = ['block_type' => 'hero', 'title' => $title, 'body' => $body, 'photo' => $photo, 'alt' => $alt, 'sort_order' => $order++];
        }

        $activityPhotos = ['act-ibadah', 'act-seni', 'act-ekskul', 'act-outing'];
        $activityAlts = ["Siswa membaca Al-Qur'an saat munaqosyah", 'Penampilan tari siswa', 'Pramuka Tiara Aksara', 'Siswa saat outing class'];

        foreach (is_array($site['programs'] ?? null) ? $site['programs'] : [] as $index => $program) {
            if (! is_array($program)) {
                continue;
            }

            $items = array_filter(is_array($program['items'] ?? null) ? $program['items'] : [], 'is_string');

            $blocks[] = [
                'block_type' => 'activity',
                'title' => (string) ($program['t'] ?? ''),
                'body' => Str::limit(implode(' • ', $items), 590, ''),
                'photo' => $activityPhotos[$index] ?? null,
                'alt' => $activityAlts[$index] ?? null,
                'sort_order' => $order++,
            ];
        }

        $ribbons = [
            ['Yayasan Lembaga Islam Tiara Aksara', 'Menata pendidikan Islam dari TPA kecil pada 1997 menjadi enam jenjang hari ini.', 'about', 'Halaman dan gedung sekolah Tiara Aksara'],
            ['Kompleks sekolah Tiara Aksara', 'Ruang belajar yang tertata, hijau, dan ramah anak di Periuk, Kota Tangerang.', 'campus', 'Lapangan dan kompleks sekolah dari atas'],
            ['Pendaftaran SPMB', 'Daftar online melalui aplikasi SPMB Tiara Aksara atau hubungi tim SPMB lewat WhatsApp.', 'spmb', 'Suasana sekolah Tiara Aksara'],
            ['Identitas Tiara Aksara', 'Logo Yayasan Lembaga Islam Tiara Aksara.', 'logo', 'Logo Tiara Aksara'],
        ];

        foreach ($ribbons as [$title, $body, $photo, $alt]) {
            $blocks[] = ['block_type' => 'ribbon', 'title' => $title, 'body' => $body, 'photo' => $photo, 'alt' => $alt, 'sort_order' => $order++];
        }

        foreach (is_array($site['stats'] ?? null) ? $site['stats'] : [] as $stat) {
            if (! is_array($stat)) {
                continue;
            }

            $blocks[] = [
                'block_type' => 'stat',
                'title' => (string) ($stat['label'] ?? ''),
                'value_num' => (int) ($stat['value'] ?? 0),
                'value_suffix' => (string) ($stat['suffix'] ?? ''),
                'sort_order' => $order++,
            ];
        }

        foreach (is_array($site['history'] ?? null) ? $site['history'] : [] as $point) {
            if (! is_array($point)) {
                continue;
            }

            $blocks[] = [
                'block_type' => 'milestone',
                'title' => (string) ($point['t'] ?? ''),
                'body' => (string) ($point['d'] ?? ''),
                'label_small' => (string) ($point['y'] ?? ''),
                'sort_order' => $order++,
            ];
        }

        foreach (is_array($site['reasons'] ?? null) ? $site['reasons'] : [] as $reason) {
            if (! is_array($reason)) {
                continue;
            }

            $blocks[] = [
                'block_type' => 'reason',
                'title' => (string) ($reason['t'] ?? ''),
                'body' => (string) ($reason['d'] ?? ''),
                'sort_order' => $order++,
            ];
        }

        return $blocks;
    }

    /**
     * Tema unit: triplet RGB prototipe dikonversi ke hex; nilai tema gelap
     * mengikuti tabel 07 §2.3.
     *
     * @param  array<string, mixed>  $unit
     * @return array<string, mixed>
     */
    public static function theme(array $unit): array
    {
        $slug = (string) ($unit['id'] ?? '');
        /** @var array<string, string> $theme */
        $theme = is_array($unit['theme'] ?? null) ? $unit['theme'] : [];

        return [
            'brand' => self::hex($theme['brand'] ?? '13 58 45'),
            'deep' => self::hex($theme['deep'] ?? '7 37 25'),
            'accent' => self::hex($theme['accent'] ?? '47 143 134'),
            'soft' => self::hex($theme['soft'] ?? '245 246 242'),
            'gold' => self::hex($theme['gold'] ?? '180 138 60'),
            'brand_dark' => self::dark($slug, 'brand'),
            'soft_dark' => self::dark($slug, 'soft'),
            'accent_text' => self::accentText($slug),
            'night' => (bool) ($theme['night'] ?? false),
        ];
    }

    public static function hex(string $rgb): string
    {
        if (preg_match('/^#?[0-9A-Fa-f]{6}$/', $rgb) === 1) {
            return str_starts_with($rgb, '#') ? strtoupper($rgb) : '#'.strtoupper($rgb);
        }

        $parts = preg_split('/\s+/', trim($rgb)) ?: [];

        if (count($parts) !== 3) {
            return '#000000';
        }

        return sprintf('#%02X%02X%02X', (int) $parts[0], (int) $parts[1], (int) $parts[2]);
    }

    /**
     * Nilai tema gelap 07 §2.3.
     */
    private static function dark(string $slug, string $kind): string
    {
        $map = [
            'tkq' => ['brand' => '#51948F', 'soft' => '#142725'],
            'tkit' => ['brand' => '#D9644A', 'soft' => '#2A1A15'],
            'sdit' => ['brand' => '#5C8CC0', 'soft' => '#141E2B'],
            'smpit' => ['brand' => '#B07885', 'soft' => '#24161A'],
            'smkit' => ['brand' => '#718F9C', 'soft' => '#14212A'],
            'pesantren' => ['brand' => '#6F8E84', 'soft' => '#14221D'],
        ];

        return $map[$slug][$kind] ?? ($kind === 'brand' ? '#738D85' : '#17241F');
    }

    /**
     * Teks kecil/tombol TKIT memakai warna ini, bukan `brand` (kontras brand
     * di putih hanya 4,0:1 — 07 §2.3 catatan TKIT).
     */
    private static function accentText(string $slug): ?string
    {
        return $slug === 'tkit' ? '#C54F35' : null;
    }
}
