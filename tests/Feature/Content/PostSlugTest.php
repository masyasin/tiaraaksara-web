<?php

declare(strict_types=1);

use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * BR-011: slug dari judul (huruf kecil, `-`, tanpa diakritik), maks 160;
 * bentrok → akhiran -2, -3; slug terbit yang diubah membuat redirect 301.
 * BR-008: path redirect dinormalkan, tanpa rantai.
 */
it('membuat slug dari judul tanpa diakritik dan simbol', function (): void {
    $post = Post::factory()->create(['title' => 'Penerimaan Murid Baru — SDIT Tiara Aksara 2026/2027!']);

    expect($post->slug)->toBe('penerimaan-murid-baru-sdit-tiara-aksara-2026-2027');
});

it('mengubah huruf beraksen menjadi ASCII', function (): void {
    $post = Post::factory()->create(['title' => 'Kegiatan Ramadhān di Éducation Center']);

    expect($post->slug)->toBe('kegiatan-ramadhan-di-education-center');
});

it('membatasi slug maksimal 160 karakter tanpa tanda hubung di ujung', function (): void {
    $title = trim(str_repeat('kegiatan ', 20));

    $post = Post::factory()->create(['title' => $title]);

    expect(strlen($post->slug))->toBeLessThanOrEqual(160)
        ->and($post->slug)->not->toEndWith('-');
});

it('memberi akhiran angka bila slug bentrok', function (): void {
    $first = Post::factory()->create(['title' => 'Berita Sama']);
    $second = Post::factory()->create(['title' => 'Berita Sama']);
    $third = Post::factory()->create(['title' => 'Berita Sama']);

    expect($first->slug)->toBe('berita-sama')
        ->and($second->slug)->toBe('berita-sama-2')
        ->and($third->slug)->toBe('berita-sama-3');
});

it('menganggap berita terhapus lunak tetap memakai slugnya', function (): void {
    $old = Post::factory()->create(['title' => 'Berita Lama']);
    $old->delete();

    $new = Post::factory()->create(['title' => 'Berita Lama']);

    expect($new->slug)->toBe('berita-lama-2');
});

it('tetap di bawah 160 karakter saat akhiran ditambahkan', function (): void {
    $title = trim(str_repeat('kegiatan ', 20));

    Post::factory()->create(['title' => $title]);
    $second = Post::factory()->create(['title' => $title]);

    expect(strlen($second->slug))->toBeLessThanOrEqual(160)
        ->and($second->slug)->toEndWith('-2');
});

it('memakai slug cadangan bila judul tidak menghasilkan huruf atau angka', function (): void {
    $post = Post::factory()->create(['title' => '!!! ???']);

    expect($post->slug)->toBe('berita');
});

it('tidak mengubah slug saat judul berubah', function (): void {
    $post = Post::factory()->create(['title' => 'Judul Awal']);

    $post->update(['title' => 'Judul Baru']);

    expect($post->refresh()->slug)->toBe('judul-awal');
});

it('mengisi public_id ULID yang unik', function (): void {
    $a = Post::factory()->create();
    $b = Post::factory()->create();

    expect($a->public_id)->toHaveLength(26)
        ->and($a->public_id)->not->toBe($b->public_id)
        ->and($a->getRouteKey())->toBe($a->public_id);
});

it('membuat redirect 301 saat slug berita terbit diubah', function (): void {
    $post = Post::factory()->published()->create(['title' => 'Berita Terbit']);

    $post->update(['slug' => 'berita-terbit-baru']);

    $redirect = Redirect::query()->first();

    expect(Redirect::query()->count())->toBe(1)
        ->and($redirect?->from_host)->toBe((string) config('tiara.domain'))
        ->and($redirect?->from_path)->toBe('/berita/berita-terbit/')
        ->and($redirect?->to_url)->toBe('/berita/berita-terbit-baru')
        ->and($redirect?->status_code)->toBe(301);
});

it('tidak membuat redirect bila slug draf diubah', function (): void {
    $post = Post::factory()->create(['title' => 'Masih Draf']);

    $post->update(['slug' => 'masih-draf-baru']);

    expect(Redirect::query()->count())->toBe(0);
});

it('tidak membuat redirect bila slug tidak berubah', function (): void {
    $post = Post::factory()->published()->create(['title' => 'Slug Tetap']);

    $post->update(['excerpt' => 'Ringkasan baru yang berbeda.']);

    expect(Redirect::query()->count())->toBe(0);
});

it('meratakan rantai redirect saat slug diubah berulang', function (): void {
    $post = Post::factory()->published()->create(['title' => 'Satu']);

    $post->update(['slug' => 'dua']);
    $post->update(['slug' => 'tiga']);

    $targets = Redirect::query()->orderBy('from_path')->pluck('to_url', 'from_path')->all();

    expect($targets)->toBe([
        '/berita/dua/' => '/berita/tiga',
        '/berita/satu/' => '/berita/tiga',
    ]);
});

it('menghapus redirect yang membentuk siklus saat slug dikembalikan', function (): void {
    $post = Post::factory()->published()->create(['title' => 'Asal']);

    $post->update(['slug' => 'pindah']);
    $post->update(['slug' => 'asal']);

    $targets = Redirect::query()->pluck('to_url', 'from_path')->all();

    expect($targets)->toBe(['/berita/pindah/' => '/berita/asal']);
});
