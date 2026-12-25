<?php

declare(strict_types=1);

namespace App\Filament\Resources\Albums\Pages;

use App\Filament\Resources\Albums\AlbumResource;
use App\Filament\Resources\Concerns\EditPortalRecord;

final class EditAlbum extends EditPortalRecord
{
    protected static string $resource = AlbumResource::class;
}
