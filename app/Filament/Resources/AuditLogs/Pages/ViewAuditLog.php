<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs\Pages;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;

final class ViewAuditLog extends ViewRecord
{
    protected static string $resource = AuditLogResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->timezone('Asia/Jakarta'),
                TextEntry::make('action')->label('Aksi')->badge(),
                TextEntry::make('actor.name')->label('Pelaku')->placeholder('Sistem'),
                TextEntry::make('entity_type')->label('Tipe entitas')->placeholder('—'),
                TextEntry::make('entity_id')->label('ID entitas')->placeholder('—'),
                TextEntry::make('unit.short_name')->label('Unit')->placeholder('—'),
                KeyValueEntry::make('before_data')->label('Sebelum')->columnSpanFull(),
                KeyValueEntry::make('after_data')->label('Sesudah')->columnSpanFull(),
            ])
            ->columns(2);
    }
}
