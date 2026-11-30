<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Tables;

use App\Domain\Content\Models\Redirect;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('from_host')
                    ->label('Host')
                    ->searchable(),
                TextColumn::make('from_path')
                    ->label('Path asal')
                    ->searchable(),
                TextColumn::make('to_url')
                    ->label('Tujuan')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('status_code')
                    ->label('Kode')
                    ->badge()
                    ->color(fn (int $state): string => $state === 410 ? 'danger' : 'success'),
                TextColumn::make('hits')
                    ->label('Hit')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_hit_at')
                    ->label('Terakhir dipakai')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->placeholder('Belum pernah')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('test')
                    ->label('Uji')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Redirect $record): string => self::resolveUrl($record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedArrowsRightLeft)
            ->emptyStateHeading('Belum ada redirect')
            ->emptyStateDescription('Redirect otomatis (perubahan slug berita) dan manual akan muncul di sini.');
    }

    private static function resolveUrl(Redirect $record): string
    {
        $toUrl = (string) $record->getAttribute('to_url');

        if (str_starts_with($toUrl, '/')) {
            return 'https://'.$record->getAttribute('from_host').$toUrl;
        }

        return $toUrl;
    }
}
