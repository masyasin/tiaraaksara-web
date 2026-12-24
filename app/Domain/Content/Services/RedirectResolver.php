<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\Redirect;
use Illuminate\Support\Facades\DB;

/**
 * Mencari redirect untuk satu host + path (BR-008). Tujuan divalidasi ulang
 * saat dibaca, bukan hanya saat disimpan: baris yang diubah di luar aplikasi,
 * atau host yang sudah dicabut dari allowlist, tidak diikuti (SEC-012).
 * Validator yang sama menolak rantai, sehingga putaran tidak mungkin terjadi.
 */
final class RedirectResolver
{
    public function __construct(private readonly RedirectDestinationValidator $validator) {}

    /**
     * @param  string  $path  Path permintaan apa adanya (masih ber-percent-encoding).
     * @return array{status: int, to: ?string}|null `to` null untuk 410.
     */
    public function resolve(string $host, string $path): ?array
    {
        // `from_path` bisa disimpan dalam bentuk ter-encode maupun tidak.
        $redirect = Redirect::query()
            ->where('from_host', $host)
            ->whereIn('from_path', [
                Redirect::normalizePath($path),
                Redirect::normalizePath(rawurldecode($path)),
            ])
            ->first();

        if ($redirect === null) {
            return null;
        }

        $status = (int) $redirect->getAttribute('status_code');
        $to = null;

        if (in_array($status, [301, 302], true)) {
            $to = trim((string) $redirect->getAttribute('to_url'));

            if ($this->validator->validate($host, (string) $redirect->getAttribute('to_url')) !== null) {
                return null;
            }
        } elseif ($status !== 410) {
            return null;
        }

        // Query builder polos: hit bukan perubahan data, `updated_at` tetap.
        DB::table('redirects')
            ->where('id', $redirect->getKey())
            ->increment('hits', 1, ['last_hit_at' => now()]);

        return ['status' => $status, 'to' => $to];
    }
}
