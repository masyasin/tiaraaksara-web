<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Notifications\ReviewRequested;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Mengajukan revisi untuk konten (BR-003, ADR-005).
 *
 * Satu pengguna hanya boleh punya **satu** revisi `submitted` per entitas:
 * mengajukan ulang memperbarui revisi yang sudah ada (06 §6:
 * `submitted --> submitted : pengaju menyunting ulang`) alih-alih membanjiri
 * antrean peninjau dengan duplikat.
 *
 * Revisi `submitted` **tidak** menyentuh tabel konten maupun cache halaman
 * (BR-010), sehingga situs tidak berubah sampai disetujui.
 */
final class SubmitRevision
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * @param  Model&RevisionableModel  $entity
     * @param  array<string, mixed>|null  $snapshot
     */
    public function handle(
        Model $entity,
        User $submitter,
        RevisionAction $action = RevisionAction::Update,
        ?string $note = null,
        ?array $snapshot = null,
    ): ContentRevision {
        $snapshot ??= $entity->buildRevisionSnapshot();

        return DB::transaction(function () use ($entity, $submitter, $action, $note, $snapshot): ContentRevision {
            // Baca baris konten yang terkunci agar `base_lock_version` mencerminkan
            // keadaan DB, bukan instance pemanggil yang mungkin basi (BR-006).
            /** @var Model|null $current */
            $current = $entity->newQuery()
                ->withoutGlobalScopes()
                ->whereKey($entity->getKey())
                ->lockForUpdate()
                ->first();

            $baseLockVersion = $current instanceof Model && $current->hasAttribute('lock_version')
                ? (int) $current->getAttribute('lock_version')
                : null;

            $existing = ContentRevision::query()
                ->forEntity($entity->revisionAlias(), (int) $entity->getKey())
                ->submitted()
                ->where('submitted_by', $submitter->getKey())
                ->lockForUpdate()
                ->first();

            $attributes = [
                'revisable_type' => $entity->revisionAlias(),
                'revisable_id' => $entity->getKey(),
                'unit_id' => $entity->revisionUnitId(),
                'action' => $action,
                'status' => 'submitted',
                'base_lock_version' => $baseLockVersion,
                'snapshot' => $snapshot,
                'note' => $note,
                'submitted_by' => $submitter->getKey(),
            ];

            if ($existing instanceof ContentRevision) {
                $existing->fill($attributes)->save();
                $revision = $existing;
            } else {
                $revision = ContentRevision::query()->create($attributes);
            }

            $this->audit->record(
                'content.submitted',
                actorId: (int) $submitter->getKey(),
                entityType: 'content_revision',
                entityId: (int) $revision->getKey(),
                unitId: $revision->unit_id,
                after: ['action' => $action->value, 'revisable_type' => $attributes['revisable_type']],
            );

            ReviewRequested::send($revision);

            return $revision;
        });
    }
}
