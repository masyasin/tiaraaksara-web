<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Services\BackupStatus;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * FR-027: status backup terakhir. Job backup (spatie/laravel-backup)
 * sendiri menyusul di T-032; widget ini hanya membaca destinasi yang sudah
 * terkonfigurasi, dan aman tampil "belum ada backup" bila belum pernah jalan.
 */
final class BackupStatusWidget extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    protected function getStats(): array
    {
        $report = app(BackupStatus::class)->latest();

        if (! $report->reachable) {
            return [
                Stat::make('Backup terakhir', 'Disk tidak terjangkau')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger'),
            ];
        }

        if ($report->newestBackupAt === null) {
            return [
                Stat::make('Backup terakhir', 'Belum ada backup')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('warning'),
            ];
        }

        $at = $report->newestBackupAt->setTimezone('Asia/Jakarta');

        return [
            Stat::make('Backup terakhir', $at->translatedFormat('d M Y H:i'))
                ->description('WIB')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('success'),
        ];
    }
}
