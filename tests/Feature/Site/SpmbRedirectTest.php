<?php

declare(strict_types=1);

use App\Domain\Content\Models\SiteSetting;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
});

afterEach(function (): void {
    Carbon::setTestNow();
});

/**
 * @param  array<string, mixed>  $query
 */
function daftarUrl(array $query = [], string $subdomain = ''): string
{
    $host = ($subdomain === '' ? '' : $subdomain.'.').(string) config('tiara.domain');
    $suffix = $query === [] ? '' : '?'.http_build_query($query);

    return 'http://'.$host.'/daftar'.$suffix;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function daftarUnit(array $attributes = []): Unit
{
    return Unit::factory()->create([
        'slug' => 'sdit',
        'name' => 'SDIT Tiara Aksara',
        'spmb_status' => 'open',
        ...$attributes,
    ]);
}

/**
 * @return list<array{day: string, unit_slug: string, source: string, utm_source: string, clicks: int}>
 */
function daftarClicks(): array
{
    return DB::table('spmb_clicks')->orderBy('id')->get()
        ->map(static fn (object $row): array => [
            'day' => substr((string) $row->day, 0, 10),
            'unit_slug' => (string) $row->unit_slug,
            'source' => (string) $row->source,
            'utm_source' => (string) $row->utm_source,
            'clicks' => (int) $row->clicks,
        ])
        ->values()
        ->all();
}

it('mengalihkan ke aplikasi SPMB dan mencatat klik pada tanggal WIB', function (): void {
    /** @var TestCase $this */
    // 20.00 UTC = 03.00 WIB keesokan harinya.
    Carbon::setTestNow(Carbon::parse('2026-12-25 20:00:00', 'UTC'));
    daftarUnit();

    $response = $this->get(daftarUrl(['unit' => 'sdit', 'src' => 'hero']));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))
        ->toBe('https://spmb.tiaraaksara.sch.id/?unit=sdit&utm_source=website&utm_medium=hero')
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and(daftarClicks())->toBe([
            ['day' => '2026-12-26', 'unit_slug' => 'sdit', 'source' => 'hero', 'utm_source' => '', 'clicks' => 1],
        ]);
});

it('menambah hitungan pada ember yang sama, bukan baris baru', function (): void {
    /** @var TestCase $this */
    daftarUnit();

    $this->get(daftarUrl(['unit' => 'sdit', 'src' => 'nav']))->assertStatus(302);
    $this->get(daftarUrl(['unit' => 'sdit', 'src' => 'nav']))->assertStatus(302);

    expect(daftarClicks())->toHaveCount(1)
        ->and(daftarClicks()[0]['clicks'])->toBe(2);
});

it('meneruskan parameter UTM yang sah dan mencatat utm_source', function (): void {
    /** @var TestCase $this */
    daftarUnit();

    $response = $this->get(daftarUrl([
        'unit' => 'sdit',
        'src' => 'footer',
        'utm_source' => 'instagram',
        'utm_medium' => 'bio',
        'utm_campaign' => 'spmb-2027',
    ]));

    expect($response->headers->get('Location'))
        ->toBe('https://spmb.tiaraaksara.sch.id/?unit=sdit&utm_source=instagram&utm_medium=bio&utm_campaign=spmb-2027')
        ->and(daftarClicks()[0]['utm_source'])->toBe('instagram');
});

it('tidak meneruskan utm yang tidak cocok pola', function (string $junk): void {
    /** @var TestCase $this */
    daftarUnit();

    $response = $this->get(daftarUrl([
        'unit' => 'sdit',
        'src' => 'hero',
        'utm_source' => $junk,
        'utm_medium' => $junk,
        'utm_campaign' => $junk,
    ]));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))
        ->toBe('https://spmb.tiaraaksara.sch.id/?unit=sdit&utm_source=website&utm_medium=hero')
        ->and(daftarClicks()[0]['utm_source'])->toBe('');
})->with([
    'spasi' => 'a b',
    'tag' => '<script>',
    'url' => 'https://evil.example',
    'terlalu panjang' => str_repeat('a', 61),
    'baris baru di tengah' => "a\r\nb",
]);

