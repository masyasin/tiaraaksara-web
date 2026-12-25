<?php

declare(strict_types=1);

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Concerns\EditPortalRecord;

final class EditAnnouncement extends EditPortalRecord
{
    use WarnsPopupClash;

    protected static string $resource = AnnouncementResource::class;

    protected function afterSave(): void
    {
        $this->warnPopupClash();
    }
}
