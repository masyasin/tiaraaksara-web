<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Label status SPMB per unit (BR-002, `units.spmb_status`). Kolom DB tetap
 * `ENUM` string biasa (dipakai apa adanya di `UnitForm`/`SpmbSettings`) —
 * kelas ini hanya sumber label/pilihan bersama, bukan cast model.
 */
enum SpmbStatus: string
{
    case Open = 'open';
    case Soon = 'soon';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Dibuka',
            self::Soon => 'Segera',
            self::Closed => 'Ditutup',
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
