<?php

declare(strict_types=1);

use App\Domain\Content\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function redirectUrl(string $path, string $subdomain = ''): string
{
    $host = ($subdomain === '' ? '' : $subdomain.'.').(string) config('tiara.domain');

    return 'http://'.$host.$path;
}

/**
 * Menulis baris langsung ke tabel, melewati validasi model — meniru data
 * yang diubah di luar aplikasi.
 */
function rawRedirect(string $fromPath, string $toUrl, int $status = 301, string $subdomain = ''): int
{
    return (int) DB::table('redirects')->insertGetId([
        'from_host' => ($subdomain === '' ? '' : $subdomain.'.').(string) config('tiara.domain'),
        'from_path' => $fromPath,
        'to_url' => $toUrl,
        'status_code' => $status,
        'hits' => 0,
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);
}

/**
 * @return array<string, mixed>
 */
function redirectRow(int $id): array
{
    return (array) DB::table('redirects')->where('id', $id)->first();
}

it('mengalihkan path lama apa pun kapital dan garis miring akhirnya, lalu menghitung hit', function (string $path): void {
    /** @var TestCase $this */
    Carbon::setTestNow(Carbon::parse('2026-12-25 03:00:00', 'UTC'));
    $id = rawRedirect('/sdit-tiara-aksara/', 'https://sdit.'.config('tiara.domain').'/');

    $response = $this->get(redirectUrl($path));

    $response->assertStatus(301);
    $row = redirectRow($id);

    expect($response->headers->get('Location'))->toBe('https://sdit.'.config('tiara.domain').'/')
        ->and((int) $row['hits'])->toBe(1)
        ->and((string) $row['last_hit_at'])->toBe('2026-12-25 03:00:00')
        // Hit bukan perubahan data.
        ->and((string) $row['updated_at'])->toBe('2026-01-01 00:00:00');
})->with([
    'kapital' => '/SDIT-Tiara-Aksara',
    'garis miring akhir' => '/sdit-tiara-aksara/',
    'dengan query' => '/sdit-tiara-aksara?utm=1',
]);

it('memakai status_code baris dan mengalihkan ke path internal', function (): void {
    /** @var TestCase $this */
    Redirect::query()->create([
        'from_host' => (string) config('tiara.domain'),
        'from_path' => '/lama',
        'to_url' => '/privasi',
        'status_code' => 302,
    ]);

    $response = $this->get(redirectUrl('/lama'));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))->toBe('/privasi')
        ->and($response->headers->get('X-Request-Id'))->not->toBeNull()
        ->and($response->headers->get('Content-Security-Policy'))->not->toBeNull();
});

it('menjawab 410 untuk baris berkode 410', function (): void {
    /** @var TestCase $this */
    $id = rawRedirect('/sudah-dihapus/', '/', 410);

    $response = $this->get(redirectUrl('/sudah-dihapus'));

    $response->assertStatus(410);
    expect($response->headers->get('Location'))->toBeNull()
        ->and((int) redirectRow($id)['hits'])->toBe(1);
});

it('mencocokkan path ber-percent-encoding', function (): void {
    /** @var TestCase $this */
    rawRedirect('/profil sekolah/', '/privasi');

    $this->get(redirectUrl('/Profil%20Sekolah'))->assertStatus(301);
});

it('berlaku di subdomain unit dan hanya untuk host asalnya', function (): void {
    /** @var TestCase $this */
    rawRedirect('/lama/', '/privasi', 301, 'sdit');

    $this->get(redirectUrl('/lama', 'sdit'))->assertStatus(301);
    $this->get(redirectUrl('/lama'))->assertNotFound();
});

it('membiarkan path yang tidak terdaftar tetap 404', function (): void {
    /** @var TestCase $this */
    rawRedirect('/lama/', '/privasi');

    $this->get(redirectUrl('/tidak-ada'))->assertNotFound();
});

it('tidak mengalihkan halaman yang ada', function (): void {
    /** @var TestCase $this */
    $id = rawRedirect('/robots.txt/', '/privasi');

    $this->get(redirectUrl('/robots.txt'))->assertOk();

    expect((int) redirectRow($id)['hits'])->toBe(0);
});

it('hanya mengalihkan GET dan HEAD', function (): void {
    /** @var TestCase $this */
    rawRedirect('/lama/', '/privasi');

    $this->post(redirectUrl('/lama'))->assertNotFound();
    $this->call('HEAD', redirectUrl('/lama'))->assertStatus(301);
});

it('tidak mengikuti tujuan yang tidak sah di database', function (string $toUrl): void {
    /** @var TestCase $this */
    $id = rawRedirect('/lama/', $toUrl);

    $response = $this->get(redirectUrl('/lama'));

    $response->assertNotFound();
    expect($response->headers->get('Location'))->toBeNull()
        ->and((int) redirectRow($id)['hits'])->toBe(0);
})->with([
    'host luar' => 'https://evil.example/',
    'protocol-relative' => '//evil.example/x',
    'garis miring terbalik' => '/\\evil.example',
    'userinfo terselubung' => 'https://evil.example\\@tiaraaksara.sch.id/',
    'imbuhan domain' => 'https://tiaraaksara.sch.id.evil.example/',
    'tanpa https' => 'http://tiaraaksara.sch.id/x',
    'skema javascript' => 'javascript:alert(1)',
    'karakter kendali' => "/x\r\nSet-Cookie: a=b",
    'menuju diri sendiri' => '/lama',
]);

it('tidak membentuk putaran antara dua redirect', function (): void {
    /** @var TestCase $this */
    rawRedirect('/a/', '/b');
    rawRedirect('/b/', '/a');

    $this->get(redirectUrl('/a'))->assertNotFound();
    $this->get(redirectUrl('/b'))->assertNotFound();
});
