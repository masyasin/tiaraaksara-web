<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Status revisi 04 §5.2 (`content_revisions.status`).
 *
 * Alur 06 §6: submitted → approved | rejected | superseded.
 */
enum RevisionStatus: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Superseded => 'Digantikan revisi lain',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
