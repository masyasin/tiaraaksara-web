<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Services\SpmbClickStats;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

/**
 * FR-027: tren harian klik tombol Daftar, 30 hari terakhir, digabung seluruh
 * unit dalam scope aktor (06 §4) lewat `SpmbClickStats::dailyTotals()`.
 * Melengkapi `SpmbClicksChartWidget` (total per unit) dengan sudut pandang
 * naik-turun dari waktu ke waktu.
 */
final class SpmbClicksTrendWidget extends ChartWidget
{
    protected ?string $heading = 'Tren klik "Daftar" harian (30 hari)';

    // 1 dari grid 2 kolom Dashboard — berdampingan dengan SpmbClicksChartWidget.
    protected int|string|array $columnSpan = 1;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -3;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $daily = app(SpmbClickStats::class)->dailyTotals(Auth::user());

        $labels = array_map(
            static fn (string $date): string => CarbonImmutable::parse($date)->translatedFormat('d M'),
            array_keys($daily),
        );

        return [
            'datasets' => [
                [
                    'label' => 'Klik per hari',
                    'data' => array_values($daily),
                    'borderColor' => '#0E7C84',
                    'backgroundColor' => 'rgba(14, 124, 132, 0.15)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
