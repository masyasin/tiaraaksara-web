<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Domain\Access\Support\LoginLockout;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Exposed;

final class Login extends BaseLogin
{
    /**
     * Tolak percobaan sebelum kredensial diperiksa bila akun sedang dikunci.
     * Pesan tetap seragam dan tidak membedakan email terdaftar/tidak.
     */
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $email = $this->submittedEmail();

        if ($email !== '' && LoginLockout::isLocked($email)) {
            $this->getRateLimitedNotification(new TooManyRequestsException(
                self::class,
                'authenticate',
                request()->ip(),
                LoginLockout::secondsRemaining($email),
            ))?->send();

            return null;
        }

        return parent::authenticate();
    }

    private function submittedEmail(): string
    {
        $email = $this->data['email'] ?? null;

        return is_string($email) ? trim($email) : '';
    }
}
