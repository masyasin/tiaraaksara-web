<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * `albums.category` (04 §5.2).
 */
enum AlbumCategory: string
{
    case Kbm = 'kbm';
    case Munaqosyah = 'munaqosyah';
    case Ekskul = 'ekskul';
    case Upacara = 'upacara';
    case Outing = 'outing';
    case Siswa = 'siswa';
    case Guru = 'guru';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Kbm => 'Kegiatan belajar mengajar',
            self::Munaqosyah => 'Munaqosyah',
            self::Ekskul => 'Ekstrakurikuler',
            self::Upacara => 'Upacara',
            self::Outing => 'Outing',
            self::Siswa => 'Siswa',
            self::Guru => 'Guru',
            self::Lainnya => 'Lainnya',
        };
    }
}
