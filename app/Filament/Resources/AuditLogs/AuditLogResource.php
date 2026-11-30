<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Audit\Models\AuditLog;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Filament\Resources\AuditLogs\Tables\AuditLogsTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Log aktivitas, baca-saja (05 §2, FR-030, SEC-013).
 */
final class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static ?string $navigationLabel = 'Log Aktivitas';

    protected static ?string $modelLabel = 'log aktivitas';

    protected static ?string $pluralModelLabel = 'log aktivitas';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Sistem;

    protected static ?int $navigationSort = 30;

    public static function table(Table $table): Table
    {
        return AuditLogsTable::configure($table);
    }

    /**
     * 06 §4 catatan 6: pemegang `all_units` melihat semua; lainnya hanya
     * event dengan `unit_id` dalam scope, ditambah event `auth.*` miliknya
     * sendiri (bukan `auth.*` pengguna lain).
     *
     * @return Builder<AuditLog>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<AuditLog> $query */
        $query = parent::getEloquentQuery();
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($actor->all_units) {
            return $query;
        }

        $scope = $actor->scopeUnitIds();
        $actorId = $actor->getKey();

        return $query->where(function (Builder $outer) use ($scope, $actorId): void {
            $outer->where(function (Builder $inner) use ($actorId): void {
                $inner->where('action', 'like', 'auth.%')->where('actor_id', $actorId);
            })->orWhere(function (Builder $inner) use ($scope): void {
                $inner->where('action', 'not like', 'auth.%')
                    ->when($scope === [], fn (Builder $q) => $q->whereRaw('1 = 0'), fn (Builder $q) => $q->whereIn('unit_id', $scope));
            });
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }
}
