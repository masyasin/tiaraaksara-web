<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Jenis ekstrakurikuler pada `units.extracurriculars[].type`.
 */
enum ExtracurricularType: string
{
    case Wajib = 'wajib';
    case Pilihan = 'pilihan';

    public function label(): string
    {
        return match ($this) {
            self::Wajib => 'Wajib',
            self::Pilihan => 'Pilihan',
        };
    }
}
