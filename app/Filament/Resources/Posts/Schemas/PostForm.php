<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Schemas;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Services\HtmlSanitizer;
use App\Filament\Forms\Components\PhotoUpload;
use App\Filament\Support\LiveContentLock;
use App\Filament\Support\UnitScopeOptions;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Form berita (05 §3.3): judul, slug, editor kaya terbatas, sampul, unit
 * (multi), jadwal terbit (BR-009), dan SEO.
 */
final class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(200)
                    ->columnSpanFull(),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(160)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->visible(fn (?Post $record): bool => $record !== null)
                    ->disabled(fn (): bool => ! self::canPublish())
                    ->dehydrated(fn (): bool => self::canPublish())
                    ->unique(table: 'posts', column: 'slug', ignoreRecord: true)
                    ->helperText('Hanya huruf kecil, angka, dan tanda hubung. Perubahan slug berita terbit membuat pengalihan otomatis (BR-011).')
                    ->validationMessages([
                        'regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
                    ]),
                Textarea::make('excerpt')
                    ->label('Ringkasan')
                    ->required()
                    ->rows(3)
                    ->maxLength(300)
                    ->columnSpanFull(),
                RichEditor::make('body_html')
                    ->label('Isi berita')
                    ->required()
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'strike', 'link'],
                        ['h2', 'h3'],
                        ['blockquote', 'bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])
                    ->dehydrateStateUsing(fn (?string $state): string => app(HtmlSanitizer::class)->clean((string) $state))
                    ->columnSpanFull(),
                PhotoUpload::make('cover')
                    ->label('Sampul')
                    ->collection(MediaCollection::POST_COVER)
                    ->alt(fn (Get $get): ?string => $get('cover_alt'))
                    ->decorative(false)
                    ->disabled(fn (?Post $record): bool => LiveContentLock::applies($record))
                    ->helperText(fn (?Post $record): ?string => LiveContentLock::applies($record) ? LiveContentLock::PHOTO_HELP : null)
                    ->columnSpanFull(),
                TextInput::make('cover_alt')
                    ->label('Alt sampul')
                    ->maxLength(160)
                    ->dehydrated(false)
                    ->disabled(fn (?Post $record): bool => LiveContentLock::applies($record))
                    ->columnSpanFull(),
                Select::make('units')
                    ->label('Unit')
                    ->relationship(
                        'units',
                        'short_name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->orderBy('units.sort_order'),
                    )
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->required(fn (): bool => ! self::isFoundationEditor())
                    ->helperText(self::unitHelp())
                    ->rules([UnitScopeOptions::rule()]),
                Select::make('status')
                    ->label('Status')
                    ->options(self::statusOptions())
                    ->default(PostStatus::Draft->value)
                    ->required()
                    ->live()
                    ->visible(fn (): bool => self::canPublish())
                    ->native(false),
                DateTimePicker::make('published_at')
                    ->label('Tanggal terbit')
                    ->seconds(false)
                    ->timezone('Asia/Jakarta')
                    ->native(false)
                    ->required(fn (Get $get): bool => $get('status') === PostStatus::Scheduled->value)
                    ->after(fn (Get $get): ?string => $get('status') === PostStatus::Scheduled->value ? 'now' : null)
                    ->visible(fn (): bool => self::canPublish())
                    ->validationMessages([
                        'required' => 'Tanggal terbit wajib diisi untuk berita terjadwal (BR-009).',
                        'after' => 'Tanggal terbit berita terjadwal harus di masa depan (BR-009).',
                    ]),
                TextInput::make('seo_title')
                    ->label('Judul SEO')
                    ->maxLength(70),
                TextInput::make('seo_description')
                    ->label('Deskripsi SEO')
                    ->maxLength(170),
                TextInput::make('lock_version')
                    ->label('Versi kunci')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn (mixed $record): bool => $record !== null),
            ])
            ->columns(2);
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            PostStatus::Draft->value => PostStatus::Draft->label(),
            PostStatus::Scheduled->value => PostStatus::Scheduled->label(),
            PostStatus::Published->value => PostStatus::Published->label(),
            PostStatus::Archived->value => PostStatus::Archived->label(),
        ];
    }

    public static function isFoundationEditor(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->all_units;
    }

    public static function canPublish(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(Permission::ContentPublish->value);
    }

    public static function unitHelp(): string
    {
        return self::isFoundationEditor()
            ? 'Kosongkan bila berita berlaku untuk semua unit (konten yayasan).'
            : 'Hanya unit dalam scope Anda.';
    }
}
