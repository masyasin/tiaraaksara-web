<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->disableVite();
});

it('menolak pengguna suspended dan memutus sesinya', function (): void {
    $user = User::factory()->create([
        'status' => 'suspended',
        'must_change_password' => false,
    ]);

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();

    /** @var TestCase $this */
    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(Filament::getLoginUrl());

    /** @var TestCase $this */
    $this->assertGuest();
});

it('mengarahkan pengguna baru ke profil untuk mengganti password', function (): void {
    $user = User::factory()->create(['must_change_password' => true]);

    /** @var TestCase $this */
    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(Filament::getPanel('admin')->getProfileUrl());
});
