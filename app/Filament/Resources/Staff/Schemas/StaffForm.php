<?php

declare(strict_types=1);

namespace App\Filament\Resources\Staff\Schemas;

use App\Domain\Content\Media\MediaCollection;
use App\Filament\Support\ContentFields;
use App\Filament\Support\UnitScopeOptions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class StaffForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(100),
                TextInput::make('position')
                    ->label('Jabatan')
                    ->required()
                    ->maxLength(100),
                Select::make('units')
                    ->label('Unit')
                    ->relationship(
                        'units',
                        'short_name',
                        modifyQueryUsing: function (Builder $query): Builder {
                            UnitScopeOptions::limitRelation($query);

                            return $query->orderBy('units.sort_order');
                        },
                    )
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->required(fn (): bool => ! ContentFields::isFoundationEditor())
                    ->helperText(fn (): string => ContentFields::isFoundationEditor()
                        ? 'Kosongkan untuk staf yayasan.'
                        : 'Hanya unit dalam scope Anda.')
                    ->rules([UnitScopeOptions::rule()]),
                Toggle::make('is_leader')
                    ->label('Kepala jenjang atau ketua yayasan')
                    ->inline(false),
                ...ContentFields::photo('photo', MediaCollection::STAFF_PHOTO, 'Foto'),
                ContentFields::status(),
                ContentFields::sortOrder(),
                ContentFields::lockVersion(),
            ])
            ->columns(2);
    }
}
