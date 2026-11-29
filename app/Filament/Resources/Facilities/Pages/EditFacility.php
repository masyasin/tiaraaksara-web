<?php

declare(strict_types=1);

namespace App\Filament\Resources\Facilities\Pages;

use App\Filament\Resources\Concerns\EditContentRecord;
use App\Filament\Resources\Facilities\FacilityResource;

final class EditFacility extends EditContentRecord
{
    protected static string $resource = FacilityResource::class;

    protected function snapshotRelationKeys(): array
    {
        return ['units'];
    }
}
