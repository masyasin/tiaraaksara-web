<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Services\BackupStatus;
use App\Domain\Content\Services\SpmbClickStats;
use App\Filament\Resources\Revisions\RevisionResource;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * FR-027: ringkasan dashboard dalam satu baris kartu — revisi menunggu,
 * total klik 30 hari, dan status backup. Digabung jadi satu widget (bukan
 * tiga) agar Filament menatanya sebagai satu grid rapi (`StatsOverviewWidget`
 * menata kolom di dalam dirinya sendiri, bukan lintas widget).
 */
final class DashboardStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = -4;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    protected function getStats(): array
    {
        return [
            $this->pendingRevisionsStat(),
            $this->clicksStat(),
            $this->backupStat(),
        ];
    }

    private function pendingRevisionsStat(): Stat
    {
        $count = RevisionResource::getEloquentQuery()->submitted()->count();

        return Stat::make('Revisi menunggu', (string) $count)
            ->description('Dalam scope unit Anda')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color($count > 0 ? 'warning' : 'success');
    }

    private function clicksStat(): Stat
    {
        $total = array_sum(app(SpmbClickStats::class)->totalsPerUnit(Auth::user()));

        return Stat::make('Klik "Daftar" (30 hari)', (string) $total)
            ->description('Seluruh unit dalam scope')
            ->icon(Heroicon::OutlinedCursorArrowRays)
            ->color('info');
    }

    private function backupStat(): Stat
    {
        $report = app(BackupStatus::class)->latest();

        if (! $report->reachable) {
            return Stat::make('Backup terakhir', 'Disk tidak terjangkau')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color('danger');
        }

        if ($report->newestBackupAt === null) {
            return Stat::make('Backup terakhir', 'Belum ada backup')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color('warning');
        }

        $at = $report->newestBackupAt->setTimezone('Asia/Jakarta');

        return Stat::make('Backup terakhir', $at->translatedFormat('d M Y H:i'))
            ->description('WIB')
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('success');
    }
}
