<?php

declare(strict_types=1);

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Menyamarkan kredensial di konteks dan pesan log (09 §4 SEC-016).
 *
 * Kunci sensitif dicocokkan longgar (mengandung "password", "token",
 * "secret", dst.) kecuali `code`: hanya kunci persis `code`/`otp`/`recovery_code`
 * yang disamarkan agar `status_code` dan `error_code` tetap terbaca.
 */
final class RedactSecrets implements ProcessorInterface
{
    public const REDACTED = '[REDACTED]';

    private const SENSITIVE_KEYS = [
        '_token',
        'access_token',
        'api_key',
        'apikey',
        'authorization',
        'code',
        'cookie',
        'current_password',
        'client_secret',
        'mfa_secret',
        'new_password',
        'otp',
        'password',
        'password_confirmation',
        'recovery_code',
        'recovery_codes',
        'refresh_token',
        'secret',
        'set_cookie',
        'token',
        'totp',
        'totp_secret',
    ];

    private const SENSITIVE_FRAGMENTS = [
        'apikey',
        'api_key',
        'authorization',
        'cookie',
        'password',
        'secret',
        'token',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        $message = preg_replace(
            '/((?:password|passwd|token|secret|api[_-]?key|authorization|cookie|otp)\s*[=:]\s*)([^\s,;&]+)/i',
            '$1'.self::REDACTED,
            $record->message,
        ) ?? $record->message;

        return $record->with(
            message: $message,
            context: $this->redact($record->context),
            extra: $this->redact($record->extra),
        );
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $data[$key] = self::REDACTED;

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }

    private function isSensitive(string $key): bool
    {
        $normalized = strtolower($key);

        if (in_array($normalized, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        foreach (self::SENSITIVE_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
