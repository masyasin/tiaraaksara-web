<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks\Pages;

use App\Filament\Resources\Concerns\EditContentRecord;
use App\Filament\Resources\PortalBlocks\PortalBlockResource;
use Filament\Actions\DeleteAction;

final class EditPortalBlock extends EditContentRecord
{
    protected static string $resource = PortalBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
