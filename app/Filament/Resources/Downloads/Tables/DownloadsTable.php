<?php

declare(strict_types=1);

namespace App\Filament\Resources\Downloads\Tables;

use App\Filament\Support\ContentTable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class DownloadsTable
{
    public static function configure(Table $table): Table
    {
        return ContentTable::configure(
            $table,
            columns: [
                TextColumn::make('title')->label('Judul')->searchable()->weight('bold'),
                ContentTable::unitColumn(),
                TextColumn::make('period_label')->label('Periode')->placeholder('—'),
                TextColumn::make('url')->label('Tautan')->limit(40),
            ],
            filters: [ContentTable::unitFilter()],
            icon: Heroicon::OutlinedArrowDownTray,
            emptyHeading: 'Belum ada unduhan',
            emptyDescription: 'Unduhan yang diterbitkan tampil sebagai tombol di situs.',
        );
    }
}
