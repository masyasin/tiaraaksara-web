<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Services\SpmbClickStats;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * FR-027: total klik tombol Daftar 30 hari terakhir per jenjang, dibatasi scope
 * unit aktor (06 §4) lewat `SpmbClickStats`.
 *
 * Berbentuk daftar berbilah, bukan diagram Chart.js: nama dan angka tertulis
 * sebagai teks, sehingga jenjang tanpa klik tetap terbaca.
 */
final class SpmbClicksChartWidget extends Widget
{
    protected string $view = 'filament.widgets.spmb-clicks-by-unit';

    // 1 dari grid 2 kolom Dashboard, berdampingan dengan SpmbClicksTrendWidget.
    protected int|string|array $columnSpan = 1;

    // Dimuat sejak halaman dibuka, tidak menunggu digulir ke area pandang.
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -2;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    /**
     * @return array{rows: list<array{slug: string, label: string, total: int, share: float}>}
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $rows = $user instanceof User ? app(SpmbClickStats::class)->breakdownPerUnit($user) : [];

        // Panjang bilah relatif terhadap jenjang terbanyak.
        $max = max([1, ...array_column($rows, 'total')]);

        return [
            'rows' => array_map(
                static fn (array $row): array => [...$row, 'share' => round($row['total'] / $max, 4)],
                $rows,
            ),
        ];
    }
}
