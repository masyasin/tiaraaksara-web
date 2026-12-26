<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

beforeEach(function (): void {
    Route::get('/_security/probe', fn (): Response => response((string) Vite::cspNonce()));
});

/**
 * @return array<string, string>
 */
function cspDirectives(string $header): array
{
    $directives = [];

    foreach (explode(';', $header) as $part) {
        $part = trim($part);

        if ($part === '') {
            continue;
        }

        [$name, $value] = array_pad(explode(' ', $part, 2), 2, '');
        $directives[$name] = trim($value);
    }

    return $directives;
}

function tiaraHost(string $subdomain = ''): string
{
    $domain = (string) config('tiara.domain');

    return $subdomain === '' ? $domain : $subdomain.'.'.$domain;
}

it('mengirim header keamanan dan CSP situs ber-nonce tanpa unsafe', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.tiaraHost().'/_security/probe');

    $response->assertOk();

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    expect($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');
    expect($response->headers->get('X-Frame-Options'))->toBe('DENY');
    expect($response->headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin');
    expect($response->headers->get('Permissions-Policy'))->toBe('camera=(), microphone=(), geolocation=(), payment=()');
    expect((string) $response->headers->get('X-Request-Id'))->not->toBeEmpty();

    $headers = $response->headers->all();
    $csp = (string) $response->headers->get('Content-Security-Policy');
    $directives = cspDirectives($csp);

    expect(array_key_exists('content-security-policy-report-only', $headers))->toBeFalse();
    expect($directives['script-src'])->toContain("'self'");
    expect($directives['script-src'])->toContain("'nonce-");
    expect($directives['script-src'])->not->toContain("'unsafe-inline'");
    expect($directives['script-src'])->not->toContain("'unsafe-eval'");
    expect($directives['style-src'])->toContain("'nonce-");
    expect($directives['style-src'])->not->toContain("'unsafe-inline'");
    expect($directives['frame-ancestors'])->toBe("'none'");
    expect($directives['object-src'])->toBe("'none'");
    expect($directives['report-uri'])->toBe('/csp-report');

    preg_match('/nonce-([A-Za-z0-9_-]+)/', $directives['script-src'], $matches);
    $nonce = $matches[1] ?? '';

    expect($nonce)->not->toBeEmpty();
    expect($response->getContent())->toBe($nonce);
});

it('menambahkan HSTS dan upgrade-insecure-requests hanya pada HTTPS', function (): void {
    /** @var TestCase $this */
    $response = $this->get('https://'.tiaraHost().'/_security/probe');

    $response->assertOk();

    expect($response->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains');

    $directives = cspDirectives((string) $response->headers->get('Content-Security-Policy'));

    expect($directives)->toHaveKey('upgrade-insecure-requests');
});

it('memakai profil admin hanya di host admin', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.tiaraHost('admin').'/_security/probe');

    $response->assertOk();

    $directives = cspDirectives((string) $response->headers->get('Content-Security-Policy'));

    expect($directives['script-src'])->toContain("'nonce-");
    expect($directives['script-src'])->toContain("'unsafe-eval'");
    expect($directives['style-src'])->toContain("'unsafe-inline'");
    expect($directives['img-src'])->toContain('blob:');
    expect($directives['frame-ancestors'])->toBe("'none'");
    // Pratinjau foto FilePond berjalan di worker dari URL blob; hanya worker, bukan skrip halaman.
    expect($directives['worker-src'])->toBe("'self' blob:");
    expect($directives['script-src'])->not->toContain('blob:');
});

it('tetap memakai profil situs ketat di halaman jenjang dan pengalihan subdomain lamanya', function (): void {
    /** @var TestCase $this */
    $old = $this->get('http://'.tiaraHost('sdit').'/_security/probe');

    $old->assertStatus(301);
    $oldPolicy = (string) $old->headers->get('Content-Security-Policy');
    expect($oldPolicy)->not->toBeEmpty()
        ->and($oldPolicy)->not->toContain("'unsafe-eval'");

    // Halaman jenjang memakai host yang sama dengan portal.
    $response = $this->get('http://'.tiaraHost().'/_security/probe');

    $response->assertOk();

    $directives = cspDirectives((string) $response->headers->get('Content-Security-Policy'));

    expect($directives['script-src'])->not->toContain("'unsafe-eval'");
    expect($directives['style-src'])->not->toContain("'unsafe-inline'");
    expect($directives)->not->toHaveKey('worker-src');
});

it('mengirim CSP report-only saat CSP_ENFORCE mati', function (): void {
    /** @var TestCase $this */
    config(['tiara.security.csp.enforce' => false]);

    $response = $this->get('http://'.tiaraHost().'/_security/probe');

    $response->assertOk();

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse();
    expect((string) $response->headers->get('Content-Security-Policy-Report-Only'))
        ->toContain("default-src 'self'")
        ->toContain('report-uri /csp-report');
});

it('mempertahankan X-Request-Id yang sah dan mengganti yang tidak sah', function (): void {
    /** @var TestCase $this */
    $kept = $this->withHeader('X-Request-Id', 'abcdef1234567890')
        ->get('http://'.tiaraHost().'/_security/probe');

    expect($kept->headers->get('X-Request-Id'))->toBe('abcdef1234567890');

    $generated = $this->withHeader('X-Request-Id', 'bukan id!')
        ->get('http://'.tiaraHost().'/_security/probe');

    expect((string) $generated->headers->get('X-Request-Id'))->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/');
});

it('menyajikan halaman login panel dengan nonce yang sama di CSP dan HTML', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.tiaraHost('admin').'/login');

    $response->assertOk();

    $directives = cspDirectives((string) $response->headers->get('Content-Security-Policy'));

    preg_match('/nonce-([A-Za-z0-9_-]+)/', $directives['script-src'], $matches);
    $nonce = $matches[1] ?? '';

    expect($nonce)->not->toBeEmpty();
    expect($response->getContent())->toContain('nonce="'.$nonce.'"');
});
