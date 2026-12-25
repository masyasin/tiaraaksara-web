<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Access\Support\RevisionScopeGuard;
use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Exceptions\RevisionException;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Notifications\RevisionApproved;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Rollback ke revisi lama (BR-003, FR-022).
 *
 * BR-003: "Rollback = membuat revisi baru dari snapshot lama lalu langsung
 * disetujui oleh penerbit." Jadi riwayat tetap append-only — snapshot lama
 * **tidak** diterapkan diam-diam tanpa jejak.
 */
final class RollbackRevision
{
    public function __construct(
        private readonly Audit $audit,
        private readonly ApplyRevisionSnapshot $apply,
    ) {}

    public function handle(ContentRevision $source, User $publisher): ContentRevision
    {
        return DB::transaction(function () use ($source, $publisher): ContentRevision {
            /** @var ContentRevision|null $locked */
            $locked = ContentRevision::query()
                ->withoutGlobalScopes()
                ->whereKey($source->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked instanceof ContentRevision) {
                throw RevisionException::alreadyReviewed('tidak ditemukan');
            }

            if ($locked->revisable_id === null) {
                throw RevisionException::wrongAction(RevisionAction::Rollback->value);
            }

            $modelClass = $this->resolveModelClass($locked->revisable_type);

            /** @var Model|null $current */
            $current = $modelClass::query()
                ->withoutGlobalScopes()
                ->whereKey($locked->revisable_id)
                ->lockForUpdate()
                ->first();

            if (! $current instanceof Model || ! $current instanceof RevisionableModel) {
                throw RevisionException::alreadyReviewed('entitas tidak ditemukan');
            }

            if (! RevisionScopeGuard::allows($publisher, $locked, $current)) {
                throw RevisionException::outOfScope();
            }

            $snapshot = $locked->snapshotData();

            $this->apply->handle($current, $snapshot, (int) $publisher->getKey());

            $now = now();

            // Revisi baru dari snapshot lama, langsung disetujui penerbit (BR-003).
            $revision = ContentRevision::query()->create([
                'revisable_type' => $locked->revisable_type,
                'revisable_id' => $locked->revisable_id,
                'unit_id' => $locked->unit_id,
                'action' => RevisionAction::Rollback,
                'status' => RevisionStatus::Approved,
                'base_lock_version' => $locked->base_lock_version,
                'snapshot' => $snapshot,
                'submitted_by' => $publisher->getKey(),
                'reviewed_by' => $publisher->getKey(),
                'reviewed_at' => $now,
            ]);

            $this->audit->record(
                'content.rolled_back',
                actorId: (int) $publisher->getKey(),
                entityType: $locked->revisable_type,
                entityId: $locked->revisable_id,
                unitId: $locked->unit_id,
                after: [
                    'revision_id' => $revision->getKey(),
                    'restored_from' => $locked->getKey(),
                    'lock_version' => $current->getAttribute('lock_version'),
                ],
            );

            RevisionApproved::send($revision);

            return $revision;
        });
    }

    /**
     * Kelas model dari alias morph pendek 04 §5.2.
     *
     * @return class-string<Model>
     */
    private function resolveModelClass(string $alias): string
    {
        $class = ContentRevision::MORPH_MAP[$alias] ?? null;

        if (! is_string($class)) {
            throw RevisionException::wrongAction($alias);
        }

        return $class;
    }
}
