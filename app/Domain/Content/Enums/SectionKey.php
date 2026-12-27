<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Kunci blok `section` (`content_blocks.label_small`): satu kosakata bersama
 * untuk seeder, admin, dan situs. Urutan mengikuti beranda (rancangan §5.1).
 */
enum SectionKey: string
{
    case Identitas = 'identitas';
    case Angka = 'angka';
    case Jenjang = 'jenjang';
    // Panel lembaga di yayasan lain, tepat di bawah deretan jenjang.
    case LembagaTerkait = 'lembaga-terkait';
    case SambutanKetua = 'sambutan-ketua';
    case KepalaSekolah = 'kepala-sekolah';
    // Cerita yayasan (`#tentang`). Baris berikutnya berkunci sama hanya foto tambahannya.
    case Sambutan = 'sambutan';
    case Alasan = 'alasan';
    case Kurikulum = 'kurikulum';
    case Fasilitas = 'fasilitas';
    case Prestasi = 'prestasi';
    case Galeri = 'galeri';
    case Video = 'video';
    case Testimoni = 'testimoni';
    case Berita = 'berita';
    case Agenda = 'agenda';
    case AlumniPtn = 'alumni-ptn';
    case MitraIndustri = 'mitra-industri';
    case MitraStrategis = 'mitra-strategis';
    case Faq = 'faq';
    case Ambulans = 'ambulans';
    case Spmb = 'spmb';
    case Footer = 'footer';
    // Hanya halaman jenjang; ditaruh di akhir agar urutan beranda tidak bergeser.
    case Keseharian = 'keseharian';

    public function label(): string
    {
        return match ($this) {
            self::Identitas => 'Identitas dan logo',
            self::Angka => 'Angka',
            self::Jenjang => 'Jenjang',
            self::LembagaTerkait => 'Lembaga terkait',
            self::SambutanKetua => 'Sambutan ketua yayasan',
            self::KepalaSekolah => 'Kepala sekolah',
            self::Sambutan => 'Cerita yayasan',
            self::Alasan => 'Mengapa kami',
            self::Kurikulum => 'Kurikulum dan program',
            self::Fasilitas => 'Fasilitas',
            self::Prestasi => 'Prestasi',
            self::Galeri => 'Kegiatan dan galeri',
            self::Video => 'Video',
            self::Testimoni => 'Testimoni',
            self::Berita => 'Berita',
            self::Agenda => 'Agenda',
            self::AlumniPtn => 'Alumni di PTN',
            self::MitraIndustri => 'Mitra industri',
            self::MitraStrategis => 'Mitra strategis',
            self::Faq => 'Tanya jawab',
            self::Ambulans => 'Ambulans gratis',
            self::Spmb => 'SPMB',
            self::Footer => 'Footer',
            self::Keseharian => 'Keseharian jenjang',
        };
    }
}
