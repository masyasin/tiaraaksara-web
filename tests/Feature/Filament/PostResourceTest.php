<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Post;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

/**
 * @return array{0: Unit, 1: Unit}
 */
function postTestUnits(): array
{
    return [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];
}

function postTestUser(Role $role, ?Unit $unit = null, bool $allUnits = false): User
{
    $user = User::factory()->create(['all_units' => $allUnits, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

it('mengajukan revisi berita tanpa mengubah konten dan mensanitasi isi', function (): void {
    [$sdit] = postTestUnits();

    $post = Post::factory()->forUnits($sdit)->create([
        'title' => 'Judul Asli',
        'body_html' => '<p>Isi asli.</p>',
    ]);

    $editor = postTestUser(Role::EditorKonten, $sdit);

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'title' => 'Judul Baru',
            'body_html' => '<p>Isi baru.</p><script>alert(1)</script><img src=x onerror=alert(1)>',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()
        ->forEntity('post', (int) $post->getKey())
        ->first();
    $snapshot = $revision?->snapshotData();

    expect($post->refresh()->title)->toBe('Judul Asli')
        ->and($post->body_html)->toBe('<p>Isi asli.</p>')
        ->and($revision)->not->toBeNull()
        ->and($revision?->status)->toBe(RevisionStatus::Submitted)
        ->and($snapshot['attributes']['title'] ?? null)->toBe('Judul Baru')
        ->and($snapshot['attributes']['body_html'] ?? null)->toBe('<p>Isi baru.</p><img src="x" />');
});

it('membersihkan body_html dari script dan handler saat disimpan langsung oleh penerbit', function (): void {
    [$sdit] = postTestUnits();

    $post = Post::factory()->forUnits($sdit)->create(['body_html' => '<p>Awal.</p>']);

    $yayasan = postTestUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'body_html' => '<p>Konten bersih.</p><script>alert(1)</script><img src=x onerror=alert(1)>',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->refresh()->body_html)->toBe('<p>Konten bersih.</p><img src="x" />');
});

it('mengizinkan admin unit melihat berita milik SDIT dan TKIT tapi tidak mengubahnya', function (): void {
    [$sdit, $tkit] = postTestUnits();

    $shared = Post::factory()->forUnits($sdit, $tkit)->create(['title' => 'Berita Bersama']);

    $adminSdit = postTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    expect($adminSdit->can('view', $shared))->toBeTrue()
        ->and($adminSdit->can('update', $shared))->toBeFalse()
        ->and(PostResource::canEdit($shared))->toBeFalse();
});

it('menolak berita terjadwal tanpa tanggal terbit', function (): void {
    [$sdit] = postTestUnits();

    $yayasan = postTestUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => 'Berita Terjadwal',
            'excerpt' => 'Ringkasan berita terjadwal.',
            'body_html' => '<p>Isi.</p>',
            'units' => [$sdit->getKey()],
            'status' => PostStatus::Scheduled->value,
            'published_at' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['published_at']);
});

it('menolak berita terjadwal dengan tanggal terbit di masa lalu', function (): void {
    [$sdit] = postTestUnits();

    $yayasan = postTestUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => 'Berita Terjadwal Lampau',
            'excerpt' => 'Ringkasan berita terjadwal lampau.',
            'body_html' => '<p>Isi.</p>',
            'units' => [$sdit->getKey()],
            'status' => PostStatus::Scheduled->value,
            'published_at' => Carbon::now()->subDay(),
        ])
        ->call('create')
        ->assertHasFormErrors(['published_at']);
});

it('membuat slug otomatis dan public_id ULID saat berita baru dibuat', function (): void {
    [$sdit] = postTestUnits();

    $yayasan = postTestUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(CreatePost::class)
        ->fillForm([
            'title' => 'Kegiatan Pesantren Kilat',
            'excerpt' => 'Ringkasan kegiatan pesantren kilat.',
            'body_html' => '<p>Isi.</p>',
            'units' => [$sdit->getKey()],
            'status' => PostStatus::Draft->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $post = Post::query()->where('title', 'Kegiatan Pesantren Kilat')->firstOrFail();

    expect($post->slug)->toBe('kegiatan-pesantren-kilat')
        ->and($post->public_id)->toHaveLength(26);
});

it('membatasi daftar berita pada unit scope pengguna', function (): void {
    [$sdit, $tkit] = postTestUnits();

    $sditPost = Post::factory()->forUnits($sdit)->create(['title' => 'Berita SDIT']);
    $tkitPost = Post::factory()->forUnits($tkit)->create(['title' => 'Berita TKIT']);
    $umumPost = Post::factory()->create(['title' => 'Berita Umum']);

    $editor = postTestUser(Role::EditorKonten, $sdit);

    /** @var TestCase $this */
    $this->actingAs($editor);

    $visibleIds = Post::query()->pluck('id')->all();

    expect($visibleIds)->toContain($sditPost->getKey())
        ->and($visibleIds)->not->toContain($tkitPost->getKey())
        ->and($visibleIds)->not->toContain($umumPost->getKey());
});
