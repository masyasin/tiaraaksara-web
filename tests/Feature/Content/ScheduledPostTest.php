<?php

declare(strict_types=1);

use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Services\PageCache;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

function wib(string $dateTime): Carbon
{
    return Carbon::parse($dateTime, 'Asia/Jakarta');
}

it('menerbitkan berita terjadwal 10.00 WIB saat scheduler 10.05 dan membuang cache', function (): void {
    Carbon::setTestNow(wib('2026-12-01 10:05:00'));

    $due = Post::factory()->scheduledAt(wib('2026-12-01 10:00:00'))->create();
    $before = app(PageCache::class)->version();

    /** @var TestCase $this */
    $this->artisan('tiara:publish-scheduled')->assertSuccessful();

    $due->refresh();

    expect($due->status)->toBe(PostStatus::Published)
        ->and($due->published_at?->equalTo(wib('2026-12-01 10:00:00')))->toBeTrue()
        ->and($due->lock_version)->toBe(2)
        ->and(app(PageCache::class)->version())->toBeGreaterThan($before);
});

it('membiarkan berita yang belum jatuh tempo', function (): void {
    Carbon::setTestNow(wib('2026-12-01 10:05:00'));

    $later = Post::factory()->scheduledAt(wib('2026-12-01 10:30:00'))->create();
    $before = app(PageCache::class)->version();

    /** @var TestCase $this */
    $this->artisan('tiara:publish-scheduled')->assertSuccessful();

    expect($later->refresh()->status)->toBe(PostStatus::Scheduled)
        ->and($later->lock_version)->toBe(1)
        ->and(app(PageCache::class)->version())->toBe($before);
});

it('tidak menyentuh draf, arsip, dan berita yang sudah terbit', function (): void {
    Carbon::setTestNow(wib('2026-12-01 10:05:00'));

    $draft = Post::factory()->create();
    $archived = Post::factory()->create([
        'status' => PostStatus::Archived->value,
        'published_at' => wib('2026-11-01 08:00:00'),
    ]);
    $published = Post::factory()->published(wib('2026-11-20 08:00:00'))->create();
    $before = app(PageCache::class)->version();

    /** @var TestCase $this */
    $this->artisan('tiara:publish-scheduled')->assertSuccessful();

    expect($draft->refresh()->status)->toBe(PostStatus::Draft)
        ->and($archived->refresh()->status)->toBe(PostStatus::Archived)
        ->and($published->refresh()->lock_version)->toBe(1)
        ->and(app(PageCache::class)->version())->toBe($before);
});

it('tidak menerbitkan berita terjadwal yang sudah dihapus', function (): void {
    Carbon::setTestNow(wib('2026-12-01 10:05:00'));

    $trashed = Post::factory()->scheduledAt(wib('2026-12-01 10:00:00'))->create();
    $trashed->delete();

    /** @var TestCase $this */
    $this->artisan('tiara:publish-scheduled')->assertSuccessful();

    expect(Post::withTrashed()->findOrFail($trashed->getKey())->status)->toBe(PostStatus::Scheduled);
});

it('aman dijalankan ulang tanpa menaikkan versi dua kali', function (): void {
    Carbon::setTestNow(wib('2026-12-01 10:05:00'));

    Post::factory()->scheduledAt(wib('2026-12-01 10:00:00'))->create();

    /** @var TestCase $this */
    $this->artisan('tiara:publish-scheduled')->assertSuccessful();
    $afterFirst = app(PageCache::class)->version();

    /** @var TestCase $this */
    $this->artisan('tiara:publish-scheduled')->assertSuccessful();

    expect(app(PageCache::class)->version())->toBe($afterFirst);
});

it('terdaftar di scheduler setiap 5 menit', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'tiara:publish-scheduled'));

    expect($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('*/5 * * * *')
        ->and($events->first()?->withoutOverlapping)->toBeTrue();
});
