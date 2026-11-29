<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks\Pages;

use App\Filament\Resources\PortalBlocks\PortalBlockResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListPortalBlocks extends ListRecords
{
    protected static string $resource = PortalBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
