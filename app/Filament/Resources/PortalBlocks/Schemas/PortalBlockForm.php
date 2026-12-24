<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks\Schemas;

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\ContentBlock;
use App\Filament\Forms\Components\PhotoUpload;
use App\Filament\Support\LiveContentLock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

final class PortalBlockForm
{
    /**
     * Label tipe blok 04 §5.2.
     *
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            'hero' => 'Hero',
            'ribbon' => 'Ribbon',
            'stat' => 'Statistik',
            'milestone' => 'Tonggak',
            'activity' => 'Aktivitas',
            'reason' => 'Alasan memilih',
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('block_type')
                    ->label('Tipe blok')
                    ->options(self::typeOptions())
                    ->required()
                    ->live()
                    ->native(false),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draf',
                        'published' => 'Terbit',
                    ])
                    ->required()
                    ->default('draft'),
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(120)
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->label('Isi')
                    ->rows(3)
                    ->maxLength(600)
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => $get('block_type') !== 'stat'),
                TextInput::make('value_num')
                    ->label('Angka')
                    ->numeric()
                    ->minValue(0)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'stat'),
                TextInput::make('value_suffix')
                    ->label('Akhiran angka')
                    ->maxLength(10)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'stat'),
                TextInput::make('label_small')
                    ->label('Label kecil')
                    ->maxLength(40)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'stat'),
                PhotoUpload::make('block_image')
                    ->label('Foto blok')
                    ->collection(MediaCollection::BLOCK_IMAGE)
                    ->alt(fn (Get $get): ?string => $get('block_alt'))
                    ->decorative(fn (Get $get): bool => (bool) $get('block_decorative'))
                    ->columnSpanFull()
                    ->disabled(fn (?ContentBlock $record): bool => LiveContentLock::applies($record))
                    ->helperText(fn (?ContentBlock $record): ?string => LiveContentLock::applies($record)
                        ? LiveContentLock::PHOTO_HELP
                        : null)
                    ->visible(fn (Get $get): bool => in_array($get('block_type'), ['hero', 'activity'], true)),
                TextInput::make('block_alt')
                    ->label('Alt foto')
                    ->maxLength(160)
                    ->dehydrated(false)
                    ->disabled(fn (?ContentBlock $record): bool => LiveContentLock::applies($record))
                    ->visible(fn (Get $get): bool => in_array($get('block_type'), ['hero', 'activity'], true)),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0)
                    ->helperText('Bisa juga diubah dengan menarik baris di daftar.'),
                TextInput::make('lock_version')
                    ->label('Versi kunci')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn (?ContentBlock $record): bool => $record !== null),
            ])
            ->columns(2);
    }
}
