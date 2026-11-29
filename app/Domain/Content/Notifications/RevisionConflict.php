<?php

declare(strict_types=1);

namespace App\Domain\Content\Notifications;

use App\Domain\Content\Models\ContentRevision;
use App\Models\User;

/**
 * BR-006: persetujuan gagal karena konten sudah berubah; revisi tetap
 * `submitted` dan peninjau diberi tahu (07 §8.3 baris Konflik).
 */
final class RevisionConflict extends RevisionNotification
{
    public static function send(ContentRevision $revision, User $reviewer): void
    {
        (new self)->sendTo($revision, $reviewer);
    }

    protected function title(ContentRevision $revision): string
    {
        return 'Konten sudah berubah';
    }

    protected function body(ContentRevision $revision): string
    {
        return 'Konten sudah diubah orang lain sejak revisi ini dibuat. Buka versi terbaru lalu ajukan ulang.';
    }

    protected function status(): string
    {
        return 'danger';
    }
}
