<?php

declare(strict_types=1);

namespace App\Filament\Resources\Achievements\Tables;

use App\Filament\Support\ContentTable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class AchievementsTable
{
    public static function configure(Table $table): Table
    {
        return ContentTable::configure(
            $table,
            columns: [
                TextColumn::make('title')->label('Judul')->searchable()->weight('bold'),
                ContentTable::unitColumn(),
                TextColumn::make('level')->label('Tingkat')->placeholder('—'),
                TextColumn::make('year')->label('Tahun')->sortable()->placeholder('—'),
            ],
            filters: [ContentTable::unitFilter()],
            icon: Heroicon::OutlinedTrophy,
            emptyHeading: 'Belum ada prestasi',
            emptyDescription: 'Prestasi yang diterbitkan tampil di halaman prestasi.',
        );
    }
}
