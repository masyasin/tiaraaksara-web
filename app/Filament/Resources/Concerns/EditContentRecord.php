<?php

declare(strict_types=1);

namespace App\Filament\Resources\Concerns;

use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Support\LiveContent;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit halaman konten dengan dua jalur simpan (05 §3.4, ADR-005):
 * pemegang `content.publish` pada scope konten menyimpan langsung + revisi
 * `approved`; pengguna lain mengajukan revisi `submitted` tanpa menyentuh
 * tabel konten.
 *
 * Konten multi-unit menambahkan nama relasi pivot lewat
 * `snapshotRelationKeys()` agar pilihan unit ikut snapshot (BR-014) tanpa
 * mengubah pivot terbit sebelum disetujui.
 */
abstract class EditContentRecord extends EditRecord
{
    use GuardsStaleContent;

    /**
     * Nama relasi pivot yang nilainya berasal dari form (mis. `units`).
     *
     * @return list<string>
     */
    protected function snapshotRelationKeys(): array
    {
        return [];
    }

    protected function getFormActions(): array
    {
        $actions = parent::getFormActions();

        if ($this->canPublish()) {
            return $actions;
        }

        foreach ($actions as $action) {
            if ($action instanceof Action && $action->getName() === 'save') {
                $action->label('Ajukan perubahan');
            }
        }

        return $actions;
    }

    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        $record = $this->getRecord();
        $user = auth()->user();

        if (! $record instanceof RevisionableModel || ! $user instanceof User) {
            parent::save($shouldRedirect, $shouldSendSavedNotification);

            return;
        }

        $this->saveUnlessStale(function () use ($record, $user, $shouldRedirect, $shouldSendSavedNotification): void {
            if (! $user->can('publish', $record)) {
                $this->submitContentForReview($record, $user);

                return;
            }

            parent::save($shouldRedirect, $shouldSendSavedNotification);

            $this->recordApprovedRevision($record, $user);
        });
    }

    private function canPublish(): bool
    {
        $record = $this->getRecord();
        $user = auth()->user();

        return $record instanceof RevisionableModel
            && $user instanceof User
            && $user->can('publish', $record);
    }

    private function submitContentForReview(Model&RevisionableModel $record, User $user): void
    {
        // `getState()` bawaan menyimpan unggahan dan relasi begitu form
        // dibaca. Pada konten tayang itu berarti situs berubah sebelum
        // disetujui, jadi kaitnya dimatikan. Draf belum tampil di situs,
        // sehingga unggahannya tetap disimpan.
        /** @var array<string, mixed> $data */
        $data = $this->form->getState(shouldCallHooksBefore: ! LiveContent::isLive($record));

        $pivotIds = [];

        foreach ($this->snapshotRelationKeys() as $relation) {
            // Relasi tidak ikut di `$data` bila kait dimatikan; ambil dari
            // state form yang barusan lolos validasi.
            $selected = $this->data[$relation] ?? [];
            unset($data[$relation]);

            $pivotIds[$relation] = array_values(array_map(
                static fn (mixed $id): int => (int) $id,
                is_array($selected) ? $selected : [],
            ));
        }

        /** @var array<string, mixed> $attributes */
        $attributes = array_intersect_key($data, array_flip($record->getFillable()));

        $snapshot = $record->buildSubmissionSnapshot($attributes, $pivotIds);

        $record->fill($attributes);

        app(SubmitRevision::class)->handle($record, $user, snapshot: $snapshot);

        Notification::make()
            ->title('Perubahan diajukan untuk ditinjau')
            ->body('Konten situs belum berubah sampai disetujui peninjau.')
            ->success()
            ->send();

        $this->redirect(static::getResource()::getUrl('index', panel: 'admin'));
    }

    private function recordApprovedRevision(Model&RevisionableModel $record, User $user): void
    {
        $record->refresh();

        ContentRevision::query()->create([
            'revisable_type' => $record::revisionAlias(),
            'revisable_id' => $record->getKey(),
            'unit_id' => $record->revisionUnitId(),
            'action' => RevisionAction::Update,
            'status' => 'approved',
            'base_lock_version' => $record->hasAttribute('lock_version')
                ? (int) $record->getAttribute('lock_version')
                : null,
            'snapshot' => $record->buildRevisionSnapshot(),
            'note' => 'Disimpan langsung oleh penerbit.',
            'submitted_by' => $user->getKey(),
            'reviewed_by' => $user->getKey(),
            'reviewed_at' => now(),
        ]);
    }
}
