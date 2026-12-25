<?php

declare(strict_types=1);

namespace App\Filament\Resources\Downloads\Pages;

use App\Filament\Resources\Concerns\CreateContentRecord;
use App\Filament\Resources\Downloads\DownloadResource;

final class CreateDownload extends CreateContentRecord
{
    protected static string $resource = DownloadResource::class;
}
