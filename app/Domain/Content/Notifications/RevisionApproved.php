<?php

declare(strict_types=1);

namespace App\Domain\Content\Notifications;

use App\Domain\Content\Models\ContentRevision;
use App\Models\User;

/**
 * Mengabari pengaju bahwa revisinya disetujui (07 §8.3: "Perubahan Anda pada
 * {judul} sudah tayang.").
 */
final class RevisionApproved extends RevisionNotification
{
    public static function send(ContentRevision $revision): void
    {
        $submitter = User::query()->find($revision->submitted_by);

        if (! $submitter instanceof User) {
            return;
        }

        (new self)->sendTo($revision, $submitter);
    }

    protected function title(ContentRevision $revision): string
    {
        return 'Perubahan sudah tayang';
    }

    protected function body(ContentRevision $revision): string
    {
        return 'Perubahan Anda pada '.$this->subject($revision).' sudah tayang.';
    }

    protected function status(): string
    {
        return 'success';
    }
}
