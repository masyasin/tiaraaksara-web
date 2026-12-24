<?php

declare(strict_types=1);

namespace App\Filament\Resources\Facilities\Tables;

use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Services\PageCache;
use App\Filament\Resources\Facilities\Schemas\FacilityForm;
use App\Filament\Support\UnitScopeOptions;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class FacilitiesTable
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
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('units.short_name')
                    ->label('Unit')
                    ->badge()
                    ->placeholder('Yayasan'),
                IconColumn::make('is_featured')
                    ->label('Unggulan')
                    ->boolean(),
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
                SelectFilter::make('units')
                    ->label('Unit')
                    ->options(UnitScopeOptions::labels())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query) => $query->whereHas(
                            'units',
                            fn (Builder $relation) => $relation->whereKey((int) $data['value']),
                        ),
                    )),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(FacilityForm::statusOptions()),
                TernaryFilter::make('is_featured')
                    ->label('Unggulan')
                    ->placeholder('Semua')
                    ->trueLabel('Unggulan')
                    ->falseLabel('Bukan unggulan'),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Facility $record): bool => self::can('update', $record)),
            ])
            ->emptyStateIcon(Heroicon::OutlinedMapPin)
            ->emptyStateHeading('Belum ada fasilitas')
            ->emptyStateDescription('Fasilitas yang ditambahkan akan tampil di halaman unit dan galeri portal.');
    }

    private static function can(string $ability, Facility $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can($ability, $record);
    }
}
