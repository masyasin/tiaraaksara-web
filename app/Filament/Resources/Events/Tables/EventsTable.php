<?php

declare(strict_types=1);

namespace App\Filament\Resources\Events\Tables;

use App\Filament\Support\ContentTable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class EventsTable
{
    public static function configure(Table $table): Table
    {
        return ContentTable::configure(
            $table,
            columns: [
                TextColumn::make('title')->label('Nama kegiatan')->searchable()->weight('bold'),
                ContentTable::unitColumn(),
                TextColumn::make('starts_on')->label('Mulai')->date('d M Y')->sortable(),
                TextColumn::make('ends_on')->label('Selesai')->date('d M Y')->placeholder('—'),
            ],
            filters: [ContentTable::unitFilter()],
            icon: Heroicon::OutlinedCalendarDays,
            emptyHeading: 'Belum ada agenda',
            emptyDescription: 'Agenda yang diterbitkan tampil di halaman agenda.',
        );
    }
}
