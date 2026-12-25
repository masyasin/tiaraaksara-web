<?php

declare(strict_types=1);

namespace App\Filament\Resources\Announcements\Pages;

use App\Domain\Content\Enums\AnnouncementType;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Announcement;
use App\Filament\Resources\Announcements\Schemas\AnnouncementForm;
use Filament\Notifications\Notification;

/**
 * Sesudah popup tayang disimpan, beri tahu bila ada popup lain yang bentrok.
 * Notifikasi menetap: kotak di form bisa berada di luar layar.
 */
trait WarnsPopupClash
{
    private function warnPopupClash(): void
    {
        $record = $this->getRecord();

        if (! $record instanceof Announcement
            || $record->type !== AnnouncementType::Popup
            || $record->status !== PublishStatus::Published
            || ! $record->is_active) {
            return;
        }

        $message = AnnouncementForm::clashMessage($record);

        if ($message === null) {
            return;
        }

        Notification::make()
            ->title(AnnouncementForm::CLASH_TITLE)
            ->body($message->toHtml())
            ->warning()
            ->persistent()
            ->send();
    }
}
