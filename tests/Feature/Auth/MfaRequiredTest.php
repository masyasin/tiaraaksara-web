<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

it('memaksa pengguna tanpa MFA menyiapkan MFA sebelum dashboard', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);

    /** @var TestCase $this */
    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
});

it('mengizinkan dashboard setelah TOTP aktif', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::EditorKonten->value);
    $user->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());

    /** @var TestCase $this */
    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertOk();
});

it('memakai kode pemulihan tepat satu kali', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $provider = app(AppAuthentication::class);

    $user->saveAppAuthenticationSecret($provider->generateSecret());

    $codes = $provider->generateRecoveryCodes();
    $provider->saveRecoveryCodes($user, $codes);

    expect($provider->verifyRecoveryCode($codes[0], $user->fresh()))->toBeTrue()
        ->and($provider->verifyRecoveryCode($codes[0], $user->fresh()))->toBeFalse()
        ->and($user->fresh()->getAppAuthenticationRecoveryCodes())->toHaveCount(7);
});
