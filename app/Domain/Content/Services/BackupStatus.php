<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use Carbon\CarbonImmutable;
use Spatie\Backup\BackupDestination\BackupDestinationFactory;
use Spatie\Backup\Config\Config;

/**
 * Status backup terakhir untuk widget dashboard (FR-027). Hanya membaca
 * destinasi yang sudah terkonfigurasi (`config('backup')`, bawaan paket);
 * job backup sendiri menyusul di T-032.
 */
final class BackupStatus
{
    public function latest(): BackupStatusReport
    {
        $config = app(Config::class);
        $destinations = BackupDestinationFactory::createFromArray($config);

        $newest = null;
        $reachable = false;

        foreach ($destinations as $destination) {
            if (! $destination->isReachable()) {
                continue;
            }

            $reachable = true;
            $backup = $destination->newestBackup();

            if ($backup === null) {
                continue;
            }

            $date = CarbonImmutable::instance($backup->date());

            if ($newest === null || $date->greaterThan($newest)) {
                $newest = $date;
            }
        }

        return new BackupStatusReport(
            reachable: $reachable,
            newestBackupAt: $newest,
        );
    }
}
