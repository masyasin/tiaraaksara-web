<?php

declare(strict_types=1);

namespace App\Filament\Resources\Units\Tables;

use App\Models\Unit;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class UnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('short_name')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('level')
                    ->label('Jenjang')
                    ->badge(),
                TextColumn::make('spmb_status')
                    ->label('SPMB')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => 'Dibuka',
                        'soon' => 'Segera',
                        default => 'Ditutup',
                    }),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('spmb_status')
                    ->label('Status SPMB')
                    ->options([
                        'open' => 'Dibuka',
                        'soon' => 'Segera',
                        'closed' => 'Ditutup',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Unit $record): bool => auth()->user()?->can('update', $record) ?? false),
            ])
            ->emptyStateIcon(Heroicon::OutlinedBuildingOffice2)
            ->emptyStateHeading('Belum ada halaman unit')
            ->emptyStateDescription('Daftar unit akan tampil di sini setelah unit ditambahkan oleh admin yayasan.');
    }
}
