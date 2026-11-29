<?php

declare(strict_types=1);

namespace App\Domain\Access\Support;

use App\Models\User;
use App\Notifications\LoginLocked;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Kunci akun 15 menit setelah 10 login gagal dalam 1 jam (09 §3, SEC-006).
 * Rate limiter Filament 5/menit tetap berjalan terpisah.
 */
final class LoginLockout
{
    public const MAX_ATTEMPTS = 10;

    public const WINDOW_SECONDS = 3600;

    public const LOCK_SECONDS = 900;

    public static function isLocked(string $email): bool
    {
        return Cache::has(self::lockKey($email));
    }

    /**
     * Sisa detik kunci; 0 bila tidak terkunci.
     */
    public static function secondsRemaining(string $email): int
    {
        $expiresAt = Cache::get(self::lockKey($email));

        if (! is_int($expiresAt)) {
            return 0;
        }

        return max(0, $expiresAt - now()->getTimestamp());
    }

    public static function recordFailure(string $email): void
    {
        $key = self::attemptKey($email);

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        if (RateLimiter::attempts($key) < self::MAX_ATTEMPTS) {
            return;
        }

        RateLimiter::clear($key);

        Cache::put(
            self::lockKey($email),
            now()->addSeconds(self::LOCK_SECONDS)->getTimestamp(),
            self::LOCK_SECONDS,
        );

        self::alert($email);
    }

    public static function clear(string $email): void
    {
        RateLimiter::clear(self::attemptKey($email));
        Cache::forget(self::lockKey($email));
        Cache::forget(self::alertKey($email));
    }

    private static function alert(string $email): void
    {
        if (! Cache::add(self::alertKey($email), true, self::LOCK_SECONDS)) {
            return;
        }

        $user = User::query()->where('email', Str::lower(trim($email)))->first();

        if (! $user instanceof User) {
            return;
        }

        try {
            $user->notify(new LoginLocked);
        } catch (Throwable $exception) {
            // SMTP bisa belum tersedia (Q-07); jangan gagalkan permintaan login.
            Log::error('Alert kunci login gagal dikirim.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }

    private static function attemptKey(string $email): string
    {
        return 'auth:login:failures:'.hash('sha256', self::normalize($email));
    }

    private static function lockKey(string $email): string
    {
        return 'auth:login:locked:'.hash('sha256', self::normalize($email));
    }

    private static function alertKey(string $email): string
    {
        return 'auth:login:alerted:'.hash('sha256', self::normalize($email));
    }

    private static function normalize(string $email): string
    {
        return Str::lower(trim($email));
    }
}
