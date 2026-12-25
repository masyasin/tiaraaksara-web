<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Services\PageCache;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Kerangka tabel konten: urut-tarik, status, dan keadaan kosong.
 */
final class ContentTable
{
    /**
     * @param  list<Column>  $columns
     * @param  list<BaseFilter>  $filters
     */
    public static function configure(
        Table $table,
        array $columns,
        array $filters,
        Heroicon $icon,
        string $emptyHeading,
        string $emptyDescription,
    ): Table {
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
                ...$columns,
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
                ...$filters,
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ContentFields::statusOptions()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateIcon($icon)
            ->emptyStateHeading($emptyHeading)
            ->emptyStateDescription($emptyDescription);
    }

    public static function unitColumn(): TextColumn
    {
        return TextColumn::make('unit.short_name')
            ->label('Unit')
            ->badge()
            ->placeholder('Yayasan');
    }

    public static function unitFilter(): SelectFilter
    {
        return SelectFilter::make('unit_id')
            ->label('Unit')
            ->options(fn (): array => UnitScopeOptions::labels());
    }
}
