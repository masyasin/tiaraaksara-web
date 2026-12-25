<?php

declare(strict_types=1);

namespace App\Filament\Resources\Events\Schemas;

use App\Domain\Content\Media\MediaCollection;
use App\Filament\Support\ContentFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Nama kegiatan')
                    ->required()
                    ->maxLength(160)
                    ->columnSpanFull(),
                ContentFields::unit(),
                TextInput::make('location')
                    ->label('Tempat')
                    ->maxLength(120),
                DatePicker::make('starts_on')
                    ->label('Tanggal mulai')
                    ->required(),
                DatePicker::make('ends_on')
                    ->label('Tanggal selesai')
                    ->afterOrEqual('starts_on')
                    ->helperText('Kosongkan untuk kegiatan satu hari.')
                    ->validationMessages([
                        'after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
                    ]),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->maxLength(600)
                    ->columnSpanFull(),
                ...ContentFields::photo('photo', MediaCollection::EVENT_PHOTO, 'Foto'),
                ContentFields::status(),
                ContentFields::sortOrder(),
                ContentFields::lockVersion(),
            ])
            ->columns(2);
    }
}
