<?php

declare(strict_types=1);

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('memakai provider avatar lokal pada panel admin', function (): void {
    expect(Filament::getPanel('admin')->getDefaultAvatarProvider())
        ->toBe(InitialsAvatarProvider::class);
});

it('membuat avatar sebagai data URI tanpa permintaan ke host luar', function (): void {
    $user = User::factory()->make(['name' => 'Budi Santoso']);

    $url = Filament::getUserAvatarUrl($user);

    expect($url)->toStartWith('data:image/svg+xml,')
        ->and($url)->not->toContain('ui-avatars.com')
        ->and($url)->not->toContain('http://')
        ->and($url)->not->toContain('https://');

    $svg = rawurldecode($url);

    expect($svg)->toContain('>BS<')
        ->and($svg)->toContain('fill="#0D3A2D"');
});

it('merender avatar lokal di halaman panel tanpa host luar', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);

    /** @var TestCase $this */
    $this->disableVite();

    $response = $this->actingAs($user)
        ->get(route('filament.admin.auth.multi-factor-authentication.set-up-required'))
        ->assertOk()
        ->assertDontSee('ui-avatars.com');

    expect($response->getContent())->toContain('data:image/svg+xml');
});
