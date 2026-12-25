<?php

declare(strict_types=1);

namespace App\Filament\Resources\Albums\Schemas;

use App\Domain\Content\Enums\AlbumCategory;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Album;
use App\Filament\Support\ContentFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class AlbumForm
{
    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        $options = [];

        foreach (AlbumCategory::cases() as $category) {
            $options[$category->value] = $category->label();
        }

        return $options;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul album')
                    ->required()
                    ->maxLength(160),
                ContentFields::slug(Album::class, 160),
                ContentFields::unit(),
                Select::make('category')
                    ->label('Kategori')
                    ->options(self::categoryOptions())
                    ->default(AlbumCategory::Lainnya->value)
                    ->required()
                    ->native(false),
                DatePicker::make('event_date')
                    ->label('Tanggal kegiatan'),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->maxLength(600)
                    ->columnSpanFull(),
                ...ContentFields::gallery(MediaCollection::ALBUM_GALLERY),
                ContentFields::status(),
                ContentFields::sortOrder(),
                ContentFields::lockVersion(),
            ])
            ->columns(2);
    }
}
