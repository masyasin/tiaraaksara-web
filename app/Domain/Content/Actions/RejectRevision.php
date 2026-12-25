<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Access\Support\RevisionScopeGuard;
use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Exceptions\RevisionException;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Notifications\RevisionRejected;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menolak revisi dengan alasan wajib (BR-003: 5–500 karakter).
 *
 * Penolakan tidak menyentuh tabel konten sama sekali; tabel konten tetap
 * berisi versi terbit terakhir.
 */
final class RejectRevision
{
    public function __construct(private readonly Audit $audit) {}

    public function handle(ContentRevision $revision, User $reviewer, string $reason): ContentRevision
    {
        $reason = trim($reason);
        $length = mb_strlen($reason);

        if ($length < 5 || $length > 500) {
            throw RevisionException::reasonRequired();
        }

        return DB::transaction(function () use ($revision, $reviewer, $reason): ContentRevision {
            /** @var ContentRevision|null $locked */
            $locked = ContentRevision::query()
                ->withoutGlobalScopes()
                ->whereKey($revision->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked instanceof ContentRevision) {
                throw RevisionException::alreadyReviewed('tidak ditemukan');
            }

            if ($locked->status !== RevisionStatus::Submitted) {
                throw RevisionException::alreadyReviewed($locked->status->value);
            }

            if (! RevisionScopeGuard::allows($reviewer, $locked)) {
                throw RevisionException::outOfScope();
            }

            $locked->forceFill([
                'status' => RevisionStatus::Rejected,
                'review_note' => $reason,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ])->save();

            $this->audit->record(
                'content.rejected',
                actorId: (int) $reviewer->getKey(),
                entityType: $locked->revisable_type,
                entityId: $locked->revisable_id,
                unitId: $locked->unit_id,
                after: ['revision_id' => $locked->getKey(), 'reason' => $reason],
            );

            RevisionRejected::send($locked);

            return $locked;
        });
    }
}
