<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Pages;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PublishStatus;
use App\Filament\Resources\Faqs\FaqResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

final class CreateFaq extends CreateRecord
{
    protected static string $resource = FaqResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        $data['created_by'] = $user instanceof User ? $user->getKey() : null;
        $data['updated_by'] = $data['created_by'];

        // Pengguna tanpa hak terbit selalu membuat draf; konten situs hanya
        // berubah lewat persetujuan (ADR-005).
        if (! $user instanceof User || ! $user->can(Permission::ContentPublish->value)) {
            $data['status'] = PublishStatus::Draft->value;
        }

        return $data;
    }
}
