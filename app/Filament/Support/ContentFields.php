<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Page;
use App\Filament\Forms\Components\PhotoUpload;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Field yang sama di semua form konten: status, unit (BR-014), alamat, urutan,
 * dan foto ber-alt (BR-005).
 */
final class ContentFields
{
    public static function canPublish(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(Permission::ContentPublish->value);
    }

    public static function isFoundationEditor(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->all_units;
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            PublishStatus::Draft->value => PublishStatus::Draft->label(),
            PublishStatus::Published->value => PublishStatus::Published->label(),
        ];
    }

    public static function status(): Select
    {
        return Select::make('status')
            ->label('Status')
            ->options(self::statusOptions())
            ->default(PublishStatus::Draft->value)
            ->required()
            ->visible(fn (): bool => self::canPublish())
            ->native(false);
    }

    /**
     * Konten satu unit; kosong = milik yayasan (hanya `all_units`).
     */
    public static function unit(): Select
    {
        return Select::make('unit_id')
            ->label('Unit')
            ->options(fn (): array => UnitScopeOptions::labels())
            ->required(fn (): bool => ! self::isFoundationEditor())
            ->rules([UnitScopeOptions::rule()])
            ->helperText(fn (): string => self::isFoundationEditor()
                ? 'Kosongkan bila milik yayasan.'
                : 'Hanya unit dalam scope Anda.')
            ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) $state : null)
            ->native(false);
    }

    public static function sortOrder(): TextInput
    {
        return TextInput::make('sort_order')
            ->label('Urutan')
            ->numeric()
            ->default(0)
            ->helperText('Bisa juga diubah dengan menarik baris di daftar.');
    }

    public static function lockVersion(): TextInput
    {
        return TextInput::make('lock_version')
            ->label('Versi kunci')
            ->numeric()
            ->disabled()
            ->dehydrated(false)
            ->visible(fn (?Model $record): bool => $record !== null);
    }

    /**
     * Alamat publik. Nilai dirapikan dulu, baru diperiksa bentrok, supaya
     * "Tentang Kami" dan "tentang-kami" dianggap sama.
     *
     * @param  class-string<Page|Album|Facility>  $model
     */
    public static function slug(string $model, int $maxLength): TextInput
    {
        return TextInput::make('slug')
            ->label('Alamat (slug)')
            ->maxLength($maxLength)
            ->required(fn (?Model $record): bool => $record !== null)
            ->helperText('Kosongkan saat membuat agar diambil dari judul. Mengganti alamat konten terbit membuat pengalihan otomatis.')
            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state)
                ? (new $model)->normalizeSlug($state)
                : null)
            ->rule(static fn (?Model $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($model, $record): void {
                $entity = $record instanceof $model ? $record : new $model;

                if (is_string($value) && $entity->slugConflicts($value)) {
                    $fail('Alamat ini sudah dipakai.');
                }
            });
    }

    /**
     * Satu foto beserta alt-nya. Alt foto tersimpan bisa disunting tanpa
     * mengunggah ulang.
     *
     * @return array{0: PhotoUpload, 1: TextInput}
     */
    public static function photo(string $name, string $collection, string $label): array
    {
        $alt = $name.'_alt';

        return [
            PhotoUpload::make($name)
                ->label($label)
                ->collection($collection)
                ->alt(fn (Get $get): ?string => $get($alt))
                ->decorative(false)
                ->disabled(fn (?Model $record): bool => LiveContentLock::applies($record))
                ->helperText(fn (?Model $record): ?string => self::photoHelp($record))
                ->columnSpanFull(),
            TextInput::make($alt)
                ->label('Alt foto')
                ->maxLength(160)
                ->required(fn (Get $get): bool => filled($get($name)))
                ->dehydrated(false)
                ->disabled(fn (?Model $record): bool => LiveContentLock::applies($record))
                ->afterStateHydrated(function (TextInput $component, ?Model $record) use ($collection): void {
                    $component->state(self::storedPhotos($record, $collection)[0]['alt'] ?? null);
                })
                ->saveRelationshipsUsing(function (Model $record, ?string $state) use ($collection): void {
                    $media = self::mediaOf($record, $collection)[0] ?? null;

                    if ($media !== null) {
                        self::updateAlt($media, $state);
                    }
                })
                ->columnSpanFull(),
        ];
    }

    /**
     * Galeri banyak foto. Foto baru diberi alt "{teks}, foto n"; alt tiap foto
     * tersimpan disunting satu per satu.
     *
     * @return array{0: PhotoUpload, 1: TextInput, 2: Repeater}
     */
    public static function gallery(string $collection): array
    {
        return [
            PhotoUpload::make('gallery')
                ->label('Foto galeri')
                ->collection($collection)
                ->multiple()
                ->reorderable()
                ->appendFiles()
                ->alt(fn (Get $get, ?Model $record): ?string => self::numberedAlt($get('gallery_alt'), $record, $collection))
                ->decorative(false)
                ->disabled(fn (?Model $record): bool => LiveContentLock::applies($record))
                ->helperText(fn (?Model $record): ?string => self::photoHelp($record))
                ->columnSpanFull(),
            TextInput::make('gallery_alt')
                ->label('Alt foto baru')
                ->maxLength(140)
                ->helperText('Tiap foto baru diberi nomor otomatis, misalnya "Outing TKIT, foto 1".')
                ->required(fn (Get $get): bool => self::hasNewUpload($get('gallery')))
                ->dehydrated(false)
                ->disabled(fn (?Model $record): bool => LiveContentLock::applies($record))
                ->columnSpanFull(),
            Repeater::make('gallery_alts')
                ->label('Alt tiap foto tersimpan')
                ->schema([
                    ImageEntry::make('preview')
                        ->hiddenLabel()
                        ->state(fn (Get $get): ?string => $get('url')),
                    Hidden::make('id'),
                    Hidden::make('url'),
                    TextInput::make('alt')
                        ->label('Alt foto')
                        ->required()
                        ->maxLength(160),
                ])
                ->columns(2)
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->dehydrated(false)
                ->visible(fn (?Model $record): bool => self::mediaOf($record, $collection) !== [])
                ->disabled(fn (?Model $record): bool => LiveContentLock::applies($record))
                ->afterStateHydrated(function (Repeater $component, ?Model $record) use ($collection): void {
                    $items = [];

                    foreach (self::storedPhotos($record, $collection) as $photo) {
                        $items['media-'.$photo['id']] = $photo;
                    }

                    $component->state($items);
                })
                ->saveRelationshipsUsing(function (Model $record, ?array $state) use ($collection): void {
                    // Id dari klien hanya dipakai untuk memilih di antara media
                    // milik rekaman ini.
                    $alts = array_column($state ?? [], 'alt', 'id');

                    foreach (self::mediaOf($record, $collection) as $media) {
                        self::updateAlt($media, $alts[$media->getKey()] ?? null);
                    }
                })
                ->columnSpanFull(),
        ];
    }

    private static function photoHelp(?Model $record): ?string
    {
        return LiveContentLock::applies($record) ? LiveContentLock::PHOTO_HELP : null;
    }

    private static function hasNewUpload(mixed $state): bool
    {
        foreach ((array) $state as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                return true;
            }
        }

        return false;
    }

    private static function numberedAlt(mixed $text, ?Model $record, string $collection): ?string
    {
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        return trim($text).', foto '.(count(self::mediaOf($record, $collection)) + 1);
    }

    /**
     * Dibaca langsung dari tabel: relasi `media` yang sudah dimuat bisa basi
     * sesudah unggahan.
     *
     * @return list<Media>
     */
    private static function mediaOf(?Model $record, string $collection): array
    {
        if (! $record instanceof HasMedia || ! $record->exists) {
            return [];
        }

        return array_values(Media::query()
            ->whereMorphedTo('model', $record)
            ->where('collection_name', $collection)
            ->orderBy('order_column')
            ->orderBy('id')
            ->get()
            ->all());
    }

    /**
     * @return list<array{id: int, url: string, alt: string}>
     */
    private static function storedPhotos(?Model $record, string $collection): array
    {
        return array_map(static fn (Media $media): array => [
            'id' => (int) $media->getKey(),
            'url' => $media->getFullUrl(),
            'alt' => (string) $media->getCustomProperty('alt'),
        ], self::mediaOf($record, $collection));
    }

    private static function updateAlt(Media $media, ?string $alt): void
    {
        $alt = trim((string) $alt);

        if ($alt === '' || $alt === $media->getCustomProperty('alt')) {
            return;
        }

        $media->setCustomProperty('alt', $alt)->save();
    }
}
