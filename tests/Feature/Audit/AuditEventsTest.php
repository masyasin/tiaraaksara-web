<?php

declare(strict_types=1);

use App\Domain\Access\Actions\AssignRoles;
use App\Domain\Access\Enums\Role;
use App\Domain\Access\Support\LoginLockout;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\Audit;
use App\Filament\Pages\Auth\Login;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Database\Seeders\AccessSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    config(['tiara.audit.hash_key' => 'kunci-audit-uji', 'tiara.security.alert_email' => null]);

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

it('mencatat login berhasil tanpa data kredensial', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate');

    $log = AuditLog::query()->where('action', 'auth.login')->firstOrFail();

    expect($log->actor_id)->toBe((int) $user->getKey())
        ->and($log->after_data)->not->toHaveKey('password')
        ->and($log->after_data)->not->toHaveKey('email');
});

it('mencatat login gagal dengan email ter-hash, bukan email mentah', function (): void {
    Livewire::test(Login::class)
        ->fillForm(['email' => 'tidak-ada@example.com', 'password' => 'salah-sekali'])
        ->call('authenticate')
        ->assertHasErrors(['data.email']);

    $log = AuditLog::query()->where('action', 'auth.login_failed')->firstOrFail();
    $rows = json_encode($log->after_data);

    expect($log->actor_id)->toBeNull()
        ->and($log->after_data['email_hash'] ?? null)->toBe(app(Audit::class)->hashIdentity('tidak-ada@example.com'))
        ->and($rows)->not->toContain('tidak-ada@example.com')
        ->and($rows)->not->toContain('salah-sekali');
});

it('mencatat logout dan reset password', function (): void {
    $user = User::factory()->create();

    event(new Logout('web', $user));
    event(new PasswordReset($user));

    expect(AuditLog::query()->where('action', 'auth.logout')->where('actor_id', $user->getKey())->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'auth.password_reset')->where('actor_id', $user->getKey())->exists())->toBeTrue();
});

it('mencatat perubahan password dan status MFA', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $provider = app(AppAuthentication::class);

    $user->saveAppAuthenticationSecret($provider->generateSecret());

    expect(AuditLog::query()->where('action', 'auth.mfa_enabled')->exists())->toBeTrue();

    $user->forceFill(['password' => 'PasswordBaru123!'])->save();

    expect(AuditLog::query()->where('action', 'auth.password_changed')->where('actor_id', $user->getKey())->exists())->toBeTrue();

    $user->forceFill(['app_authentication_secret' => null])->save();

    expect(AuditLog::query()->where('action', 'auth.mfa_disabled')->exists())->toBeTrue();
});

it('mencatat perubahan role dan mengirim peringatan keamanan', function (): void {
    Notification::fake();
    config(['tiara.security.alert_email' => 'keamanan@tiara.test']);

    $superAdmin = User::factory()->create(['all_units' => true]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $target = User::factory()->create();

    app(AssignRoles::class)->handle($superAdmin, $target, Role::AdminUnit, [(int) $unit->getKey()]);

    $log = AuditLog::query()->where('action', 'user.roles_changed')->firstOrFail();

    expect($log->actor_id)->toBe((int) $superAdmin->getKey())
        ->and($log->entity_id)->toBe((int) $target->getKey())
        ->and($log->after_data)->toMatchArray([
            'roles' => [Role::AdminUnit->value],
            'unit_ids' => [(int) $unit->getKey()],
            'all_units' => false,
        ]);

    Notification::assertSentOnDemand(SecurityAlert::class);
});

it('mencatat security.rate_limited sekali per jam', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);

    for ($attempt = 0; $attempt < LoginLockout::MAX_ATTEMPTS; $attempt++) {
        LoginLockout::recordFailure($user->email);
    }

    foreach ([1, 2] as $ignored) {
        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'salah'])
            ->call('authenticate');
    }

    expect(AuditLog::query()->where('action', 'security.rate_limited')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'security.rate_limited')->firstOrFail()->after_data)
        ->toMatchArray(['reason' => 'login_lockout']);
});
