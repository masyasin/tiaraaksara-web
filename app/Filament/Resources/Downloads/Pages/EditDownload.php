<?php

declare(strict_types=1);

namespace App\Filament\Resources\Downloads\Pages;

use App\Filament\Resources\Concerns\EditPortalRecord;
use App\Filament\Resources\Downloads\DownloadResource;

final class EditDownload extends EditPortalRecord
{
    protected static string $resource = DownloadResource::class;
}
