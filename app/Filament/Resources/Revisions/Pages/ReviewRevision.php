<?php

declare(strict_types=1);

namespace App\Filament\Resources\Revisions\Pages;

use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Actions\RejectRevision;
use App\Domain\Content\Actions\RollbackRevision;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Exceptions\RevisionException;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Services\PreviewTokenService;
use App\Filament\Resources\Revisions\RevisionResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Halaman tinjau revisi (05 §2, 07 §8.2): diff per bidang & foto
 * berdampingan, aksi Setujui/Tolak(alasan)/Pulihkan/Pratinjau (07 §8.3).
 */
final class ReviewRevision extends ViewRecord
{
    protected static string $resource = RevisionResource::class;

    protected static ?string $title = 'Tinjau revisi';

    public function infolist(Schema $schema): Schema
    {
        /** @var ContentRevision $revision */
        $revision = $this->getRecord();

        return $schema
            ->components([
                TextEntry::make('submitter.name')->label('Pengaju')->placeholder('—'),
                TextEntry::make('unit.short_name')->label('Unit')->placeholder('Yayasan'),
                TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (RevisionStatus $state): string => $state->label()),
                TextEntry::make('note')->label('Catatan pengaju')->placeholder('—'),
                TextEntry::make('review_note')->label('Catatan peninjau')->placeholder('—')
                    ->visible(fn (): bool => $revision->status === RevisionStatus::Rejected),
                ViewEntry::make('diff')
                    ->view('filament.revisions.diff')
                    ->viewData(fn (): array => [
                        'fields' => $this->buildFieldDiff($revision),
                        'media' => $this->buildMediaDiff($revision),
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    protected function getHeaderActions(): array
    {
        /** @var ContentRevision $revision */
        $revision = $this->getRecord();

        return [
            Action::make('approve')
                ->label('Setujui & terbitkan')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $revision->status === RevisionStatus::Submitted
                    && auth()->user() instanceof User
                    && auth()->user()->can('review', $revision))
                ->action(function () use ($revision): void {
                    $this->approve($revision);
                }),
            Action::make('reject')
                ->label('Tolak')
                ->color('danger')
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan')
                        ->required()
                        ->minLength(5)
                        ->maxLength(500)
                        ->rows(3),
                ])
                ->visible(fn (): bool => $revision->status === RevisionStatus::Submitted
                    && auth()->user() instanceof User
                    && auth()->user()->can('review', $revision))
                ->action(function (array $data) use ($revision): void {
                    $this->reject($revision, (string) $data['reason']);
                }),
            Action::make('rollback')
                ->label('Pulihkan versi ini')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => $revision->status === RevisionStatus::Approved
                    && auth()->user() instanceof User
                    && auth()->user()->can('review', $revision))
                ->action(function () use ($revision): void {
                    $this->rollback($revision);
                }),
            Action::make('preview')
                ->label('Pratinjau di situs')
                ->color('gray')
                ->action(function () use ($revision): void {
                    $this->issuePreview($revision);
                }),
        ];
    }

    private function approve(ContentRevision $revision): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        try {
            app(ApproveRevision::class)->handle($revision, $user);
        } catch (RevisionException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title('Disetujui dan diterbitkan.')->success()->send();

        $this->redirect(self::getResource()::getUrl('index'));
    }

    private function reject(ContentRevision $revision, string $reason): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        try {
            app(RejectRevision::class)->handle($revision, $user, $reason);
        } catch (RevisionException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title('Ditolak.')->success()->send();

        $this->redirect(self::getResource()::getUrl('index'));
    }

    private function rollback(ContentRevision $revision): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        try {
            $restored = app(RollbackRevision::class)->handle($revision, $user);
        } catch (RevisionException $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title('Versi dipulihkan.')->success()->send();

        $this->redirect(self::getResource()::getUrl('view', ['record' => $restored->getKey()]));
    }

    private function issuePreview(ContentRevision $revision): void
    {
        $token = app(PreviewTokenService::class)->issue($revision);

        Notification::make()
            ->title('Tautan pratinjau dibuat')
            ->body('Berlaku 30 menit: '.route('site.preview', ['token' => $token]))
            ->success()
            ->persistent()
            ->send();
    }

    /**
     * Diff per bidang (07 §8.2): keadaan terbit saat ini vs. isi revisi.
     *
     * @return list<array{field: string, before: string, after: string}>
     */
    private function buildFieldDiff(ContentRevision $revision): array
    {
        $proposed = $revision->snapshotData()['attributes'] ?? [];
        $entity = $revision->revisable;

        if (! is_array($proposed) || ! $entity instanceof Model) {
            return [];
        }

        $current = $entity instanceof RevisionableModel
            ? $entity->buildRevisionSnapshot()['attributes']
            : [];

        $rows = [];

        foreach ($proposed as $field => $newValue) {
            $oldValue = $current[$field] ?? null;

            if ($this->stringify($oldValue) === $this->stringify($newValue)) {
                continue;
            }

            $rows[] = [
                'field' => $field,
                'before' => $this->stringify($oldValue),
                'after' => $this->stringify($newValue),
            ];
        }

        return $rows;
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—';
    }

    /**
     * Foto lama/baru berdampingan (07 §8.2) per koleksi media.
     *
     * @return array<string, array{before: list<string>, after: list<string>}>
     */
    private function buildMediaDiff(ContentRevision $revision): array
    {
        $proposedMedia = $revision->snapshotData()['media'] ?? [];
        $entity = $revision->revisable;

        if (! is_array($proposedMedia) || ! $entity instanceof Model) {
            return [];
        }

        $currentMedia = $entity instanceof RevisionableModel
            ? $entity->buildRevisionSnapshot()['media']
            : [];

        $collections = array_unique([...array_keys($proposedMedia), ...array_keys($currentMedia)]);
        $result = [];

        foreach ($collections as $collection) {
            if (! is_string($collection)) {
                continue;
            }

            $before = $this->mediaUrls($currentMedia[$collection] ?? []);
            $after = $this->mediaUrls($proposedMedia[$collection] ?? []);

            if ($before === $after) {
                continue;
            }

            $result[$collection] = ['before' => $before, 'after' => $after];
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function mediaUrls(mixed $ids): array
    {
        if (! is_array($ids)) {
            return [];
        }

        $urls = [];

        foreach ($ids as $id) {
            $media = Media::query()->find($id);

            if ($media instanceof Media) {
                $urls[] = $media->getUrl();
            }
        }

        return $urls;
    }
}
