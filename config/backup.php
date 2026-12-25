<?php

use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;

/*
| Backup (FR-032, SEC-017, NFR-006). Dijalankan lewat `php artisan tiara:backup`,
| yang menolak arsip tanpa enkripsi dan mencatat audit.
|
| BACKUP_DISKS: daftar nama disk dipisah koma. Bawaan `local` hanya cadangan
| di hosting yang sama dan BELUM memenuhi SEC-017. Tujuan offsite (`s3`)
| membutuhkan adapter yang belum terpasang; lihat deploy/runbook/backup-restore.md.
*/

$name = env('APP_NAME', 'laravel-backup');

$disks = array_values(array_filter(array_map('trim', explode(',', (string) env('BACKUP_DISKS', 'local')))));

$maximumMegabytes = (int) env('BACKUP_MAX_MEGABYTES', 5000);

$alertEmail = (string) env('SECURITY_ALERT_EMAIL', '');
$hasAlertEmail = filter_var($alertEmail, FILTER_VALIDATE_EMAIL) !== false;
$mail = $hasAlertEmail ? ['mail'] : [];

return [

    'backup' => [
        'name' => $name,

        'source' => [
            'files' => [
                // Kode & vendor tidak dicadangkan: dipulihkan dari artefak rilis.
                // `.env` juga tidak: rahasia disimpan di password manager yayasan.
                'include' => [storage_path('app/public')],
                'exclude' => [],
                'follow_links' => false,
                'ignore_unreadable_directories' => false,
                // Berakhiran pemisah agar nama entri zip tidak diawali garis miring.
                'relative_path' => base_path().DIRECTORY_SEPARATOR,
            ],

            'databases' => [env('DB_CONNECTION', 'mariadb')],
        ],

        'database_dump_compressor' => null,
        'database_dump_file_timestamp_format' => null,
        'database_dump_filename_base' => 'database',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 9,
            'filename_prefix' => '',
            'disks' => $disks,
            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        'password' => env('BACKUP_ARCHIVE_PASSWORD'),
        'encryption' => 'aes256',
        'verify_backup' => true,

        'tries' => 1,
        'retry_delay' => 0,
    ],

    'notifications' => [
        'notifications' => [
            // Kegagalan backup sudah diberitahukan lewat audit
            // `system.backup_failed` (SEC-022); tidak dikirim dua kali.
            BackupHasFailedNotification::class => [],
            UnhealthyBackupWasFoundNotification::class => $mail,
            CleanupHasFailedNotification::class => $mail,
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],

        'notifiable' => Notifiable::class,

        'mail' => [
            // Paket mewajibkan alamat yang sah walau tidak ada yang dikirim.
            'to' => $hasAlertEmail ? $alertEmail : 'tanpa-penerima@example.invalid',

            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
                'name' => env('MAIL_FROM_NAME', 'Tiara Aksara'),
            ],
        ],

        'slack' => [
            'webhook_url' => '',
            'channel' => null,
            'username' => null,
            'icon' => null,
        ],
    ],

    'log_channel' => null,

    'monitor_backups' => [
        [
            'name' => $name,
            'disks' => $disks,
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => $maximumMegabytes,
            ],
        ],
    ],

    'cleanup' => [
        'strategy' => DefaultStrategy::class,

        // NFR-006: 7 harian + 4 mingguan + 3 bulanan.
        'default_strategy' => [
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 0,
            'keep_weekly_backups_for_weeks' => 4,
            'keep_monthly_backups_for_months' => 3,
            'keep_yearly_backups_for_years' => 0,
            // Pagar disk hosting; naikkan bila tujuan offsite sudah dipakai.
            'delete_oldest_backups_when_using_more_megabytes_than' => $maximumMegabytes,
        ],

        'tries' => 1,
        'retry_delay' => 0,
    ],

    // Kunci milik aplikasi: folder `mariadb-dump` bila tidak ada di PATH cron.
    'tiara' => [
        'dump_binary_path' => env('BACKUP_DUMP_BINARY_PATH'),
    ],

];
