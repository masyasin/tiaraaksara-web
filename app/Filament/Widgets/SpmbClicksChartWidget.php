<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Services\SpmbClickStats;
use App\Models\Unit;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

/**
 * FR-027: total klik tombol Daftar 30 hari terakhir per unit, dibatasi scope
 * unit aktor (06 §4) lewat `SpmbClickStats`.
 */
final class SpmbClicksChartWidget extends ChartWidget
{
    protected ?string $heading = 'Klik "Daftar" (30 hari terakhir)';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $totals = app(SpmbClickStats::class)->totalsPerUnit(Auth::user());

        $labels = Unit::query()
            ->whereIn('slug', array_keys($totals))
            ->orderBy('sort_order')
            ->pluck('short_name', 'slug');

        $data = [];
        $chartLabels = [];

        foreach ($totals as $slug => $total) {
            $chartLabels[] = $slug === 'semua' ? 'Portal' : ($labels[$slug] ?? $slug);
            $data[] = $total;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Klik',
                    'data' => $data,
                    // Warna primer panel (AdminPanelProvider::panel() ->colors()).
                    'backgroundColor' => '#0D3A2D',
                ],
            ],
            'labels' => $chartLabels,
        ];
    }
}
