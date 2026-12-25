<?php

declare(strict_types=1);

namespace App\Filament\Resources\Concerns;

use Filament\Actions\DeleteAction;

/**
 * Edit konten portal: dua jalur simpan dari `EditContentRecord`, ditambah hapus
 * yang hanya terlihat oleh penerbit (Policy `delete`).
 */
abstract class EditPortalRecord extends EditContentRecord
{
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
