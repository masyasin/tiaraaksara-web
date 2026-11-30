<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PostStatus;
use App\Filament\Resources\Posts\PostResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

final class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        $data['created_by'] = $user instanceof User ? $user->getKey() : null;
        $data['updated_by'] = $data['created_by'];

        if (! $user instanceof User || ! $user->can(Permission::ContentPublish->value)) {
            $data['status'] = PostStatus::Draft->value;
        }

        return $data;
    }
}
