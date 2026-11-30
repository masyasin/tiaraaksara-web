<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->searchable(),
                TextColumn::make('actor.name')
                    ->label('Pelaku')
                    ->placeholder('Sistem'),
                TextColumn::make('entity_type')
                    ->label('Entitas')
                    ->placeholder('—'),
                TextColumn::make('unit.short_name')
                    ->label('Unit')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('actor_id')
                    ->label('Pelaku')
                    ->relationship('actor', 'name'),
                Filter::make('created_at')
                    ->label('Tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['from'] ?? null), fn (Builder $q) => $q->whereDate('created_at', '>=', $data['from']))
                        ->when(filled($data['until'] ?? null), fn (Builder $q) => $q->whereDate('created_at', '<=', $data['until']))),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->emptyStateHeading('Belum ada aktivitas tercatat');
    }
}
