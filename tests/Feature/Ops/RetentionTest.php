<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    config([
        'tiara.security.alert_email' => null,
        'backup.backup.destination.disks' => ['local'],
        'backup.backup.password' => 'sandi-arsip-khusus-uji',
    ]);
});

function oldAudit(string $age, string $action = 'content.saved'): int
{
    return (int) DB::table('audit_logs')->insertGetId([
        'action' => $action,
        'created_at' => now()->sub($age),
    ]);
}

function revision(string $status, string $age, int $entityId = 1): int
{
    return (int) DB::table('content_revisions')->insertGetId([
        'revisable_type' => 'post',
        'revisable_id' => $entityId,
        'action' => 'update',
        'status' => $status,
        'snapshot' => json_encode(['attributes' => [], 'pivots' => [], 'media' => []]),
        'submitted_by' => User::factory()->create()->getKey(),
        'created_at' => now()->sub($age),
        'updated_at' => now()->sub($age),
    ]);
}

function click(string $age): void
{
    DB::table('spmb_clicks')->insert([
        'day' => now()->sub($age)->toDateString(),
        'unit_slug' => 'sdit',
        'source' => 'hero',
        'utm_source' => '',
        'clicks' => 3,
    ]);
}

function pendingMedia(Post $post, string $age): Media
{
    $media = $post->addMedia(UploadedFile::fake()->image('a.jpg', 40, 40))
        ->toMediaCollection(MediaCollection::PENDING);

    DB::table('media')->where('id', $media->getKey())->update(['created_at' => now()->sub($age)]);

    return $media;
}

it('menghapus revisi ditolak dan digantikan yang lebih dari satu tahun (BR-013)', function (): void {
    revision('rejected', '13 months');
    revision('superseded', '13 months');
    $recent = revision('rejected', '11 months');
    $submitted = revision('submitted', '3 years');
    $approved = revision('approved', '3 years');

    /** @var TestCase $this */
    $this->artisan('tiara:retention')->assertSuccessful();

    expect(ContentRevision::query()->pluck('id')->sort()->values()->all())
        ->toBe([$recent, $submitted, $approved]);
});

it('menyisakan revisi disetujui terbaru sejumlah batas per entitas', function (): void {
    config(['tiara.revisions.keep_approved' => 2]);

    revision('approved', '4 days', 7);
    revision('approved', '3 days', 7);
    $second = revision('approved', '2 days', 7);
    $newest = revision('approved', '1 day', 7);
    $other = revision('approved', '9 days', 8);

    /** @var TestCase $this */
    $this->artisan('tiara:retention')->assertSuccessful();

    expect(ContentRevision::query()->orderBy('id')->pluck('id')->all())->toBe([$second, $newest, $other]);
});

it('menghapus agregat klik yang lebih dari tiga tahun', function (): void {
    click('37 months');
    click('35 months');

    /** @var TestCase $this */
    $this->artisan('tiara:retention')->assertSuccessful();

    expect(DB::table('spmb_clicks')->count())->toBe(1);
});

it('mengekspor audit lebih dari dua tahun dalam arsip terenkripsi, lalu menghapusnya', function (): void {
    $old = oldAudit('25 months', 'content.deleted');
    $recent = oldAudit('23 months');

    /** @var TestCase $this */
    $this->artisan('tiara:retention')->assertSuccessful();

    expect(AuditLog::query()->whereKey($old)->exists())->toBeFalse()
        ->and(AuditLog::query()->whereKey($recent)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'system.retention_run')->count())->toBe(1);

    $files = Storage::disk('local')->files('audit-archive');
    expect($files)->toHaveCount(1);

    $zip = new ZipArchive;
    expect($zip->open(Storage::disk('local')->path($files[0])))->toBeTrue()
        ->and(@$zip->getFromName('audit-logs.jsonl'))->toBeFalse();

    $zip->setPassword('sandi-arsip-khusus-uji');
    $rows = array_filter(explode("\n", (string) $zip->getFromName('audit-logs.jsonl')));
    $zip->close();

    expect($rows)->toHaveCount(1)
        ->and(json_decode($rows[0], true))->toMatchArray(['id' => $old, 'action' => 'content.deleted']);
});

it('tidak menghapus audit bila ekspor tidak bisa dibuat', function (array $override): void {
    config($override);
    $old = oldAudit('25 months');

    /** @var TestCase $this */
    $this->artisan('tiara:retention')->assertFailed();

    expect(AuditLog::query()->whereKey($old)->exists())->toBeTrue();
})->with([
    'tanpa kata sandi arsip' => [['backup.backup.password' => null]],
    'tanpa tujuan' => [['backup.backup.destination.disks' => []]],
    'tujuan tidak dikenal' => [['backup.backup.destination.disks' => ['disk-tidak-ada']]],
]);

it('menghapus foto pending yang tidak dipakai revisi aktif setelah 7 hari', function (): void {
    $plain = Post::factory()->create();
    $waiting = Post::factory()->create();

    $orphan = pendingMedia($plain, '8 days');
    $fresh = pendingMedia($plain, '6 days');
    $held = pendingMedia($waiting, '30 days');

    revision('submitted', '30 days', (int) $waiting->getKey());

    /** @var TestCase $this */
    $this->artisan('tiara:retention')->assertSuccessful();

    expect(Media::query()->orderBy('id')->pluck('id')->all())->toBe([$fresh->getKey(), $held->getKey()]);
    Storage::disk('public')->assertMissing($orphan->getPathRelativeToRoot());
});

it('mempertahankan foto pending yang disebut snapshot revisi aktif milik entitas lain', function (): void {
    $post = Post::factory()->create();
    $media = pendingMedia($post, '8 days');
    $id = revision('submitted', '1 day', 999);

    DB::table('content_revisions')->where('id', $id)->update([
        'snapshot' => json_encode(['media' => ['cover' => [$media->getKey()]]]),
    ]);

    /** @var TestCase $this */
    $this->artisan('tiara:retention')->assertSuccessful();

    expect(Media::query()->whereKey($media->getKey())->exists())->toBeTrue();
});

it('--dry-run melaporkan jumlah tanpa mengubah data apa pun', function (): void {
    oldAudit('25 months');
    revision('rejected', '13 months');
    click('37 months');
    pendingMedia(Post::factory()->create(), '8 days');

    $counts = fn (): array => [
        DB::table('audit_logs')->count(),
        DB::table('content_revisions')->count(),
        DB::table('spmb_clicks')->count(),
        DB::table('media')->count(),
    ];
    $before = $counts();

    /** @var TestCase $this */
    $this->artisan('tiara:retention', ['--dry-run' => true])
        ->expectsOutputToContain('tidak ada data yang diubah')
        ->assertSuccessful();

    expect($counts())->toBe($before)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});
