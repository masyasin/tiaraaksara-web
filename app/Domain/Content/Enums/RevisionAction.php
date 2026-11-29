<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/**
 * Jenis aksi revisi 04 §5.2 (`content_revisions.action`).
 */
enum RevisionAction: string
{
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Publish = 'publish';
    case Unpublish = 'unpublish';
    case Rollback = 'rollback';

    public function label(): string
    {
        return match ($this) {
            self::Create => 'Tambah',
            self::Update => 'Ubah',
            self::Delete => 'Hapus',
            self::Publish => 'Terbitkan',
            self::Unpublish => 'Tarik dari situs',
            self::Rollback => 'Pulihkan versi',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $action): string => $action->value, self::cases());
    }
}
