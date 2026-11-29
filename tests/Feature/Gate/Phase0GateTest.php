<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Exit gate Fase 0 (T-010), kriteria 10 §3:
 * - CI hijau (dijalankan terpisah: Pint, Larastan, Pest, npm),
 * - login + MFA di panel,
 * - `PanelCoverageTest` & `MatrixTest` hijau (suite `tests/Authorization`),
 * - header keamanan terpasang di seluruh host.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

function gateHost(string $subdomain = ''): string
{
    $domain = (string) config('tiara.domain');

    return $subdomain === '' ? $domain : $subdomain.'.'.$domain;
}

it('menyajikan halaman login panel dengan kop panel dan warna yayasan', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.gateHost('admin').'/login');

    $response->assertOk();

    // Nama panel tampil pada halaman login (AdminPanelProvider::brandName).
    $response->assertSee('Tiara Aksara', false);
    // Warna yayasan #0D3A2D dipakai panel lewat Color::hex (07 §2.3).
    $response->assertSee('--primary-600', false);
});

it('mengarahkan tamu ke login panel saat membuka dashboard', function (): void {
    /** @var TestCase $this */
    $this->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(Filament::getLoginUrl());
});

it('memaksa pengguna tanpa MFA menyiapkan MFA sebelum dashboard', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
});

it('membuka dashboard setelah login + MFA untuk keempat role', function (string $role): void {
    $user = User::factory()->create(['must_change_password' => false, 'all_units' => true]);
    $user->assignRole($role);
    $user->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());

    /** @var TestCase $this */
    $this->actingAs($user->fresh())
        ->get(route('filament.admin.pages.dashboard'))
        ->assertOk();
})->with([
    'super_admin' => Role::SuperAdmin->value,
    'admin_yayasan' => Role::AdminYayasan->value,
    'admin_unit' => Role::AdminUnit->value,
    'editor_konten' => Role::EditorKonten->value,
]);

it('menolak pengguna aktif tanpa role ke dashboard', function (): void {
    $user = User::factory()->create(['must_change_password' => false, 'all_units' => true]);
    $user->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());

    /** @var TestCase $this */
    $this->actingAs($user->fresh())
        ->get(route('filament.admin.pages.dashboard'))
        ->assertForbidden();
});

it('memasang header keamanan dasar di seluruh host (portal, 6 unit, admin)', function (string $subdomain): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.gateHost($subdomain).'/');

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    expect($response->headers->get('X-Frame-Options'))->toBe('DENY');
    expect($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');
    expect((string) $response->headers->get('X-Request-Id'))->not->toBeEmpty();

    $csp = (string) $response->headers->get('Content-Security-Policy');

    expect($csp)->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain('report-uri /csp-report');
})->with(['', 'tkq', 'tkit', 'sdit', 'smpit', 'smkit', 'pesantren', 'admin']);
