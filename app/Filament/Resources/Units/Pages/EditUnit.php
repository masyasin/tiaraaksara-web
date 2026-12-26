<?php

declare(strict_types=1);

namespace App\Filament\Resources\Units\Pages;

use App\Domain\Content\Actions\RecordSpmbStatusChange;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Models\ContentRevision;
use App\Filament\Resources\Concerns\GuardsStaleContent;
use App\Filament\Resources\Units\UnitResource;
use App\Models\Unit;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit halaman unit dengan dua jalur simpan (ADR-005, 05 §3.4):
 * pemegang `content.publish` menyimpan langsung + revisi `approved`;
 * pengguna lain mengajukan revisi `submitted` tanpa mengubah konten terbit.
 */
final class EditUnit extends EditRecord
{
    use GuardsStaleContent;

    protected static string $resource = UnitResource::class;

    protected function getHeaderActions(): array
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

        if (! $record instanceof Unit || ! $user instanceof User) {
            parent::save($shouldRedirect, $shouldSendSavedNotification);

            return;
        }

        $this->saveUnlessStale(function () use ($record, $user, $shouldRedirect, $shouldSendSavedNotification): void {
            if (! $user->can('publish', $record)) {
                $this->submitForReview($record, $user);

                return;
            }

            $spmbBefore = RecordSpmbStatusChange::snapshot($record);

            parent::save($shouldRedirect, $shouldSendSavedNotification);

            $this->recordApprovedRevision($record->refresh(), $user);

            app(RecordSpmbStatusChange::class)->handle($record, $spmbBefore, (int) $user->getKey());
        });
    }

    /**
     * Tab Tema hanya memuat sebagian kunci `theme`; kunci tanpa isian
     * (`brand_dark`, `soft_dark`, `accent_text`) harus ikut tersimpan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof Unit && is_array($data['theme'] ?? null)) {
            $data['theme'] = [...(array) $record->theme, ...$data['theme']];
        }

        return $data;
    }

    private function canPublish(): bool
    {
        $record = $this->getRecord();
        $user = auth()->user();

        return $record instanceof Unit && $user instanceof User && $user->can('publish', $record);
    }

    private function submitForReview(Unit $record, User $user): void
    {
        // Halaman unit selalu tayang: kait simpan relasi (foto, program)
        // dimatikan agar pengajuan tidak mengubah situs.
        /** @var array<string, mixed> $data */
        $data = $this->form->getState(shouldCallHooksBefore: false);

        unset($data['programs']);

        $record->fill($this->mutateFormDataBeforeSave($data));

        app(SubmitRevision::class)->handle($record, $user, note: 'Diajukan dari form halaman unit.');

        Notification::make()
            ->title('Perubahan diajukan untuk ditinjau')
            ->body('Konten situs belum berubah sampai disetujui peninjau.')
            ->success()
            ->send();

        $this->redirect(UnitResource::getUrl('index', panel: 'admin'));
    }

    private function recordApprovedRevision(Unit $record, User $user): void
    {
        ContentRevision::query()->create([
            'revisable_type' => $record->revisionAlias(),
            'revisable_id' => $record->getKey(),
            'unit_id' => $record->getKey(),
            'action' => RevisionAction::Update,
            'status' => 'approved',
            'base_lock_version' => $record->lock_version,
            'snapshot' => $record->buildRevisionSnapshot(),
            'note' => 'Disimpan langsung oleh penerbit.',
            'submitted_by' => $user->getKey(),
            'reviewed_by' => $user->getKey(),
            'reviewed_at' => now(),
        ]);
    }
}
