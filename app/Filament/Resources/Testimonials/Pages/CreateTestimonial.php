<?php

declare(strict_types=1);

namespace App\Filament\Resources\Testimonials\Pages;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PublishStatus;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

final class CreateTestimonial extends CreateRecord
{
    protected static string $resource = TestimonialResource::class;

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
            $data['status'] = PublishStatus::Draft->value;
        }

        return $data;
    }
}
