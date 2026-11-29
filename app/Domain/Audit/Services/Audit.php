<?php

declare(strict_types=1);

namespace App\Domain\Audit\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Notifications\SecurityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Pencatat audit (SEC-013, SEC-022, 09 §6).
 *
 * Setiap event menulis satu baris `audit_logs` (append-only) dan satu baris
 * pada kanal log `security` (disimpan 90 hari). Data sensitif dibuang
 * sebelum disimpan; IP hanya disimpan sebagai HMAC-SHA256 dengan
 * `AUDIT_HASH_KEY`. Event yang tercantum di ALERT_ACTIONS memicu email
 * peringatan (SEC-022); kegagalan SMTP tidak menggagalkan permintaan.
 */
final class Audit
{
    /**
     * Event yang wajib memicu email peringatan (09 §4 SEC-022).
     *
     * @var list<string>
     */
    public const ALERT_ACTIONS = [
        'auth.mfa_reset',
        'user.roles_changed',
        'user.scope_changed',
        'system.integrity_alert',
        'system.backup_failed',
        'security.spmb_url_rejected',
    ];

    /**
     * Kunci konteks yang tidak boleh tersimpan di audit (SEC-013, SEC-016).
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'app_authentication_secret',
        'app_authentication_recovery_codes',
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'remember_token',
        'secret',
        'token',
        'recovery_code',
        'recovery_codes',
    ];

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        string $action,
        ?int $actorId = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?int $unitId = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditLog {
        $request = request();
        // Perintah konsol tetap punya objek Request kosong; hanya permintaan
        // HTTP sungguhan yang punya REQUEST_METHOD (09 §6).
        $hasRequest = $request instanceof Request && $request->server->has('REQUEST_METHOD');

        $context = [
            'action' => $action,
            'actor_id' => $actorId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'unit_id' => $unitId,
        ];

        $log = AuditLog::query()->create([
            ...$context,
            'before_data' => $before === null ? null : $this->scrub($before),
            'after_data' => $after === null ? null : $this->scrub($after),
            'request_id' => $hasRequest ? $this->requestId($request) : null,
            'ip_hash' => $hasRequest && is_string($request->ip()) ? $this->hashIp($request->ip()) : null,
            'user_agent' => $hasRequest ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);

        Log::channel('security')->info($action, $context);

        if (in_array($action, self::ALERT_ACTIONS, true)) {
            $this->alert($action, $context);
        }

        return $log;
    }

    /**
     * Hash IP dengan `AUDIT_HASH_KEY` (04 §5.1). Tanpa kunci eksplisit,
     * dipakai `APP_KEY` yang sudah dirotasi host, agar IP tetap tidak
     * pernah tersimpan mentah.
     */
    public function hashIp(string $ip): string
    {
        $key = (string) config('tiara.audit.hash_key');

        if ($key === '') {
            $key = (string) config('app.key').'|audit';
        }

        return hash_hmac('sha256', $ip, $key);
    }

    /**
     * Hash identitas yang tidak boleh disimpan mentah (mis. email pada
     * percobaan login gagal), memakai kunci yang sama dengan IP.
     */
    public function hashIdentity(string $value): string
    {
        return $this->hashIp(mb_strtolower(trim($value)));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function alert(string $action, array $context): void
    {
        $email = config('tiara.security.alert_email');

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            Notification::route('mail', $email)->notify(new SecurityAlert($action, $context));
        } catch (Throwable $exception) {
            // Q-07: SMTP belum final; audit tetap tercatat meski email gagal.
            Log::error('Peringatan keamanan gagal dikirim.', [
                'action' => $action,
                'exception' => $exception::class,
            ]);
        }
    }

    private function requestId(Request $request): ?string
    {
        $requestId = $request->attributes->get('request_id');

        return is_string($requestId) ? $requestId : null;
    }

    /**
     * Membuang rekursif kunci sensitif dan memotong nilai yang terlalu
     * panjang agar kolom JSON tetap wajar.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function scrub(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, self::SENSITIVE_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $clean[$key] = $this->scrub($value);

                continue;
            }

            if (is_string($value) && mb_strlen($value) > 1000) {
                $clean[$key] = mb_substr($value, 0, 1000).'…';

                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
