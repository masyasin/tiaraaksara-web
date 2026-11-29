<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Content\Contracts\RevisionableModel;
use Illuminate\Database\Eloquent\Model;

/**
 * Menerapkan snapshot revisi ke satu baris konten (04 §7 langkah 3–4).
 *
 * Dipakai `ApproveRevision` dan `RollbackRevision` agar kedua jalur menulis
 * dengan aturan yang persis sama: atribut dari snapshot, `lock_version`
 * naik satu, `updated_by` = pelaku.
 */
final class ApplyRevisionSnapshot
{
    /**
     * @param  Model&RevisionableModel  $entity
     * @param  array<string, mixed>  $snapshot
     */
    public function handle(Model $entity, array $snapshot, int $actorId): Model
    {
        $entity->applyRevisionSnapshot($snapshot);

        if ($entity->hasAttribute('updated_by')) {
            $entity->setAttribute('updated_by', $actorId);
        }

        $entity->save();

        $entity->syncRevisionRelations($snapshot);

        return $entity;
    }
}
