<?php

declare(strict_types=1);

namespace App\Domain\Content\Concerns;

use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Models\ContentRevision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Mesin revisi untuk model konten (ADR-005, BR-003, 04 §7).
 *
 * Tabel konten selalu berisi versi **terbit**. Perubahan yang belum disetujui
 * disimpan sebagai `ContentRevision` berstatus `submitted` berupa snapshot
 * JSON yang memuat atribut model, relasi pivot, dan id media.
 *
 * Trait ini sengaja **tidak** menyediakan `save()` pintar: pemanggil wajib
 * memilih `submitRevision()` (non-penerbit) atau menyimpan langsung lewat
 * `publishDirectly()` (penerbit). Menyembunyikan keputusan itu di dalam
 * `save()` membuat alur persetujuan tidak dapat diuji dan mudah terlewat.
 *
 * Anotasi `$entity` pada Action revisi memakai `Model&RevisionableModel`,
 * sehingga Larastan mengenali metode trait lewat kontrak `RevisionableModel`.
 *
 * @phpstan-require-extends Model
 */
trait Revisionable
{
    /**
     * Alias morph pendek sesuai 04 §5.2 (`faq`, `post`, ...).
     */
    abstract public static function revisionAlias(): string;

    /**
     * Nama kolom yang tidak ikut snapshot: kolom teknis yang diatur mesin
     * (id, stempel waktu, optimistic lock, pelaku audit).
     *
     * @return list<string>
     */
    protected function revisionExcludedAttributes(): array
    {
        return [
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
            'lock_version',
            'created_by',
            'updated_by',
        ];
    }

    /**
     * Relasi pivot yang ikut snapshot beserta kolom yang disimpan.
     *
     * Contoh pada `Facility`: `['units' => ['unit_id', 'sort_order']]`.
     * Kosongkan bila model tidak punya pivot.
     *
     * @return array<string, list<string>>
     */
    protected function revisionPivotRelations(): array
    {
        return [];
    }

    /**
     * Relasi media library yang id-nya ikut snapshot (T-013).
     *
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [];
    }

    /**
     * Unit pemilik konten untuk scope revisi; `null` = konten yayasan.
     */
    public function revisionUnitId(): ?int
    {
        $unitId = $this->getAttribute('unit_id');

        return $unitId === null ? null : (int) $unitId;
    }

    /**
     * @return MorphMany<ContentRevision, $this>
     */
    public function revisions(): MorphMany
    {
        return $this->morphMany(ContentRevision::class, 'revisable');
    }

    /**
     * Snapshot lengkap untuk disimpan di `content_revisions.snapshot`.
     *
     * @return array{attributes: array<string, mixed>, pivots: array<string, list<array<string, mixed>>>, media: array<string, list<int>>}
     */
    public function buildRevisionSnapshot(): array
    {
        $excluded = $this->revisionExcludedAttributes();

        $attributes = array_filter(
            $this->getAttributes(),
            static fn (string $key): bool => ! in_array($key, $excluded, true),
            ARRAY_FILTER_USE_KEY,
        );

        $pivots = [];

        foreach ($this->revisionPivotRelations() as $relation => $columns) {
            /** @var Model $related */
            $related = $this->{$relation}()->getRelated();
            $keyName = $related->getKeyName();

            $pivots[$relation] = $this->{$relation}()
                ->get()
                ->map(static function (Model $row) use ($keyName, $columns): array {
                    $values = [(string) $row->getKey()];

                    foreach ($columns as $column) {
                        $values[] = $row->getAttribute($column);
                    }

                    return array_combine([$keyName, ...$columns], $values) ?: [];
                })
                ->all();
        }

        $media = [];

        foreach ($this->revisionMediaRelations() as $relation) {
            /** @var list<int> $ids */
            $ids = $this->{$relation}()
                ->get()
                ->map(static fn (Model $row): int => (int) $row->getKey())
                ->all();

            $media[$relation] = $ids;
        }

        return [
            'attributes' => $attributes,
            'pivots' => $pivots,
            'media' => $media,
        ];
    }

    /**
     * Terapkan snapshot ke model **tanpa menyimpan** (04 §7). Pemanggil yang
     * menyimpan agar transaksi persetujuan tetap memegang kendali.
     *
     * `lock_version` hanya dinaikkan bila tabel memang punya kolom itu
     * (`unit_programs` tidak punya, 04 §5.2), sehingga optimistic lock BR-006
     * tetap benar untuk kedua jenis tabel.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function applyRevisionSnapshot(array $snapshot): void
    {
        $attributes = $snapshot['attributes'] ?? [];

        if (is_array($attributes)) {
            /** @var array<string, mixed> $attributes */
            $this->fill($attributes);
        }

        if ($this->hasAttribute('lock_version')) {
            $this->setAttribute('lock_version', (int) $this->getAttribute('lock_version') + 1);
        }
    }

    /**
     * Sinkronkan relasi pivot dan media sesuai snapshot (04 §7).
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function syncRevisionRelations(array $snapshot): void
    {
        $pivots = $snapshot['pivots'] ?? [];

        if (is_array($pivots)) {
            foreach ($pivots as $relation => $rows) {
                if (! is_string($relation) || ! is_array($rows)) {
                    continue;
                }

                /** @var Model $related */
                $related = $this->{$relation}()->getRelated();
                $keyName = $related->getKeyName();

                $sync = [];

                foreach ($rows as $row) {
                    if (! is_array($row) || ! array_key_exists($keyName, $row)) {
                        continue;
                    }

                    /** @var array<string, mixed> $row */
                    $id = (int) $row[$keyName];
                    unset($row[$keyName]);
                    $sync[$id] = $row;
                }

                $this->{$relation}()->sync($sync);
            }
        }

        $media = $snapshot['media'] ?? [];

        if (is_array($media)) {
            foreach ($media as $relation => $ids) {
                if (! is_string($relation) || ! is_array($ids)) {
                    continue;
                }

                $this->{$relation}()->sync(array_map(static fn (mixed $id): int => (int) $id, $ids));
            }
        }
    }

    /**
     * Buat revisi menunggu persetujuan untuk perubahan model ini (BR-003).
     */
    public function submitRevision(
        int $submittedBy,
        RevisionAction $action = RevisionAction::Update,
        ?string $note = null,
    ): ContentRevision {
        return ContentRevision::query()->create([
            'revisable_type' => static::revisionAlias(),
            'revisable_id' => $this->getKey(),
            'unit_id' => $this->revisionUnitId(),
            'action' => $action,
            'status' => 'submitted',
            'base_lock_version' => $this->hasAttribute('lock_version')
                ? (int) $this->getAttribute('lock_version')
                : null,
            'snapshot' => $this->buildRevisionSnapshot(),
            'note' => $note,
            'submitted_by' => $submittedBy,
        ]);
    }

    /**
     * Registrasi alias morph pendek di boot agar `morphTo()` pada
     * `ContentRevision` menemukan kelas model ini.
     */
    public static function bootRevisionable(): void
    {
        Relation::morphMap([static::revisionAlias() => static::class], false);
    }
}
