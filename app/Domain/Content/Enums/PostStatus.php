<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Status berita 04 §5.2 (`posts.status`). Berbeda dari `PublishStatus`:
 * berita punya `scheduled` (BR-009) dan `archived`.
 */
enum PostStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Scheduled => 'Terjadwal',
            self::Published => 'Terbit',
            self::Archived => 'Arsip',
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
