<?php

declare(strict_types=1);

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Concerns\CreateContentRecord;
use App\Filament\Resources\Events\EventResource;

final class CreateEvent extends CreateContentRecord
{
    protected static string $resource = EventResource::class;
}
