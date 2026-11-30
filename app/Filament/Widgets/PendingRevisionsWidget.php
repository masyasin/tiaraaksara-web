<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Filament\Resources\Revisions\RevisionResource;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * FR-027: jumlah revisi menunggu dalam scope aktor. Menghitung ulang query
 * `RevisionResource::getEloquentQuery()` (sudah diuji scope-nya di T-019)
 * agar tidak ada logika scope kedua yang bisa berbeda hasil.
 */
final class PendingRevisionsWidget extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    protected function getStats(): array
    {
        $count = RevisionResource::getEloquentQuery()->submitted()->count();

        return [
            Stat::make('Revisi menunggu', (string) $count)
                ->description('Dalam scope unit Anda')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color($count > 0 ? 'warning' : 'success'),
        ];
    }
}
