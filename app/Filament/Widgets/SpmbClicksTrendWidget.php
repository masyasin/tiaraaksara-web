<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Services\SpmbClickStats;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * FR-027: tren harian klik tombol Daftar, 30 hari terakhir, digabung seluruh
 * unit dalam scope aktor (06 §4) lewat `SpmbClickStats::dailyTotals()`.
 * Melengkapi `SpmbClicksChartWidget` (total per unit) dengan sudut pandang
 * naik-turun dari waktu ke waktu. Warna garis, grid, dan tooltip diatur
 * `theme.css` agar mengikuti tema terang dan gelap.
 */
final class SpmbClicksTrendWidget extends ChartWidget
{
    protected ?string $heading = 'Tren klik "Daftar" harian';

    // 1 dari grid 2 kolom Dashboard — berdampingan dengan SpmbClicksChartWidget.
    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '260px';

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -3;

    /**
     * @var array<string, int>|null
     */
    private ?array $daily = null;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    public function getDescription(): string
    {
        $daily = $this->daily();
        $total = array_sum($daily);

        if ($total === 0) {
            return 'Belum ada klik dalam 30 hari terakhir';
        }

        $peak = max($daily);
        $peakDate = (string) array_search($peak, $daily, true);

        return "{$total} klik, terbanyak {$peak} pada ".$this->shortDate($peakDate);
    }

    /**
     * Angka yang sama sebagai tabel, untuk pembaca layar (grafik di kanvas
     * tidak terbaca). Hanya hari yang ada kliknya.
     */
    public function getChartAssistiveContent(): HtmlString
    {
        $rows = '';

        foreach (array_filter($this->daily()) as $date => $total) {
            $rows .= '<tr><th scope="row">'.e($this->shortDate($date)).'</th><td>'.$total.'</td></tr>';
        }

        return new HtmlString('<table><caption>Klik per hari (hari tanpa klik tidak dicantumkan)</caption>'.$rows.'</table>');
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
        $daily = $this->daily();

        return [
            'datasets' => [
                [
                    'label' => 'Klik',
                    'data' => array_values($daily),
                    'fill' => true,
                    // Lengkung monoton: tidak melampaui titik, jadi tidak pernah turun di bawah nol.
                    'cubicInterpolationMode' => 'monotone',
                    'borderWidth' => 2,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'pointHitRadius' => 16,
                ],
            ],
            'labels' => array_map($this->shortDate(...), array_keys($daily)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['ticks' => ['maxTicksLimit' => 6, 'maxRotation' => 0]],
                'y' => ['beginAtZero' => true, 'suggestedMax' => 4, 'ticks' => ['precision' => 0, 'maxTicksLimit' => 5]],
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function daily(): array
    {
        return $this->daily ??= app(SpmbClickStats::class)->dailyTotals(Auth::user());
    }

    private function shortDate(string $date): string
    {
        return CarbonImmutable::parse($date)->translatedFormat('d M');
    }
}
