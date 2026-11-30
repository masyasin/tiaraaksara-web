<?php

declare(strict_types=1);

use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Services\PreviewTokenService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

function previewRevision(): ContentRevision
{
    return ContentRevision::query()->create([
        'revisable_type' => 'faq',
        'revisable_id' => 1,
        'unit_id' => null,
        'action' => RevisionAction::Update,
        'status' => RevisionStatus::Submitted,
        'snapshot' => ['attributes' => [], 'pivots' => [], 'media' => []],
        'submitted_by' => User::factory()->create()->getKey(),
    ]);
}

it('menerbitkan token 32 byte dan menyimpan hash-nya, bukan token mentah, di cache', function (): void {
    $revision = previewRevision();

    $token = app(PreviewTokenService::class)->issue($revision);

    expect(strlen($token))->toBeGreaterThanOrEqual(32)
        ->and(cache()->get('preview:'.$token))->toBeNull()
        ->and(cache()->get('preview:'.hash('sha256', $token)))->toBe($revision->getKey());
});

it('menyelesaikan token yang valid menjadi revisi yang benar', function (): void {
    $revision = previewRevision();

    $token = app(PreviewTokenService::class)->issue($revision);
    $resolved = app(PreviewTokenService::class)->resolve($token);

    expect($resolved?->getKey())->toBe($revision->getKey());
});

it('menolak token acak yang tidak pernah diterbitkan', function (): void {
    expect(app(PreviewTokenService::class)->resolve('token-acak-tidak-valid'))->toBeNull();
});

it('menolak token setelah 31 menit (kedaluwarsa 30 menit)', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));

    $revision = previewRevision();
    $token = app(PreviewTokenService::class)->issue($revision);

    Carbon::setTestNow(Carbon::parse('2026-12-01 10:31:00'));

    expect(app(PreviewTokenService::class)->resolve($token))->toBeNull();
});

it('token masih berlaku pada menit ke-29', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));

    $revision = previewRevision();
    $token = app(PreviewTokenService::class)->issue($revision);

    Carbon::setTestNow(Carbon::parse('2026-12-01 10:29:00'));

    expect(app(PreviewTokenService::class)->resolve($token)?->getKey())->toBe($revision->getKey());
});

it('menghasilkan token berbeda untuk setiap pemanggilan issue', function (): void {
    $revision = previewRevision();
    $service = app(PreviewTokenService::class);

    expect($service->issue($revision))->not->toBe($service->issue($revision));
});
