<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks\Pages;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\ContentBlock;
use App\Filament\Resources\PortalBlocks\PortalBlockResource;
use App\Models\User;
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
        $user = auth()->user();

        if (($data['block_type'] ?? null) !== ContentBlock::TYPE_SECTION) {
            $data['unit_id'] = null;
        }

        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        // Pengguna tanpa hak terbit selalu membuat draf; konten situs hanya
        // berubah lewat persetujuan (ADR-005).
        if (! $user instanceof User || ! $user->can(Permission::ContentPublish->value)) {
            $data['status'] = PublishStatus::Draft->value;
        }

        return $data;
    }
}
