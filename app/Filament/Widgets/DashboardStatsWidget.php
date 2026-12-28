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

    /**
     * Warna kartu mengikuti keadaannya; gayanya di `theme.css` (`.tiara-stat`).
     */
    private function tinted(Stat $stat, string $color, string $class = ''): Stat
    {
        return $stat
            ->color($color)
            ->extraAttributes(['class' => trim("tiara-stat tiara-stat--{$color} {$class}")]);
    }

    private function pendingRevisionsStat(): Stat
    {
        $count = RevisionResource::getEloquentQuery()->submitted()->count();

        $stat = Stat::make('Revisi menunggu', (string) $count)
            ->description('Di unit yang Anda kelola')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck);

        return $this->tinted($stat, $count > 0 ? 'warning' : 'success');
    }

    private function clicksStat(): Stat
    {
        $daily = app(SpmbClickStats::class)->dailyTotals(Auth::user());
        $total = array_sum($daily);

        $stat = Stat::make('Klik "Daftar" (30 hari)', (string) $total)
            ->description('Gabungan unit yang Anda kelola')
            ->icon(Heroicon::OutlinedCursorArrowRays);

        // Garis mini tren di dasar kartu; garis rata tanpa klik tidak digambar.
        if ($total > 0) {
            $stat->chart(array_map(floatval(...), array_values($daily)));
        }

        return $this->tinted($stat, 'info');
    }

    private function backupStat(): Stat
    {
        $report = app(BackupStatus::class)->latest();

        if (! $report->reachable) {
            $stat = Stat::make('Backup terakhir', 'Disk tidak terjangkau')
                ->icon(Heroicon::OutlinedExclamationTriangle);

            return $this->tinted($stat, 'danger', 'tiara-stat--text');
        }

        if ($report->newestBackupAt === null) {
            $stat = Stat::make('Backup terakhir', 'Belum ada backup')
                ->icon(Heroicon::OutlinedExclamationTriangle);

            return $this->tinted($stat, 'warning', 'tiara-stat--text');
        }

        $at = $report->newestBackupAt->setTimezone('Asia/Jakarta');

        $stat = Stat::make('Backup terakhir', $at->translatedFormat('d M Y'))
            ->description('Pukul '.$at->format('H:i').' WIB')
            ->icon(Heroicon::OutlinedShieldCheck);

        return $this->tinted($stat, 'success', 'tiara-stat--text');
    }
}
