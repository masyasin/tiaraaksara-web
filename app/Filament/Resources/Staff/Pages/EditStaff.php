<?php

declare(strict_types=1);

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Concerns\EditPortalRecord;
use App\Filament\Resources\Staff\StaffResource;

final class EditStaff extends EditPortalRecord
{
    protected static string $resource = StaffResource::class;

    protected function snapshotRelationKeys(): array
    {
        return ['units'];
    }
}
