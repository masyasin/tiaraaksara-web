<?php

declare(strict_types=1);

namespace App\Domain\Content\Notifications;

use App\Domain\Content\Models\ContentRevision;
use App\Models\User;

/**
 * Mengabari pengaju bahwa revisinya digantikan revisi lain yang disetujui
 * (BR-003: "revisi `submitted` lain ... menjadi `superseded` dan pengajunya
 * diberi tahu").
 */
final class RevisionSuperseded extends RevisionNotification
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
        return 'Revisi digantikan';
    }

    protected function body(ContentRevision $revision): string
    {
        return 'Revisi Anda pada '.$this->subject($revision).' digantikan revisi lain yang disetujui.';
    }

    protected function status(): string
    {
        return 'info';
    }
}
