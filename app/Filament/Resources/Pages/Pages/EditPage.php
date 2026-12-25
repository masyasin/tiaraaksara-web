<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Concerns\EditPortalRecord;
use App\Filament\Resources\Pages\PageResource;

final class EditPage extends EditPortalRecord
{
    protected static string $resource = PageResource::class;
}
