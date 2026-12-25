<?php

declare(strict_types=1);

namespace App\Filament\Resources\Concerns;

use App\Domain\Content\Enums\PublishStatus;
use App\Filament\Support\ContentFields;
use Filament\Resources\Pages\CreateRecord;

/**
 * Konten baru dari pengguna tanpa hak terbit selalu draf; situs hanya berubah
 * lewat persetujuan (ADR-005).
 */
abstract class CreateContentRecord extends CreateRecord
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        if (! ContentFields::canPublish()) {
            $data['status'] = PublishStatus::Draft->value;
        }

        return $data;
    }
}
