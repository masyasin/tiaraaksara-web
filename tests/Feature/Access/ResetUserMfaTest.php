<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ResetUserMfa;
use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use App\Notifications\MfaReset;
use Database\Seeders\AccessSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

it('super_admin mereset MFA pengguna lain, mencatat audit, dan mengirim email (06 §7.5)', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $target = User::factory()->create(['must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);
    $target->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());
    $target->saveAppAuthenticationRecoveryCodes(['kode-1']);
    $target->toggleEmailAuthentication(true);

    app(ResetUserMfa::class)->handle($superAdmin, $target);

    $target->refresh();

    expect($target->getAppAuthenticationSecret())->toBeNull()
        ->and($target->getAppAuthenticationRecoveryCodes())->toBeNull()
        ->and($target->hasEmailAuthentication())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'auth.mfa_reset')->where('actor_id', $superAdmin->getKey())->where('entity_id', $target->getKey())->exists())->toBeTrue();

    Notification::assertSentTo($target, MfaReset::class);
});

it('admin_yayasan tidak dapat mereset MFA (06 §7.5: super_admin saja)', function (): void {
    $yayasan = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $yayasan->assignRole(Role::AdminYayasan->value);

    $target = User::factory()->create(['must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);

    expect(fn () => app(ResetUserMfa::class)->handle($yayasan, $target))
        ->toThrow(AuthorizationException::class);
});

it('super_admin tidak dapat mereset MFA dirinya sendiri', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    expect(fn () => app(ResetUserMfa::class)->handle($superAdmin, $superAdmin))
        ->toThrow(AuthorizationException::class);
});
