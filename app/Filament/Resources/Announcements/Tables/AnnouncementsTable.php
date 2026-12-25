<?php

declare(strict_types=1);

namespace App\Filament\Resources\Announcements\Tables;

use App\Domain\Content\Enums\AnnouncementState;
use App\Domain\Content\Enums\AnnouncementType;
use App\Domain\Content\Models\Announcement;
use App\Domain\Content\Services\Announcements;
use App\Filament\Support\ContentTable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class AnnouncementsTable
{
    public static function configure(Table $table): Table
    {
        return ContentTable::configure(
            $table,
            columns: [
                TextColumn::make('title')->label('Judul / isi')->searchable()->wrap()->weight('bold'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (AnnouncementType $state): string => $state->label()),
                TextColumn::make('keadaan')
                    ->label('Keadaan')
                    ->state(fn (Announcement $record): AnnouncementState => app(Announcements::class)->state($record))
                    ->badge()
                    ->formatStateUsing(fn (AnnouncementState $state): string => $state->label())
                    ->color(fn (AnnouncementState $state): string => $state->color()),
                ContentTable::unitColumn()->placeholder('Semua situs'),
                TextColumn::make('starts_on')->label('Mulai')->date('d M Y')->placeholder('—')->sortable(),
                TextColumn::make('ends_on')->label('Sampai')->date('d M Y')->placeholder('—'),
            ],
            filters: [
                SelectFilter::make('type')->label('Jenis')->options(AnnouncementType::options()),
                ContentTable::unitFilter(),
            ],
            icon: Heroicon::OutlinedMegaphone,
            emptyHeading: 'Belum ada pengumuman',
            emptyDescription: 'Popup dan teks berjalan yang diterbitkan tampil di situs publik.',
        );
    }
}
