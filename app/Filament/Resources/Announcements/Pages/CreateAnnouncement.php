<?php

declare(strict_types=1);

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Concerns\CreateContentRecord;

final class CreateAnnouncement extends CreateContentRecord
{
    use WarnsPopupClash;

    protected static string $resource = AnnouncementResource::class;

    protected function afterCreate(): void
    {
        $this->warnPopupClash();
    }
}
