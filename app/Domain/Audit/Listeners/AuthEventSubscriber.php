<?php

declare(strict_types=1);

namespace App\Domain\Audit\Listeners;

use App\Domain\Audit\Services\Audit;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

/**
 * Mencatat event autentikasi & MFA ke audit (09 §6, SEC-013).
 *
 * Password, secret TOTP, dan kode pemulihan tidak pernah masuk `after_data`
 * (dibersihkan lagi oleh Audit). Email pada login gagal disimpan sebagai
 * hash agar tidak menjadi data pribadi mentah.
 */
final class AuthEventSubscriber
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Logout::class => 'handleLogout',
            PasswordReset::class => 'handlePasswordReset',
        ];
    }

    public function handleLogin(Login $event): void
    {
        $this->audit->record(
            action: 'auth.login',
            actorId: $event->user instanceof User ? (int) $event->user->getKey() : null,
            entityType: 'user',
            entityId: $event->user instanceof User ? (int) $event->user->getKey() : null,
            after: ['guard' => $event->guard, 'remember' => $event->remember],
        );
    }

    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->audit->record(
            action: 'auth.login_failed',
            entityType: 'user',
            after: [
                'guard' => $event->guard,
                'email_hash' => is_string($email) && $email !== ''
                    ? $this->audit->hashIdentity($email)
                    : null,
            ],
        );
    }

    public function handleLogout(Logout $event): void
    {
        $this->audit->record(
            action: 'auth.logout',
            actorId: $event->user instanceof User ? (int) $event->user->getKey() : null,
            entityType: 'user',
            entityId: $event->user instanceof User ? (int) $event->user->getKey() : null,
            after: ['guard' => $event->guard],
        );
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->audit->record(
            action: 'auth.password_reset',
            actorId: $event->user instanceof User ? (int) $event->user->getKey() : null,
            entityType: 'user',
            entityId: $event->user instanceof User ? (int) $event->user->getKey() : null,
        );
    }

    /**
     * Perubahan password dan status MFA terdeteksi dari perubahan kolom
     * (Filament tidak mengirim event MFA tersendiri pada versi 5.12).
     */
    public function handleUserUpdated(User $user): void
    {
        $userId = (int) $user->getKey();

        if ($user->wasChanged('password')) {
            $this->audit->record(
                action: 'auth.password_changed',
                actorId: $userId,
                entityType: 'user',
                entityId: $userId,
            );
        }

        if (! $user->wasChanged('app_authentication_secret')) {
            return;
        }

        $before = $user->getOriginal('app_authentication_secret');
        $after = $user->getAttribute('app_authentication_secret');

        $action = match (true) {
            is_string($before) && $after === null => 'auth.mfa_disabled',
            $before === null && is_string($after) => 'auth.mfa_enabled',
            default => 'auth.mfa_reset',
        };

        $this->audit->record(
            action: $action,
            actorId: $userId,
            entityType: 'user',
            entityId: $userId,
        );
    }
}
