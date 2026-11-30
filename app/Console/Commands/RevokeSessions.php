<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Access\Services\SessionRevoker;
use Illuminate\Console\Command;

/**
 * Perintah darurat pencabutan sesi (SEC-024, 09 §9 "Penahanan").
 */
final class RevokeSessions extends Command
{
    protected $signature = 'tiara:revoke-sessions {user? : ID pengguna} {--all : Hapus seluruh sesi}';

    protected $description = 'Hapus sesi aktif satu pengguna, atau semua sesi dengan --all';

    public function handle(SessionRevoker $sessions): int
    {
        if ($this->option('all')) {
            $count = $sessions->all();
            $this->info("Menghapus {$count} sesi.");

            return self::SUCCESS;
        }

        $userId = $this->argument('user');

        if ($userId === null) {
            $this->error('Sebutkan ID pengguna, atau pakai --all untuk menghapus semua sesi.');

            return self::FAILURE;
        }

        $count = $sessions->forUser((int) $userId);
        $this->info("Menghapus {$count} sesi untuk pengguna #{$userId}.");

        return self::SUCCESS;
    }
}
