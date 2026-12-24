<?php

declare(strict_types=1);

use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Faq;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
});

/**
 * @return array<string, mixed>
 */
function pageDataFrom(string $html): array
{
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);

    expect($m)->toHaveCount(2);

    return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
}

it('menyajikan portal dengan konten terbit saja, menyembunyikan draf', function (): void {
    /** @var TestCase $this */
    ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'reason',
        'title' => 'Alasan terbit',
        'body' => 'Tampil di portal.',
        'status' => 'published',
        'sort_order' => 0,
    ]);

    ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'reason',
        'title' => 'Alasan draf',
        'body' => 'Tidak boleh tampil.',
        'status' => 'draft',
        'sort_order' => 1,
    ]);

    Faq::query()->create([
        'unit_id' => null,
        'question' => 'FAQ terbit',
        'answer' => 'Tampil.',
        'status' => 'published',
        'sort_order' => 0,
    ]);

    Faq::query()->create([
        'unit_id' => null,
        'question' => 'FAQ draf',
        'answer' => 'Tidak boleh tampil.',
        'status' => 'draft',
        'sort_order' => 1,
    ]);

    $response = $this->get('http://'.(string) config('tiara.domain').'/');

    $response->assertOk();

    $data = pageDataFrom($response->getContent());

    expect($data['site']['reasons'])->toHaveCount(1)
        ->and($data['site']['reasons'][0]['t'])->toBe('Alasan terbit')
        ->and($data['site']['faqs'])->toHaveCount(1)
        ->and($data['site']['faqs'][0]['q'])->toBe('FAQ terbit')
        ->and($data['units'])->toBeArray();
});

it('menyajikan halaman unit dengan FAQ unit terbit saja', function (): void {
    /** @var TestCase $this */
    $unit = Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    Faq::query()->create([
        'unit_id' => $unit->getKey(),
        'question' => 'FAQ unit terbit',
        'answer' => 'Tampil.',
        'status' => 'published',
        'sort_order' => 0,
    ]);

    Faq::query()->create([
        'unit_id' => $unit->getKey(),
        'question' => 'FAQ unit draf',
        'answer' => 'Tidak boleh tampil.',
        'status' => 'draft',
        'sort_order' => 1,
    ]);

    $response = $this->get('http://sdit.'.(string) config('tiara.domain').'/');

    $response->assertOk();

    $data = pageDataFrom($response->getContent());

    expect($data['units'])->toHaveCount(1)
        ->and($data['units'][0]['id'])->toBe('sdit')
        ->and($data['units'][0]['faq'])->toHaveCount(1)
        ->and($data['units'][0]['faq'][0]['q'])->toBe('FAQ unit terbit');
});

it('mengalihkan unit nonaktif ke portal 301 dengan path tetap (BR-007)', function (): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => false, 'sort_order' => 0]);

    $domain = (string) config('tiara.domain');
    $response = $this->get('http://sdit.'.$domain.'/?x=1');

    $response->assertStatus(301);
    expect($response->headers->get('Location'))->toBe('http://'.$domain.'/?x=1');
});

it('tidak menyertakan unit nonaktif di daftar units portal', function (): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);
    Unit::factory()->create(['slug' => 'smpit', 'is_active' => false, 'sort_order' => 1]);

    $response = $this->get('http://'.(string) config('tiara.domain').'/');

    $response->assertOk();

    $data = pageDataFrom($response->getContent());
    $ids = array_column($data['units'], 'id');

    expect($ids)->toContain('sdit')
        ->and($ids)->not->toContain('smpit');
});
