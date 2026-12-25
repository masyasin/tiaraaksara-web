<?php

declare(strict_types=1);

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Concerns\CreateContentRecord;
use App\Filament\Resources\Staff\StaffResource;

final class CreateStaff extends CreateContentRecord
{
    protected static string $resource = StaffResource::class;
}
