<?php

declare(strict_types=1);

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Concerns\EditPortalRecord;
use App\Filament\Resources\Events\EventResource;

final class EditEvent extends EditPortalRecord
{
    protected static string $resource = EventResource::class;
}
