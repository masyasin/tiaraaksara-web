<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Tables;

use App\Filament\Support\ContentTable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class PagesTable
{
    public static function configure(Table $table): Table
    {
        return ContentTable::configure(
            $table,
            columns: [
                TextColumn::make('title')->label('Judul')->searchable()->weight('bold'),
                TextColumn::make('slug')->label('Alamat')->searchable(),
                IconColumn::make('is_system')->label('Bawaan')->boolean(),
            ],
            filters: [],
            icon: Heroicon::OutlinedDocumentText,
            emptyHeading: 'Belum ada halaman',
            emptyDescription: 'Halaman yang diterbitkan bisa dibuka di situs.',
        );
    }
}
