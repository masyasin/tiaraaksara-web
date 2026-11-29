<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Status publikasi konten sederhana (`faqs`, `facilities`, `content_blocks`,
 * `unit_programs` pada 04 §5.2).
 */
enum PublishStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Terbit',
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
