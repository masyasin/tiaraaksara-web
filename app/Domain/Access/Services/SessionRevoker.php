<?php

declare(strict_types=1);

namespace App\Domain\Access\Services;

use Illuminate\Support\Facades\DB;

/**
 * Pencabutan sesi (SEC-024). Sesi disimpan di tabel `sessions`
 * (`SESSION_DRIVER=database`, CLAUDE.md §2) sehingga dihapus langsung
 * lewat query, tanpa Redis/penyimpanan sesi lain.
 */
final class SessionRevoker
{
    public function forUser(int $userId): int
    {
        return DB::table('sessions')->where('user_id', $userId)->delete();
    }

    public function all(): int
    {
        return DB::table('sessions')->delete();
    }
}
