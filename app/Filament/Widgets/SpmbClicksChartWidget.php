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
    /**
     * Palet warna per batang (bukan token CSS situs 07 §2.2 — ini konfigurasi
     * chart.js admin, dipilih agar kontras & enak dilihat di tema terang/gelap).
     *
     * @var list<string>
     */
    private const PALETTE = [
        '#0764B0', // biru primer panel
        '#475569', // abu, agar tidak kembar dengan biru primer
        '#D97706',
        '#DB2777',
        '#7C3AED',
        '#059669',
        '#DC2626',
    ];

    protected ?string $heading = 'Klik "Daftar" (30 hari terakhir)';

    // 1 dari grid 2 kolom Dashboard — berdampingan dengan SpmbClicksTrendWidget
    // (keduanya diisi penuh via CSS section, tidak menyisakan ruang kosong).
    protected int|string|array $columnSpan = 1;

    // Chart tetap dimuat sejak halaman dibuka, tidak menunggu digulir ke
    // area pandang (default lazy Filament membuatnya tampak macet "Memuat...").
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -2;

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
        $colors = [];
        $index = 0;

        foreach ($totals as $slug => $total) {
            $chartLabels[] = $slug === 'semua' ? 'Portal' : ($labels[$slug] ?? $slug);
            $data[] = $total;
            $colors[] = self::PALETTE[$index % count(self::PALETTE)];
            $index++;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Klik',
                    'data' => $data,
                    'backgroundColor' => $colors,
                ],
            ],
            'labels' => $chartLabels,
        ];
    }
}
