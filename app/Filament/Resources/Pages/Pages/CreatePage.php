<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Concerns\CreateContentRecord;
use App\Filament\Resources\Pages\PageResource;

final class CreatePage extends CreateContentRecord
{
    protected static string $resource = PageResource::class;
}
