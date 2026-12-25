<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/** Jadwal yang perintahnya memuat teks `$command`. */
function scheduled(string $command): Event
{
    $matches = array_values(array_filter(
        app(Schedule::class)->events(),
        static fn (Event $event): bool => str_contains((string) $event->command, $command),
    ));

    expect($matches)->toHaveCount(1, "Jadwal `{$command}` harus ada tepat satu.");

    return $matches[0];
}

it('menjadwalkan tugas operasional sesuai 03 §8.3', function (string $command, string $cron, ?string $timezone): void {
    $event = scheduled($command);

    expect($event->expression)->toBe($cron);

    if ($timezone !== null) {
        expect($event->timezone)->toBe($timezone);
    }
})->with([
    'antrean' => ['queue:work --stop-when-empty --max-time=50 --tries=3', '* * * * *', null],
    'terbit terjadwal' => ['tiara:publish-scheduled', '*/5 * * * *', null],
    'integritas' => ['tiara:integrity-check', '*/15 * * * *', null],
    'retensi' => ['tiara:retention', '0 1 * * *', 'Asia/Jakarta'],
    'backup' => ['tiara:backup', '0 2 * * *', 'Asia/Jakarta'],
    'antrean gagal' => ['queue:prune-failed --hours=720', '0 3 * * *', 'Asia/Jakarta'],
    'token reset' => ['auth:clear-resets', '0 3 * * *', 'Asia/Jakarta'],
    'media' => ['media-library:clean --force', '0 3 * * *', 'Asia/Jakarta'],
    'pantau backup' => ['backup:monitor', '0 6 * * *', 'Asia/Jakarta'],
]);

it('cek integritas tetap jalan saat situs diturunkan, hanya di server', function (): void {
    $event = scheduled('tiara:integrity-check');

    expect($event->evenInMaintenanceMode)->toBeTrue()
        ->and($event->environments)->toBe(['production', 'staging']);
});

it('kunci antrean kedaluwarsa cepat bila proses dibunuh hosting', function (): void {
    expect(scheduled('queue:work')->expiresAt)->toBe(5);
});
