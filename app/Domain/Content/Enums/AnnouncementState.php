<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/** Keadaan sebuah pengumuman di situs hari ini (BR pengumuman, 08 §6). */
enum AnnouncementState
{
    case Draft;
    case Inactive;
    case Scheduled;
    case Live;
    /** Popup yang jadwalnya berlaku, tetapi selalu kalah oleh popup lebih baru. */
    case Covered;
    case Ended;

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Inactive => 'Nonaktif',
            self::Scheduled => 'Terjadwal',
            self::Live => 'Tayang',
            self::Covered => 'Tertimpa',
            self::Ended => 'Berakhir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Live => 'success',
            self::Scheduled => 'info',
            self::Covered => 'warning',
            self::Draft, self::Inactive, self::Ended => 'gray',
        };
    }
}
