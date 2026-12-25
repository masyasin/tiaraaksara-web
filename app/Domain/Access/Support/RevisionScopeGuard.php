<?php

declare(strict_types=1);

namespace App\Domain\Access\Support;

use App\Domain\Access\Contracts\MultiUnitContent;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Models\ContentRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Scope unit untuk meninjau revisi (06 §1.3, §1.5, BR-014).
 *
 * `content_revisions.unit_id` hanya satu nilai, sedangkan revisi bisa
 * menyangkut beberapa unit (pivot) atau memindahkan `unit_id`. Peninjau wajib
 * mencakup keadaan konten **sekarang** dan keadaan di **snapshot**; konten
 * tanpa unit = konten yayasan, hanya pemegang `all_units` (06 §1.4).
 */
final class RevisionScopeGuard
{
    /**
     * @param  Model|null  $entity  baris yang sudah dikunci; bila kosong dibaca tanpa global scope
     */
    public static function allows(User $user, ContentRevision $revision, ?Model $entity = null): bool
    {
        if (! $user->inScope($revision->unit_id)) {
            return false;
        }

        // Relasi `revisable` tersaring scope peninjau, jadi tidak dipakai di sini.
        $entity ??= self::entityOf($revision);

        if ($entity !== null && ! self::coversEntity($user, $entity)) {
            return false;
        }

        return self::coversSnapshot($user, $revision->snapshotData(), $entity);
    }

    private static function entityOf(ContentRevision $revision): ?Model
    {
        $class = ContentRevision::MORPH_MAP[$revision->revisable_type] ?? null;

        if (! is_string($class) || $revision->revisable_id === null) {
            return null;
        }

        return $class::query()->withoutGlobalScopes()->whereKey($revision->revisable_id)->first();
    }

    private static function coversEntity(User $user, Model $entity): bool
    {
        if ($entity instanceof MultiUnitContent) {
            return MultiUnitScopeGuard::allInScope($user, $entity);
        }

        return $entity instanceof RevisionableModel && $user->inScope($entity->revisionUnitId());
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private static function coversSnapshot(User $user, array $snapshot, ?Model $entity): bool
    {
        $pivots = $snapshot['pivots'] ?? null;
        $rows = is_array($pivots) ? ($pivots['units'] ?? null) : null;

        if ($entity instanceof MultiUnitContent && is_array($rows)) {
            // Sama seperti `syncRevisionRelations`: hanya baris berkunci `id`.
            $unitIds = [];

            foreach ($rows as $row) {
                if (is_array($row) && array_key_exists('id', $row)) {
                    $unitIds[] = (int) $row['id'];
                }
            }

            if ($unitIds === []) {
                return $user->all_units;
            }

            return array_all($unitIds, static fn (int $id): bool => $user->inScope($id));
        }

        $attributes = $snapshot['attributes'] ?? null;

        if (! is_array($attributes) || ! array_key_exists('unit_id', $attributes)) {
            return true;
        }

        $target = $attributes['unit_id'];

        return $user->inScope($target === null || $target === '' ? null : (int) $target);
    }
}
