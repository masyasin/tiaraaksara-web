<?php

declare(strict_types=1);

namespace App\Domain\Content\Notifications;

use App\Domain\Content\Models\ContentRevision;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Dasar notifikasi revisi ke kotak notifikasi panel (07 §8.3).
 *
 * Memakai `Filament\Notifications\Notification` lewat jalur `database`, yang
 * menandai `format = filament` sehingga muncul di lonceng panel admin.
 */
abstract class RevisionNotification
{
    abstract protected function title(ContentRevision $revision): string;

    abstract protected function body(ContentRevision $revision): string;

    abstract protected function status(): string;

    /**
     * Label entitas untuk pesan; memakai `{judul}` pada 07 §8.3.
     */
    protected function subject(ContentRevision $revision): string
    {
        $snapshot = $revision->snapshotData();
        $attributes = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];

        foreach (['title', 'question', 'name', 'person_name', 'slug'] as $key) {
            $value = $attributes[$key] ?? null;

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return 'konten #'.$revision->revisable_id;
    }

    /**
     * @param  Collection<int, User>|User  $recipients
     */
    protected function sendTo(ContentRevision $revision, Collection|User $recipients): void
    {
        $notification = Notification::make()
            ->title($this->title($revision))
            ->body($this->body($revision))
            ->status($this->status())
            ->persistent();

        $notification->sendToDatabase($recipients);
    }
}
