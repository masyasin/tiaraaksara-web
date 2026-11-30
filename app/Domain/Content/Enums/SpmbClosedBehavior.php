<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Perilaku `/daftar` saat status SPMB unit `closed` (08 §6 `spmb.closed_behavior`,
 * BR-002). Dipakai T-027 untuk memutuskan alihan WhatsApp vs tetap ke SPMB.
 */
enum SpmbClosedBehavior: string
{
    case Whatsapp = 'whatsapp';
    case Spmb = 'spmb';

    public function label(): string
    {
        return match ($this) {
            self::Whatsapp => 'Alihkan ke WhatsApp panitia',
            self::Spmb => 'Tetap ke aplikasi SPMB',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_map(static fn (self $case): string => $case->value, self::cases()),
            array_map(static fn (self $case): string => $case->label(), self::cases()),
        );
    }
}
