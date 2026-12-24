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

it('tidak menyajikan /spmb di host unit', function (): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    $this->get('http://sdit.'.(string) config('tiara.domain').'/spmb')->assertNotFound();
});

it('memasukkan /spmb ke sitemap apex saja', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    expect((string) $this->get('http://'.$domain.'/sitemap.xml')->getContent())
        ->toContain('<loc>http://'.$domain.'/spmb</loc>')
        ->and((string) $this->get('http://sdit.'.$domain.'/sitemap.xml')->getContent())
        ->not->toContain('/spmb');
});
