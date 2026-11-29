<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Domain\Access\Support\LoginLockout;
use App\Domain\Audit\Services\Audit;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\Cache;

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
            $this->recordRateLimited($email);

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

    /**
     * SEC-022: `security.rate_limited` dicatat agregat per jam per akun,
     * bukan satu baris untuk tiap percobaan.
     */
    private function recordRateLimited(string $email): void
    {
        $audit = app(Audit::class);
        $bucket = 'audit:rate_limited:'.$audit->hashIdentity($email);

        if (! Cache::add($bucket, true, 3600)) {
            return;
        }

        $audit->record(
            action: 'security.rate_limited',
            entityType: 'user',
            after: ['email_hash' => $audit->hashIdentity($email), 'reason' => 'login_lockout'],
        );
    }

    private function submittedEmail(): string
    {
        $email = $this->data['email'] ?? null;

        return is_string($email) ? trim($email) : '';
    }
}
