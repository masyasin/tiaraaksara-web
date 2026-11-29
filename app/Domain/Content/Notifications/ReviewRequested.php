<?php

declare(strict_types=1);

namespace App\Domain\Content\Notifications;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\ContentRevision;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Mengabari peninjau bahwa ada revisi menunggu (07 §8.3: "Perubahan
 * diajukan. Peninjau akan diberi tahu.").
 *
 * Penerima: pengguna aktif pemegang `content.publish` yang unitnya mencakup
 * scope revisi (06 §1.3, 06 §6). Pengaju sendiri tidak dikirimi.
 */
final class ReviewRequested extends RevisionNotification
{
    public static function send(ContentRevision $revision): void
    {
        $recipients = self::reviewersFor($revision);

        if ($recipients->isEmpty()) {
            return;
        }

        (new self)->sendTo($revision, $recipients);
    }

    /**
     * @return Collection<int, User>
     */
    private static function reviewersFor(ContentRevision $revision): Collection
    {
        return User::query()
            ->where('status', 'active')
            ->whereKeyNot($revision->submitted_by)
            ->get()
            ->filter(static fn (User $user): bool => $user->can(Permission::ContentPublish->value)
                && $user->inScope($revision->unit_id))
            ->values();
    }

    protected function title(ContentRevision $revision): string
    {
        return 'Revisi menunggu persetujuan';
    }

    protected function body(ContentRevision $revision): string
    {
        return $this->subject($revision).' diajukan untuk disetujui.';
    }

    protected function status(): string
    {
        return 'warning';
    }
}
