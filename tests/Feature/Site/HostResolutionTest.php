<?php

declare(strict_types=1);

use App\Domain\Content\SiteContext;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
    $this->seed(UnitSeeder::class);
});

function hostFor(string $subdomain = ''): string
{
    $domain = strtolower((string) config('tiara.domain'));

    return $subdomain === '' ? $domain : $subdomain.'.'.$domain;
}

it('menyajikan portal di apex dengan konteks portal', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.hostFor().'/');

    $response->assertOk();

    /** @var SiteContext $context */
    $context = app(SiteContext::class);

    expect($context->isPortal())->toBeTrue();
    expect($context->unit)->toBeNull();
});

it('menyajikan enam unit dari alamat path dengan konteks masing-masing', function (): void {
    foreach (array_keys((array) config('tiara.units')) as $slug) {
        /** @var TestCase $this */
        $slug = (string) $slug;

        $this->get('http://'.hostFor().'/'.SiteContext::pathFor($slug))->assertOk();

        /** @var SiteContext $context */
        $context = app(SiteContext::class);

        expect($context->isUnit())->toBeTrue();
        expect($context->unit)->toBe($slug);
    }
});

it('mengalihkan www ke apex 301 dengan path dan query tetap', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://www.'.hostFor().'/berita?tag=spmb');

    $response->assertStatus(301);

    expect($response->headers->get('Location'))->toBe('http://'.hostFor().'/berita?tag=spmb');
});

it('mengalihkan slug tidak dikenal ke portal 301', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://tidak-ada.'.hostFor().'/halaman?x=1');

    $response->assertStatus(301);

    expect($response->headers->get('Location'))->toBe('http://'.hostFor().'/halaman?x=1');
});

it('meneruskan host admin ke panel Filament', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://admin.'.hostFor().'/');

    $response->assertStatus(302);

    expect((string) $response->headers->get('Location'))->toContain('/login');
});

it('menolak host di luar TIARA_DOMAIN lewat TrustHosts', function (): void {
    /** @var TestCase $this */
    $original = (string) app()->make('env');
    app()->instance('env', 'production');

    try {
        $this->get('http://evil.example/')->assertStatus(400);
    } finally {
        app()->instance('env', $original);
        Request::setTrustedHosts([]);
    }
});
