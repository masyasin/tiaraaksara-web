<?php

declare(strict_types=1);

namespace App\Filament\Resources\Achievements\Schemas;

use App\Domain\Content\Media\MediaCollection;
use App\Filament\Support\ContentFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class AchievementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul prestasi')
                    ->required()
                    ->maxLength(160)
                    ->columnSpanFull(),
                ContentFields::unit(),
                TextInput::make('level')
                    ->label('Tingkat')
                    ->maxLength(40),
                TextInput::make('year')
                    ->label('Tahun')
                    ->integer()
                    ->minValue(1990)
                    ->maxValue(2100),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->maxLength(600)
                    ->columnSpanFull(),
                ...ContentFields::photo('photo', MediaCollection::ACHIEVEMENT_PHOTO, 'Foto'),
                ContentFields::status(),
                ContentFields::sortOrder(),
                ContentFields::lockVersion(),
            ])
            ->columns(2);
    }
}
