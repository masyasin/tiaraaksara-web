<?php

declare(strict_types=1);

namespace App\Filament\Resources\Concerns;

use App\Domain\Content\Exceptions\RevisionException;
use Closure;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

/**
 * Optimistic lock form sunting (BR-006): form mengingat `lock_version` saat
 * dibuka, menolak simpan bila konten sudah berubah, dan menaikkannya pada
 * simpan langsung agar revisi lama terdeteksi konflik.
 *
 * @phpstan-require-extends EditRecord
 */
trait GuardsStaleContent
{
    #[Locked]
    public ?int $loadedLockVersion = null;

    protected function afterFill(): void
    {
        $this->loadedLockVersion = $this->storedLockVersion();
    }

    /**
     * Jalankan penyimpanan dengan baris terkunci; tidak dijalankan sama sekali
     * bila form sudah usang.
     *
     * @param  Closure(): void  $save
     */
    protected function saveUnlessStale(Closure $save): void
    {
        DB::transaction(function () use ($save): void {
            if ($this->storedLockVersion(lock: true) !== $this->loadedLockVersion) {
                Notification::make()
                    ->title('Perubahan tidak disimpan')
                    ->body(RevisionException::conflict()->getMessage())
                    ->danger()
                    ->persistent()
                    ->send();

                return;
            }

            $save();

            $this->loadedLockVersion = $this->storedLockVersion();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if ($record->hasAttribute('lock_version')) {
            $data['lock_version'] = (int) $record->getAttribute('lock_version') + 1;
        }

        return parent::handleRecordUpdate($record, $data);
    }

    private function storedLockVersion(bool $lock = false): ?int
    {
        $record = $this->getRecord();

        if (! $record->hasAttribute('lock_version')) {
            return null;
        }

        $value = $record->newQueryWithoutScopes()
            ->whereKey($record->getKey())
            ->when($lock, static fn ($query) => $query->lockForUpdate())
            ->value('lock_version');

        return $value === null ? null : (int) $value;
    }
}
