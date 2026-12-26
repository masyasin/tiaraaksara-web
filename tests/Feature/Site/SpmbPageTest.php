<?php

declare(strict_types=1);

use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
});

it('menyajikan halaman Informasi SPMB di host apex dengan meta sendiri dan data halaman', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    $response = $this->get('http://'.$domain.'/spmb');
    $response->assertOk();
    $html = (string) $response->getContent();

    expect($html)->toContain('<title>Informasi SPMB')
        ->and($html)->toContain('rel="canonical" href="http://'.$domain.'/spmb"')
        ->and($html)->toContain('id="page-data"')
        ->and($html)->toContain('<div id="site-root">')
        ->and((string) $response->headers->get('Cache-Control'))->toContain('private');
});

it('tidak menyajikan /spmb di bawah alamat jenjang', function (): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    $this->get('http://'.(string) config('tiara.domain').'/sd/spmb')->assertNotFound();
});

it('memasukkan /spmb ke sitemap sekali, tanpa salinan per jenjang', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    $sitemap = (string) $this->get('http://'.$domain.'/sitemap.xml')->getContent();

    expect($sitemap)->toContain('<loc>http://'.$domain.'/spmb</loc>')
        ->and($sitemap)->not->toContain('/sd/spmb');
});
