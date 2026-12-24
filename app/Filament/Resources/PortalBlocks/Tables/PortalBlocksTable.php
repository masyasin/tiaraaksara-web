<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks\Tables;

use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Services\PageCache;
use App\Filament\Resources\PortalBlocks\Schemas\PortalBlockForm;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class PortalBlocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            // Urut-tarik memakai query massal tanpa event model (BR-010).
            ->afterReordering(fn () => app(PageCache::class)->bump())
            ->columns([
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('block_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'hero' => 'Hero',
                        'ribbon' => 'Ribbon',
                        'stat' => 'Statistik',
                        'milestone' => 'Tonggak',
                        'activity' => 'Aktivitas',
                        default => 'Alasan',
                    }),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('body')
                    ->label('Isi')
                    ->limit(60)
                    ->toggleable(),
                TextColumn::make('value_num')
                    ->label('Angka')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PublishStatus $state): string => $state->label())
                    ->color(fn (PublishStatus $state): string => $state === PublishStatus::Published ? 'success' : 'gray'),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('block_type')
                    ->label('Tipe blok')
                    ->options(PortalBlockForm::typeOptions()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draf',
                        'published' => 'Terbit',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedSquares2x2)
            ->emptyStateHeading('Belum ada blok portal')
            ->emptyStateDescription('Blok yang ditambahkan akan tampil di beranda portal sesuai urutannya.');
    }
}
