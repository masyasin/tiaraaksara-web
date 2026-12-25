<?php

declare(strict_types=1);

namespace App\Filament\Resources\Albums\Tables;

use App\Domain\Content\Enums\AlbumCategory;
use App\Filament\Resources\Albums\Schemas\AlbumForm;
use App\Filament\Support\ContentTable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class AlbumsTable
{
    public static function configure(Table $table): Table
    {
        return ContentTable::configure(
            $table,
            columns: [
                TextColumn::make('title')->label('Judul')->searchable()->weight('bold'),
                ContentTable::unitColumn(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (AlbumCategory $state): string => $state->label()),
                TextColumn::make('event_date')->label('Tanggal')->date('d M Y')->sortable()->placeholder('—'),
            ],
            filters: [
                ContentTable::unitFilter(),
                SelectFilter::make('category')->label('Kategori')->options(AlbumForm::categoryOptions()),
            ],
            icon: Heroicon::OutlinedPhoto,
            emptyHeading: 'Belum ada album',
            emptyDescription: 'Album yang diterbitkan tampil di halaman galeri.',
        );
    }
}
