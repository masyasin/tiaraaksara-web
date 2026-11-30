<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\SpmbClick;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregat klik tombol Daftar untuk widget dashboard (FR-027). `spmb_clicks`
 * disimpan per `unit_slug`, bukan `unit_id` (04 §5.3), jadi scope unit (06
 * §4 catatan) diterapkan di sini lewat pemetaan slug, bukan `UnitScope`.
 */
final class SpmbClickStats
{
    public const WINDOW_DAYS = 30;

    /**
     * Total klik 30 hari terakhir per unit, dibatasi scope unit `$user`.
     * `$user` null (proses konsol) mengembalikan seluruh unit tanpa batas.
     *
     * @return array<string, int> Kunci `unit_slug`, nilai total klik.
     */
    public function totalsPerUnit(?User $user, int $days = self::WINDOW_DAYS): array
    {
        $since = CarbonImmutable::now('Asia/Jakarta')->subDays($days - 1)->toDateString();

        $query = SpmbClick::query()
            ->where('day', '>=', $since)
            ->selectRaw('unit_slug, SUM(clicks) as total')
            ->groupBy('unit_slug');

        if ($user instanceof User) {
            $slugs = $this->allowedSlugs($user);

            $query->whereIn('unit_slug', $slugs === [] ? [''] : $slugs);
        }

        /** @var Collection<string, int> $totals */
        $totals = $query->pluck('total', 'unit_slug')
            ->map(static fn (mixed $total): int => (int) $total);

        return $totals->all();
    }

    /**
     * Total klik per hari (seluruh unit dalam scope digabung), untuk tren
     * harian 30 hari terakhir. Hari tanpa klik sama sekali tetap muncul
     * dengan nilai 0 agar garis tren berkesinambungan (tidak bolong).
     *
     * Dibaca lewat query builder polos (`DB::table`), bukan model `SpmbClick`
     * — menghindari cast `day` => `date` Eloquent mengubah bentuk kunci array
     * saat dipakai sebagai `pluck($value, $key)`.
     *
     * @return array<string, int> Kunci `Y-m-d`, terurut tanggal menaik.
     */
    public function dailyTotals(?User $user, int $days = self::WINDOW_DAYS): array
    {
        $since = CarbonImmutable::now('Asia/Jakarta')->subDays($days - 1)->toDateString();

        $query = DB::table('spmb_clicks')
            ->where('day', '>=', $since)
            ->selectRaw('day, SUM(clicks) as total')
            ->groupBy('day');

        if ($user instanceof User) {
            $slugs = $this->allowedSlugs($user);

            $query->whereIn('unit_slug', $slugs === [] ? [''] : $slugs);
        }

        /** @var Collection<string, int> $rows */
        $rows = $query->pluck('total', 'day')
            ->map(static fn (mixed $total): int => (int) $total);

        $series = [];

        for ($daysAgo = $days - 1; $daysAgo >= 0; $daysAgo--) {
            $date = CarbonImmutable::now('Asia/Jakarta')->subDays($daysAgo)->toDateString();
            $series[$date] = $rows[$date] ?? 0;
        }

        return $series;
    }

    /**
     * Slug unit dalam scope `$user` (06 §4 catatan 4: hanya unitnya sendiri
     * untuk admin_unit). `semua` (klik portal tanpa unit) hanya untuk
     * pemegang `all_units`.
     *
     * @return list<string>
     */
    private function allowedSlugs(User $user): array
    {
        if ($user->all_units) {
            return [...Unit::query()->pluck('slug')->all(), 'semua'];
        }

        $unitIds = $user->scopeUnitIds();

        if ($unitIds === []) {
            return [];
        }

        return Unit::query()->whereIn('id', $unitIds)->pluck('slug')->all();
    }
}
