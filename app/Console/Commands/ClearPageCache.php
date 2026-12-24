<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Buang cache halaman publik (CLAUDE §6). Hanya store `tiara.cache.store`
 * ('page', terpisah dari store cache aplikasi default) yang dibuang —
 * tidak ikut membuang cache lain yang kebetulan memakai store yang sama.
 */
final class ClearPageCache extends Command
{
    protected $signature = 'tiara:clear-page-cache';

    protected $description = 'Buang seluruh cache halaman situs publik';

    public function handle(): int
    {
        Cache::store((string) config('tiara.cache.store'))->flush();

        $this->info('Cache halaman situs publik dibuang.');

        return self::SUCCESS;
    }
}
