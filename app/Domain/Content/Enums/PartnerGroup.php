<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Kelompok logo pada blok `partner` (`content_blocks.label_small`).
 */
enum PartnerGroup: string
{
    case Ptn = 'ptn';
    case Industri = 'industri';
    case Strategis = 'strategis';

    public function label(): string
    {
        return match ($this) {
            self::Ptn => 'Alumni diterima di PTN',
            self::Industri => 'Mitra industri',
            self::Strategis => 'Mitra strategis',
        };
    }
}
