<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Content\Support\LiveContent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Kunci untuk kolom yang tidak bisa dibawa usulan revisi (unggahan foto dan
 * relasi program): tanpa kunci, isian pengguna tanpa hak terbit pada konten
 * tayang akan hilang tanpa pemberitahuan.
 */
final class LiveContentLock
{
    public const PHOTO_HELP = 'Foto konten yang sudah tayang hanya bisa diganti oleh penerbit.';

    public static function applies(?Model $record): bool
    {
        $user = auth()->user();

        return $record !== null
            && LiveContent::isLive($record)
            && ! ($user instanceof User && $user->can('publish', $record));
    }
}
