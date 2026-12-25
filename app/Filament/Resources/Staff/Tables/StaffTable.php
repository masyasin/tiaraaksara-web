<?php

declare(strict_types=1);

namespace App\Filament\Resources\Staff\Tables;

use App\Filament\Support\ContentTable;
use App\Filament\Support\UnitScopeOptions;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class StaffTable
{
    public static function configure(Table $table): Table
    {
        return ContentTable::configure(
            $table,
            columns: [
                TextColumn::make('name')->label('Nama')->searchable()->weight('bold'),
                TextColumn::make('position')->label('Jabatan')->searchable(),
                TextColumn::make('units.short_name')->label('Unit')->badge()->placeholder('Yayasan'),
                IconColumn::make('is_leader')->label('Pimpinan')->boolean(),
            ],
            filters: [
                SelectFilter::make('units')
                    ->label('Unit')
                    ->options(fn (): array => UnitScopeOptions::labels())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query) => $query->whereHas(
                            'units',
                            fn (Builder $relation) => $relation->whereKey((int) $data['value']),
                        ),
                    )),
            ],
            icon: Heroicon::OutlinedUserGroup,
            emptyHeading: 'Belum ada guru atau staf',
            emptyDescription: 'Data yang diterbitkan tampil di halaman jenjang dan profil.',
        );
    }
}
