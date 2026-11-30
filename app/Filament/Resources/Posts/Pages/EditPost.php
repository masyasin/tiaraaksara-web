<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Concerns\EditContentRecord;
use App\Filament\Resources\Posts\PostResource;

final class EditPost extends EditContentRecord
{
    protected static string $resource = PostResource::class;

    protected function snapshotRelationKeys(): array
    {
        return ['units'];
    }
}
