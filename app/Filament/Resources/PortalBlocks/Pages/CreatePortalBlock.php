<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks\Pages;

use App\Filament\Resources\PortalBlocks\PortalBlockResource;
use Filament\Resources\Pages\CreateRecord;

final class CreatePortalBlock extends CreateRecord
{
    protected static string $resource = PortalBlockResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['unit_id'] = null;
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
