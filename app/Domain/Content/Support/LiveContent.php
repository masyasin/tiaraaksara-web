<?php

declare(strict_types=1);

namespace App\Domain\Content\Support;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;

/**
 * Konten "tayang" adalah semua yang bukan draf, termasuk model tanpa kolom
 * status (halaman unit). Perubahan pada konten tayang oleh pengguna tanpa hak
 * terbit hanya boleh berupa usulan (BR-003, ADR-005).
 */
final class LiveContent
{
    public static function isLive(Model $record): bool
    {
        $status = $record->getAttribute('status');

        return ($status instanceof BackedEnum ? $status->value : $status) !== 'draft';
    }
}