it('tidak galat saat parameter dikirim sebagai array', function (): void {
    /** @var TestCase $this */
    daftarUnit();

    $response = $this->get(daftarUrl().'?unit[]=sdit&src[]=hero&utm_source[]=x');

    $response->assertStatus(302);
    expect($response->headers->get('Location'))
        ->toBe('https://spmb.tiaraaksara.sch.id/?utm_source=website&utm_medium=other')
        ->and(daftarClicks())->toBe([
            ['day' => Carbon::now('Asia/Jakarta')->toDateString(), 'unit_slug' => 'semua', 'source' => 'other', 'utm_source' => '', 'clicks' => 1],
        ]);
});

it('mencatat src yang tidak dikenal sebagai other', function (?string $src): void {
    /** @var TestCase $this */
    daftarUnit();

    $this->get(daftarUrl($src === null ? ['unit' => 'sdit'] : ['unit' => 'sdit', 'src' => $src]))->assertStatus(302);

    expect(daftarClicks()[0]['source'])->toBe('other');
})->with([
    'tag' => '<script>',
    'tak dikenal' => 'banner',
    'kosong' => null,
]);

it('tidak menghitung klik dari bot', function (string $agent): void {
    /** @var TestCase $this */
    daftarUnit();

    $response = $this->withHeader('User-Agent', $agent)->get(daftarUrl(['unit' => 'sdit', 'src' => 'hero']));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))->toStartWith('https://spmb.tiaraaksara.sch.id/')
        ->and(daftarClicks())->toBe([]);
})->with([
    'googlebot' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    'crawler' => 'SomeCrawler/1.0',
    'spider' => 'Baiduspider/2.0',
    'preview' => 'Slack-LinkPreview 1.0',
]);

it('tidak menghitung permintaan HEAD sebagai klik', function (): void {
    /** @var TestCase $this */
    daftarUnit();

    $this->call('HEAD', daftarUrl(['unit' => 'sdit', 'src' => 'hero']))->assertStatus(302);

    expect(daftarClicks())->toBe([]);
});

it('memperlakukan unit tak dikenal atau nonaktif sebagai tanpa unit', function (string $slug): void {
    /** @var TestCase $this */
    daftarUnit();
    daftarUnit(['slug' => 'tkit', 'is_active' => false, 'spmb_status' => 'closed']);

    $response = $this->get(daftarUrl(['unit' => $slug, 'src' => 'hero']));

    expect($response->headers->get('Location'))
        ->toBe('https://spmb.tiaraaksara.sch.id/?utm_source=website&utm_medium=hero')
        ->and(daftarClicks()[0]['unit_slug'])->toBe('semua');
})->with([
    'tak dikenal' => 'tidakada',
    'nonaktif' => 'tkit',
    'huruf besar' => 'SDIT',
    'sampah' => "sdit' OR 1=1 --",
]);

it('mengalihkan ke beranda portal bila spmb_url unit di luar allowlist', function (string $spmbUrl): void {
    /** @var TestCase $this */
    daftarUnit(['spmb_url' => $spmbUrl]);

    $response = $this->get(daftarUrl(['unit' => 'sdit', 'src' => 'hero']));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))->toBe('http://'.(string) config('tiara.domain'))
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and(DB::table('audit_logs')->where('action', 'security.spmb_url_rejected')->count())->toBe(1);
})->with([
    'host lain' => 'https://spmb-palsu.example.com/daftar',
    'http' => 'http://spmb.tiaraaksara.sch.id/daftar',
    // parse_url membaca host-nya sebagai spmb.*, browser membaca evil.example.
    'garis miring terbalik' => 'https://evil.example\\@spmb.tiaraaksara.sch.id/daftar',
    'info pengguna' => 'https://evil.example@spmb.tiaraaksara.sch.id/daftar',
    'baris baru' => "https://spmb.tiaraaksara.sch.id/\r\nSet-Cookie: a=b",
]);

