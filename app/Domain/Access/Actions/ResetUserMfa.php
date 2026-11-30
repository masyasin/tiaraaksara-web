<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Audit\Services\Audit;
use App\Models\User;
use App\Notifications\MfaReset;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Reset MFA pengguna lain (06 §7.5): super_admin saja, tercatat audit,
 * pengguna menerima email. Konfirmasi password ulang ditegakkan di UI
 * (`Filament\Actions\Action::requiresCredentialConfirmation()`), bukan di
 * sini — Action domain ini dipanggil setelah konfirmasi itu lolos.
 *
 * Audit `auth.mfa_reset` dicatat eksplisit di sini (bukan diandalkan dari
 * `AuthEventSubscriber::handleUserUpdated()`, yang mengategorikan
 * secret→null sebagai `auth.mfa_disabled` dan selalu memakai id baris yang
 * disimpan sebagai pelaku — salah untuk kasus admin mereset akun lain).
 */
final class ResetUserMfa
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $actor, User $target): void
    {
        if (! $actor->can('resetMultiFactorAuthentication', $target)) {
            throw new AuthorizationException('Hanya Super Admin yang dapat mereset MFA pengguna lain (06 §7.5).');
        }

        DB::transaction(function () use ($target): void {
            $target->saveAppAuthenticationSecret(null);
            $target->saveAppAuthenticationRecoveryCodes(null);
            $target->toggleEmailAuthentication(false);
        });

        $this->audit->record(
            action: 'auth.mfa_reset',
            actorId: (int) $actor->getKey(),
            entityType: 'user',
            entityId: (int) $target->getKey(),
        );

        $target->notify(new MfaReset);
    }
}
