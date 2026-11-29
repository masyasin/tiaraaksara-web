<?php

declare(strict_types=1);

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Concerns\EditContentRecord;
use App\Filament\Resources\Testimonials\TestimonialResource;

final class EditTestimonial extends EditContentRecord
{
    protected static string $resource = TestimonialResource::class;

    protected function snapshotRelationKeys(): array
    {
        return ['units'];
    }
}
