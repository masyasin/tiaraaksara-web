<?php

declare(strict_types=1);

namespace App\Domain\Content\Notifications;

use App\Domain\Content\Models\ContentRevision;
use App\Models\User;

/**
 * Mengabari pengaju bahwa revisinya ditolak beserta alasannya
 * (07 §8.3: "Perubahan pada {judul} dikembalikan: {alasan}").
 */
final class RevisionRejected extends RevisionNotification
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
        return 'Revisi dikembalikan';
    }

    protected function body(ContentRevision $revision): string
    {
        $reason = (string) $revision->review_note;

        return 'Perubahan pada '.$this->subject($revision).' dikembalikan: '.$reason;
    }

    protected function status(): string
    {
        return 'danger';
    }
}
