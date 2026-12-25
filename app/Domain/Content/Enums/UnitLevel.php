<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Label jenjang unit (`units.level`). Kolom DB tetap `ENUM` string; kelas ini
 * sumber label/pilihan bersama form dan tabel, bukan cast model.
 */
enum UnitLevel: string
{
    case Tk = 'tk';
    case Sd = 'sd';
    case Smp = 'smp';
    case Smk = 'smk';
    case Pesantren = 'pesantren';

    public function label(): string
    {
        return match ($this) {
            self::Tk => 'TK',
            self::Sd => 'SD',
            self::Smp => 'SMP',
            self::Smk => 'SMK',
            self::Pesantren => 'Pesantren',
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
