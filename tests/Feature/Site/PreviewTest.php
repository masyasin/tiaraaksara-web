<?php

declare(strict_types=1);

use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Services\PreviewTokenService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

function previewSiteRevision(): ContentRevision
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

it('menyajikan halaman pratinjau dengan token valid, noindex, dan tanpa cache', function (): void {
    /** @var TestCase $this */
    $this->disableVite();

    $token = app(PreviewTokenService::class)->issue(previewSiteRevision());

    $response = $this->get('http://'.(string) config('tiara.domain').'/pratinjau/'.$token);

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex')
        ->assertSee('id="site-root"', escape: false);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('menolak token acak yang tidak pernah diterbitkan dengan 404', function (): void {
    /** @var TestCase $this */
    $this->disableVite();

    $response = $this->get('http://'.(string) config('tiara.domain').'/pratinjau/token-tidak-pernah-ada');

    $response->assertNotFound();
});

it('menolak token setelah 31 menit dengan 404', function (): void {
    /** @var TestCase $this */
    $this->disableVite();

    Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));
    $token = app(PreviewTokenService::class)->issue(previewSiteRevision());

    Carbon::setTestNow(Carbon::parse('2026-12-01 10:31:00'));

    $response = $this->get('http://'.(string) config('tiara.domain').'/pratinjau/'.$token);

    $response->assertNotFound();
});

it('mengalihkan tautan pratinjau di subdomain jenjang lama, dan tautannya tetap berlaku', function (): void {
    /** @var TestCase $this */
    $this->disableVite();

    $domain = (string) config('tiara.domain');
    $token = app(PreviewTokenService::class)->issue(previewSiteRevision());

    $this->get('http://sdit.'.$domain.'/pratinjau/'.$token)
        ->assertStatus(301)
        ->assertRedirect('http://'.$domain.'/pratinjau/'.$token);

    $this->get('http://'.$domain.'/pratinjau/'.$token)->assertOk();
});
