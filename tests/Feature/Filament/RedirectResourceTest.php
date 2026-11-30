<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Models\Redirect;
use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

it('membuat redirect baru lewat form dengan path dinormalkan', function (): void {
    $yayasan = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $yayasan->assignRole(Role::AdminYayasan->value);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(CreateRedirect::class)
        ->fillForm([
            'from_host' => 'tiara.test',
            'from_path' => 'Halaman-Lama/',
            'to_url' => '/berita/halaman-baru',
            'status_code' => 301,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $redirect = Redirect::query()->where('from_host', 'tiara.test')->firstOrFail();

    expect($redirect->from_path)->toBe('/halaman-lama/')
        ->and($redirect->status_code)->toBe(301)
        ->and($redirect->created_by)->toBe($yayasan->getKey());
});

it('menolak tujuan di luar allowlist dengan galat pada field tujuan', function (): void {
    $yayasan = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $yayasan->assignRole(Role::AdminYayasan->value);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(CreateRedirect::class)
        ->fillForm([
            'from_host' => 'tiara.test',
            'from_path' => '/halaman-lama',
            'to_url' => 'https://evil.example.com/phish',
            'status_code' => 301,
        ])
        ->call('create')
        ->assertHasFormErrors(['to_url']);

    expect(Redirect::query()->count())->toBe(0);
});

it('menolak rantai redirect saat diedit', function (): void {
    $yayasan = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $yayasan->assignRole(Role::AdminYayasan->value);

    Redirect::query()->create([
        'from_host' => 'tiara.test',
        'from_path' => '/lama/',
        'to_url' => '/baru',
        'status_code' => 301,
    ]);
    $target = Redirect::query()->create([
        'from_host' => 'tiara.test',
        'from_path' => '/lain/',
        'to_url' => '/sesuatu',
        'status_code' => 301,
    ]);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditRedirect::class, ['record' => $target->getKey()])
        ->fillForm(['to_url' => '/lama'])
        ->call('save')
        ->assertHasFormErrors(['to_url']);

    expect($target->refresh()->to_url)->toBe('/sesuatu');
});

it('editor konten tanpa redirect.manage tidak dapat mengakses RedirectResource', function (): void {
    $editor = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $editor->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($editor);

    expect($editor->can('viewAny', Redirect::class))->toBeFalse()
        ->and(RedirectResource::canViewAny())->toBeFalse();
});
