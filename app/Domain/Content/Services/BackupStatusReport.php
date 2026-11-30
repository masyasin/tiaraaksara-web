<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use Carbon\CarbonImmutable;

/**
 * Hasil `BackupStatus::latest()`. `reachable` palsu berarti tidak ada disk
 * tujuan backup yang bisa diakses (misal belum dikonfigurasi); `newestBackupAt`
 * null berarti disk terjangkau tapi belum ada arsip backup sama sekali.
 */
final readonly class BackupStatusReport
{
    public function __construct(
        public bool $reachable,
        public ?CarbonImmutable $newestBackupAt,
    ) {}

    public function hasBackup(): bool
    {
        return $this->newestBackupAt !== null;
    }
}
