<?php

declare(strict_types=1);

namespace App\Domain\Access\Enums;

/**
 * Grup menu panel admin sesuai 06 §5. Dipakai PanelProvider agar Resource
 * berikutnya (T-015…T-021) hanya merujuk grup yang sudah baku.
 */
enum NavigationGroup: string
{
    case Konten = 'Konten';
    case Persetujuan = 'Persetujuan';
    case Pengaturan = 'Pengaturan';
    case Sistem = 'Sistem';

    /**
     * @return list<string>
     */
    public static function labels(): array
    {
        return array_map(static fn (self $group): string => $group->value, self::cases());
    }
}
