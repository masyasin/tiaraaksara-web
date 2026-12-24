<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Menambah agregat klik tombol Daftar (BR-001, 04 §5.3): satu baris per
 * (hari WIB, unit, posisi tombol, utm_source). Tanpa IP, user agent, atau
 * cookie (SEC-021). Upsert agar dua klik bersamaan tidak saling menimpa.
 */
final class RecordSpmbClick
{
    public function handle(string $unitSlug, string $source, string $utmSource): void
    {
        DB::table('spmb_clicks')->upsert(
            [[
                'day' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
                'unit_slug' => $unitSlug,
                'source' => $source,
                'utm_source' => $utmSource,
                'clicks' => 1,
            ]],
            ['day', 'unit_slug', 'source', 'utm_source'],
            ['clicks' => DB::raw('clicks + 1')],
        );
    }
}
