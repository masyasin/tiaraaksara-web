<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Enums\AlbumCategory;
use App\Domain\Content\SiteContext;

/**
 * Peta alamat dan halaman situs lama ke struktur baru (rancangan portal §9).
 */
final class WordpressMap
{
    /** Catatan revisi buatan impor; dipakai juga sebagai penanda idempoten. */
    public const NOTE = 'Impor situs lama';

    /** @var array<string, string> slug halaman lama => slug fasilitas */
    public const FACILITY_PAGES = [
        'ruang-kelas' => 'ruang-kelas',
        'lapangan' => 'lapangan',
        'mushola' => 'mushola',
        'unit-kesehatan-sekolah' => 'unit-kesehatan-sekolah',
        'perpustakaan' => 'perpustakaan',
        'ruang-bimbingan-konseling' => 'ruang-bimbingan-konseling',
        'bank-mini-tiara-mart' => 'bank-mini-tiara-mart',
        'taman-bermain' => 'taman-bermain',
        'kolam-renang' => 'kolam-renang',
        'laboratorium' => 'laboratorium',
        'gedung-sekolah' => 'gedung-sekolah',
        'gazebo' => 'gazebo',
        'toilet' => 'toilet-bersih',
    ];

    /**
     * Album per halaman galeri. Urutan penting: foto yang sama hanya masuk
     * album pertama, jadi halaman tematik didahulukan.
     *
     * @var array<string, array{0: string, 1: AlbumCategory}>
     */
    public const ALBUM_PAGES = [
        'kegiatan-belajar-mengajar' => ['Kegiatan belajar mengajar', AlbumCategory::Kbm],
        'munaqosyah' => ['Munaqosyah', AlbumCategory::Munaqosyah],
        'ekstrakulikuler' => ['Ekstrakurikuler', AlbumCategory::Ekskul],
        'upacara' => ['Upacara', AlbumCategory::Upacara],
        'outing-class' => ['Outing class', AlbumCategory::Outing],
        'kegiatan-guru' => ['Kegiatan guru', AlbumCategory::Guru],
        'prestasi-siswa' => ['Prestasi siswa', AlbumCategory::Siswa],
        'galeri-event' => ['Acara sekolah', AlbumCategory::Lainnya],
        'aktivitas-harian' => ['Aktivitas harian', AlbumCategory::Siswa],
        'galeri-kegiatan-siswa-2' => ['Kegiatan siswa', AlbumCategory::Siswa],
        'gallery' => ['Galeri sekolah', AlbumCategory::Lainnya],
    ];

    /** @var array<string, string> potongan nama kategori => slug unit */
    private const CATEGORY_UNITS = [
        'SMPIT' => 'smpit',
        'SDIT' => 'sdit',
        'SMK' => 'smkit',
        'TKIT' => 'tkit',
        'TPQ' => 'tkq',
        'TKQ' => 'tkq',
    ];

    /** @var array<string, string> slug halaman lama => slug unit */
    private const UNIT_PAGES = [
        'tkq-tiara-aksara' => 'tkq',
        'tkit-tiara-aksara' => 'tkit',
        'sdit-tiara-aksara' => 'sdit',
        'smpit-tiara-aksara' => 'smpit',
        'smk-tiara-aksara' => 'smkit',
    ];

    /** @var array<string, string> slug halaman lama => path portal */
    private const PAGES = [
        'profil-yli-tiara-aksara' => '/profil',
        'sejarah-singkat-tiara-aksara' => '/profil',
        'struktur-personalia' => '/profil',
        'struktur-personalia2' => '/profil',
        'struktur-personalia-3' => '/profil',
        'kurikulum-program-pembelajaran' => '/kurikulum',
        'informasi-brosur' => '/unduhan',
        'program-sekolah-kami' => '/unduhan',
        'informasi-biaya-pendaftaran' => '/spmb',
        'pendaftaran-siswa-baru' => '/spmb',
        'ppdb' => '/spmb',
        'about-one' => '/spmb',
        'ambulance-gratis' => '/ambulans',
        'faq' => '/',
        'testimonial' => '/',
        'contact-us' => '/',
        'home' => '/',
        'home-clone' => '/',
        'fasilitas' => '/fasilitas',
        'prestasi-siswa' => '/prestasi',
        'event' => '/agenda',
        'event-details' => '/agenda',
        'blog' => '/berita',
        'blog-grid' => '/berita',
    ];

    public static function unitForCategory(string $name): ?string
    {
        foreach (self::CATEGORY_UNITS as $needle => $unit) {
            if (str_contains($name, $needle)) {
                return $unit;
            }
        }

        return null;
    }

    /**
     * Tujuan redirect untuk satu halaman lama; `null` = tanpa padanan.
     *
     * @param  list<string>  $publishedFacilities  slug fasilitas terbit
     */
    public static function target(string $slug, array $publishedFacilities): ?string
    {
        if (isset(self::UNIT_PAGES[$slug])) {
            return '/'.SiteContext::pathFor(self::UNIT_PAGES[$slug]);
        }

        if (isset(self::FACILITY_PAGES[$slug])) {
            $facility = self::FACILITY_PAGES[$slug];

            return in_array($facility, $publishedFacilities, true) ? '/fasilitas/'.$facility : '/fasilitas';
        }

        return self::PAGES[$slug] ?? (isset(self::ALBUM_PAGES[$slug]) ? '/galeri' : null);
    }
}
