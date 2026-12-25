<?php

declare(strict_types=1);

namespace App\Domain\Content\Concerns;

use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Models\ContentRevision;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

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
     * Nama koleksi media library yang id-nya ikut snapshot (T-013).
     *
     * Diisi model berpoto lewat `UsesPhotoCollections`; model tanpa foto
     * memakai default kosong.
     *
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [];
    }

    /**
     * Media per koleksi untuk snapshot revisi.
     *
     * @param  list<string>  $relations
     * @return array<string, EloquentCollection<int, Media>>
     */
    public function revisionMediaRecords(array $relations): array
    {
        $records = [];

        foreach ($relations as $collection) {
            if ($this instanceof HasMedia) {
                /** @var list<Media> $items */
                $items = $this->getMedia($collection)->all();
                $records[$collection] = new EloquentCollection($items);

                continue;
            }

            $records[$collection] = new EloquentCollection;
        }

        return $records;
    }

    /**
     * Samakan koleksi media dengan snapshot revisi. Media milik model lain
     * tidak pernah dipindahkan ke sini, sehingga snapshot tidak bisa dipakai
     * mengambil alih berkas entitas lain.
     *
     * @param  array<string, mixed>  $media
     */
    public function syncRevisionMedia(array $media): void
    {
        if (! $this instanceof HasMedia) {
            return;
        }

        foreach ($media as $collection => $ids) {
            if (! is_string($collection) || ! is_array($ids)) {
                continue;
            }

            $wanted = array_values(array_map(static fn (mixed $id): int => (int) $id, $ids));

            foreach ($this->getMedia($collection) as $item) {
                if (! in_array((int) $item->getKey(), $wanted, true)) {
                    $item->delete();
                }
            }

            foreach ($wanted as $position => $id) {
                $existing = $this->getMedia($collection)->firstWhere('id', $id);

                if ($existing !== null) {
                    if ((int) $existing->order_column !== $position + 1) {
                        $existing->order_column = $position + 1;
                        $existing->save();
                    }

                    continue;
                }

                $orphan = Media::query()
                    ->whereKey($id)
                    ->where('model_type', $this->getMorphClass())
                    ->where('model_id', $this->getKey())
                    ->first();

                if ($orphan === null) {
                    continue;
                }

                $orphan->collection_name = $collection;
                $orphan->order_column = $position + 1;
                $orphan->save();
            }
        }
    }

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

        foreach ($this->revisionMediaRelations() as $collection) {
            $items = $this->revisionMediaRecords([$collection])[$collection] ?? new EloquentCollection;

            $media[$collection] = collect($items)
                ->map(static fn (Model $row): int => (int) $row->getKey())
                ->values()
                ->all();
        }

        return [
            'attributes' => $attributes,
            'pivots' => $pivots,
            'media' => $media,
        ];
    }

    /**
     * Snapshot untuk pengajuan yang belum disetujui: atribut dari form dan
     * pilihan relasi pivot dari form, **tanpa** menyentuh tabel konten.
     *
     * Dipakai jalur "Ajukan perubahan" pada konten multi-unit: pilihan unit
     * harus ikut snapshot, tetapi pivot terbit tidak boleh berubah sebelum
     * revisi disetujui (BR-003, BR-014).
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, list<int>>  $pivotIds
     * @return array{attributes: array<string, mixed>, pivots: array<string, list<array<string, mixed>>>, media: array<string, list<int>>}
     */
    public function buildSubmissionSnapshot(array $attributes, array $pivotIds = []): array
    {
        $snapshot = $this->buildRevisionSnapshot();
        $snapshot['attributes'] = array_merge($snapshot['attributes'], $attributes);

        foreach ($this->revisionPivotRelations() as $relation => $columns) {
            if (! array_key_exists($relation, $pivotIds)) {
                continue;
            }

            /** @var Model $related */
            $related = $this->{$relation}()->getRelated();
            $keyName = $related->getKeyName();

            $snapshot['pivots'][$relation] = array_map(
                static fn (int $id): array => [$keyName => $id] + array_fill_keys($columns, 0),
                $pivotIds[$relation],
            );
        }

        return $snapshot;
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
            foreach ($attributes as $key => $value) {
                // Snapshot memuat nilai mentah; string JSON yang diisikan lagi
                // ke kolom ber-cast array akan ter-encode dua kali.
                if (is_string($value) && $this->isJsonCastable($key) && is_array($decoded = json_decode($value, true))) {
                    $attributes[$key] = $decoded;
                }
            }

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
            $this->syncRevisionMedia($media);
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
}
