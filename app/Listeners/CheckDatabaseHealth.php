<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;

/**
 * `/up` menjawab 500 bila database tidak terjangkau (FR-034). Ditemukan
 * otomatis oleh Laravel dari folder app/Listeners.
 */
final class CheckDatabaseHealth
{
    public function handle(DiagnosingHealth $event): void
    {
        DB::connection()->select('select 1');
    }
}