it('mengalihkan unit yang ditutup ke WhatsApp panitia unit', function (): void {
    /** @var TestCase $this */
    daftarUnit(['spmb_status' => 'closed', 'whatsapp_e164' => '+6281111111111']);
    SiteSetting::set(SiteSetting::CONTACT_WHATSAPP, '6282222222222');

    $response = $this->get(daftarUrl(['unit' => 'sdit', 'src' => 'hero']));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))->toBe(
        'https://wa.me/6281111111111?text='.rawurlencode("Assalamu'alaikum, saya ingin bertanya tentang pendaftaran SDIT Tiara Aksara."),
    )
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and(daftarClicks()[0]['unit_slug'])->toBe('sdit');
});

it('memakai WhatsApp global bila unit tidak punya nomor', function (): void {
    /** @var TestCase $this */
    daftarUnit(['spmb_status' => 'closed', 'whatsapp_e164' => null]);
    // Halaman Pengaturan menerima teks bebas, termasuk format lokal.
    SiteSetting::set(SiteSetting::CONTACT_WHATSAPP, '0822-2222-2222');

    $response = $this->get(daftarUrl(['unit' => 'sdit']));

    expect($response->headers->get('Location'))->toStartWith('https://wa.me/6282222222222?text=');
});

it('mengalihkan ke beranda portal bila ditutup dan tidak ada nomor sama sekali', function (): void {
    /** @var TestCase $this */
    daftarUnit(['spmb_status' => 'closed', 'whatsapp_e164' => null]);

    $response = $this->get(daftarUrl(['unit' => 'sdit']));

    expect($response->headers->get('Location'))->toBe('http://'.(string) config('tiara.domain'));
});

it('tetap ke SPMB bila perilaku tutup diatur spmb', function (): void {
    /** @var TestCase $this */
    daftarUnit(['spmb_status' => 'closed', 'whatsapp_e164' => '6281111111111']);
    SiteSetting::set(SiteSetting::SPMB_CLOSED_BEHAVIOR, 'spmb');

    $response = $this->get(daftarUrl(['unit' => 'sdit']));

    expect($response->headers->get('Location'))->toStartWith('https://spmb.tiaraaksara.sch.id/?unit=sdit');
});

it('tetap ke SPMB bila status unit segera dibuka', function (): void {
    /** @var TestCase $this */
    daftarUnit(['spmb_status' => 'soon', 'whatsapp_e164' => '6281111111111']);

    $response = $this->get(daftarUrl(['unit' => 'sdit']));

    expect($response->headers->get('Location'))->toStartWith('https://spmb.tiaraaksara.sch.id/?unit=sdit');
});

it('tetap mengalihkan setelah 60 permintaan per menit tetapi berhenti mencatat', function (): void {
    /** @var TestCase $this */
    Carbon::setTestNow(Carbon::parse('2026-12-25 03:00:00', 'UTC'));
    daftarUnit();

    foreach (range(1, 62) as $attempt) {
        $response = $this->get(daftarUrl(['unit' => 'sdit', 'src' => 'hero']));

        $response->assertStatus(302);
        expect($response->headers->get('Location'))->toStartWith('https://spmb.tiaraaksara.sch.id/?unit=sdit');
    }

    expect(daftarClicks()[0]['clicks'])->toBe(60);

    // IP lain punya jatah sendiri.
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->get(daftarUrl(['unit' => 'sdit', 'src' => 'hero']))
        ->assertStatus(302);

    expect(daftarClicks()[0]['clicks'])->toBe(61);
});

it('mengalihkan /daftar di subdomain jenjang lama ke domain utama, klik dihitung sekali', function (): void {
    /** @var TestCase $this */
    daftarUnit();
    $query = ['unit' => 'sdit', 'src' => 'unit-card'];

    $old = $this->get(daftarUrl($query, 'sdit'));

    $old->assertStatus(301);
    expect($old->headers->get('Location'))->toBe(daftarUrl($query))
        ->and(daftarClicks())->toBe([]);

    $response = $this->get(daftarUrl($query));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))->toStartWith('https://spmb.tiaraaksara.sch.id/?unit=sdit')
        ->and(daftarClicks()[0]['source'])->toBe('unit-card')
        ->and(daftarClicks()[0]['clicks'])->toBe(1);
});

it('mendaftarkan satu rute /daftar, di domain utama', function (): void {
    expect(route('site.daftar'))->toEndWith('//'.(string) config('tiara.domain').'/daftar')
        ->and(Route::has('unit.daftar'))->toBeFalse();
});
