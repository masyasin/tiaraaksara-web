<?php

declare(strict_types=1);

use App\Logging\RedactSecrets;
use Illuminate\Support\Facades\Route;
use Monolog\Level;
use Monolog\LogRecord;
use Tests\TestCase;

it('mengunci default produksi yang aman di .env.example', function (): void {
    $env = (string) file_get_contents(base_path('.env.example'));

    expect($env)
        ->toContain('APP_ENV=production')
        ->toContain('APP_DEBUG=false')
        ->toContain('LOG_LEVEL=warning')
        ->toContain('CSP_ENFORCE=true')
        ->toContain('LIVEWIRE_CSP_SAFE=false');
});

it('menyajikan halaman 500 generik tanpa stack trace saat debug mati', function (): void {
    /** @var TestCase $this */
    config(['app.debug' => false]);

    Route::get('/_security/boom', function (): never {
        throw new RuntimeException('pesan-rahasia-tidak-boleh-bocor');
    });

    $response = $this->get('http://'.(string) config('tiara.domain').'/_security/boom');

    $response->assertStatus(500);
    $response->assertSee('<h1>Terjadi Kesalahan</h1>', false);
    $response->assertDontSee('pesan-rahasia-tidak-boleh-bocor');
    $response->assertDontSee('RuntimeException');

    expect($response->headers->get('X-Request-Id'))->not->toBeNull();
    expect((string) $response->headers->get('Content-Security-Policy'))->toContain("default-src 'self'");
});

it('menyamarkan rahasia di konteks dan pesan log', function (): void {
    $record = new LogRecord(
        datetime: new DateTimeImmutable,
        channel: 'security',
        level: Level::Warning,
        message: 'login gagal token=abc123 untuk budi',
        context: [
            'password' => 'sangat-rahasia',
            'nested' => ['secret' => 'nilai-secret', 'user' => 'budi'],
            'status_code' => 500,
        ],
    );

    $redacted = (new RedactSecrets)($record);

    expect($redacted->message)->not->toContain('abc123')->toContain(RedactSecrets::REDACTED);
    expect($redacted->context['password'])->toBe(RedactSecrets::REDACTED);
    expect($redacted->context['nested']['secret'])->toBe(RedactSecrets::REDACTED);
    expect($redacted->context['nested']['user'])->toBe('budi');
    expect($redacted->context['status_code'])->toBe(500);
});
