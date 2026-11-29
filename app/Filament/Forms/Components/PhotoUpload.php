<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Domain\Content\Exceptions\MediaException;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Unggah foto dengan validasi isi, sanitasi, alt wajib, dan penanda dekoratif
 * (T-013, BR-005, BR-012, SEC-010).
 *
 * Pemakaian pada Resource:
 *
 *   PhotoUpload::make('model_photo')
 *       ->collection(MediaCollection::UNIT_MODEL)
 *       ->alt(fn (Get $get): ?string => $get('model_alt'))
 *       ->decorative(fn (Get $get): bool => (bool) $get('model_decorative'));
 *
 * Nilai `alt`/`decorative` dibaca dari field teks/toggle di form yang sama;
 * keduanya disimpan sebagai `custom_properties` media sehingga snapshot
 * revisi (T-012) ikut membawanya.
 */
final class PhotoUpload extends SpatieMediaLibraryFileUpload
{
    protected string|Closure|null $alt = null;

    protected bool|Closure $decorative = false;

    public static function make(?string $name = null): static
    {
        $component = parent::make($name);
        $component->collection(MediaCollection::PENDING);

        return $component;
    }

    public function alt(string|Closure|null $alt): static
    {
        $this->alt = $alt;

        return $this;
    }

    public function decorative(bool|Closure $decorative = true): static
    {
        $this->decorative = $decorative;

        return $this;
    }

    /**
     * Alt wajib kecuali gambar ditandai dekoratif (BR-005). Dipisah agar
     * aturan yang sama bisa diuji tanpa merender form.
     *
     * @throws ValidationException
     */
    public static function assertAlt(string $statePath, ?string $alt, bool $decorative): void
    {
        if ($decorative) {
            return;
        }

        if (trim((string) $alt) === '') {
            throw ValidationException::withMessages([
                $statePath.'.alt' => MediaException::altRequired()->getMessage(),
            ]);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->saveUploadedFileUsing(static function (PhotoUpload $component, TemporaryUploadedFile $file, ?Model $record): ?string {
            if (! $record instanceof HasMedia) {
                return null;
            }

            $store = [$record, 'storeValidatedPhoto'];

            if (! is_callable($store)) {
                return null;
            }

            $collection = $component->getCollection() ?? MediaCollection::PENDING;

            $info = app(MediaValidator::class)->inspect($file, $collection);

            $alt = $component->evaluate($component->alt, ['file' => $file]);
            $decorative = (bool) $component->evaluate($component->decorative, ['file' => $file]);
            $alt = is_string($alt) ? $alt : null;

            self::assertAlt($component->getStatePath(), $alt, $decorative);

            $media = $store($file, $collection, $info, (string) $alt, $decorative);

            return $media instanceof Media ? $media->getAttributeValue('uuid') : null;
        });
    }
}
