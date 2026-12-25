<?php

declare(strict_types=1);

namespace App\Filament\Resources\Albums\Pages;

use App\Filament\Resources\Albums\AlbumResource;
use App\Filament\Resources\Concerns\CreateContentRecord;

final class CreateAlbum extends CreateContentRecord
{
    protected static string $resource = AlbumResource::class;
}
