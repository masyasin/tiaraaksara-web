<?php

declare(strict_types=1);

use Tests\TestCase;

beforeEach(function (): void {
    clearCspLogs();
});

afterEach(function (): void {
    clearCspLogs();
});

function clearCspLogs(): void
{
    foreach (glob(storage_path('logs/csp-*.log')) ?: [] as $file) {
        @unlink($file);
    }
}

function cspLogContents(): string
{
    $files = glob(storage_path('logs/csp-*.log')) ?: [];

    return $files === [] ? '' : (string) file_get_contents((string) end($files));
}

it('menerima laporan CSP dan mencatatnya tanpa query string', function (): void {
    /** @var TestCase $this */
    $response = $this->postJson('/csp-report', [
        'csp-report' => [
            'document-uri' => 'https://tiara.test/berita?token=rahasia',
            'violated-directive' => "script-src 'self'",
            'blocked-uri' => 'inline',
        ],
    ]);

    $response->assertNoContent();

    $log = cspLogContents();

    expect($log)->toContain('csp.violation');
    expect($log)->toContain("script-src 'self'");
    expect($log)->toContain('https://tiara.test/berita');
    expect($log)->not->toContain('rahasia');
});

it('menerima format Reporting API', function (): void {
    /** @var TestCase $this */
    $response = $this->postJson('/csp-report', [
        [
            'type' => 'csp-violation',
            'body' => [
                'documentURL' => 'https://tiara.test/',
                'effectiveDirective' => 'img-src',
                'blockedURL' => 'https://pihak-ketiga.test/gambar.png',
            ],
        ],
    ]);

    $response->assertNoContent();

    expect(cspLogContents())
        ->toContain('img-src')
        ->toContain('https://pihak-ketiga.test/gambar.png');
});

it('membatasi 30 laporan per menit per IP', function (): void {
    /** @var TestCase $this */
    $payload = ['csp-report' => ['violated-directive' => "style-src 'self'"]];

    for ($i = 0; $i < 30; $i++) {
        $this->postJson('/csp-report', $payload)->assertNoContent();
    }

    $this->postJson('/csp-report', $payload)->assertStatus(429);
});
