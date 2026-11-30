<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\Redirect;
use App\Domain\Content\Models\SiteSetting;

/**
 * Validasi tujuan redirect (BR-008, SEC-012): path internal (`/…`) atau
 * `https://` dengan host `*.TIARA_DOMAIN` atau `spmb.allowed_hosts`; rantai
 * (tujuan = `from_path` redirect lain) ditolak. Dipakai sebagai sumber
 * kebenaran oleh `RedirectResource` (Action, bukan hanya validasi form).
 */
final class RedirectDestinationValidator
{
    /**
     * @return string|null Pesan galat, atau `null` bila tujuan valid.
     */
    public function validate(string $fromHost, string $toUrl): ?string
    {
        $toUrl = trim($toUrl);

        if (preg_match('/[\x00-\x1F]/', $toUrl) === 1 || str_contains($toUrl, '\\')) {
            return 'Tujuan tidak boleh memuat karakter kendali atau garis miring terbalik (BR-008).';
        }

        // "//host/path" diawali "/" tetapi browser memperlakukannya sebagai
        // URL protocol-relative ke host lain — bukan path internal
        // (penyamaran allowlist, bukan tebakan: temuan review keamanan).
        if (str_starts_with($toUrl, '/') && ! str_starts_with($toUrl, '//')) {
            return $this->checkChain($fromHost, $toUrl);
        }

        if (! str_starts_with($toUrl, 'https://')) {
            return 'Tujuan harus path internal (diawali "/", bukan "//") atau URL https (BR-008).';
        }

        if (parse_url($toUrl, PHP_URL_USER) !== null) {
            return 'Tujuan tidak boleh memuat info pengguna (user@host) pada URL (SEC-012).';
        }

        $host = parse_url($toUrl, PHP_URL_HOST);

        if (! is_string($host) || $host === '' || ! $this->isAllowedHost($host)) {
            return 'Host tujuan harus '.(string) config('tiara.domain').', subdomainnya, atau host di allowlist SPMB (SEC-012).';
        }

        $path = parse_url($toUrl, PHP_URL_PATH);

        return $this->checkChain($host, is_string($path) && $path !== '' ? $path : '/');
    }

    private function isAllowedHost(string $host): bool
    {
        $domain = (string) config('tiara.domain');

        if ($host === $domain || str_ends_with($host, '.'.$domain)) {
            return true;
        }

        $allowed = SiteSetting::get(SiteSetting::SPMB_ALLOWED_HOSTS, config('tiara.spmb.allowed_hosts'));

        return is_array($allowed) && in_array($host, $allowed, true);
    }

    /**
     * Rantai: tujuan yang sama persis dengan `from_path` redirect lain pada
     * host itu, saat diikuti, akan memicu redirect kedua (BR-008).
     */
    private function checkChain(string $host, string $path): ?string
    {
        $isChain = Redirect::query()
            ->where('from_host', $host)
            ->where('from_path', Redirect::normalizePath($path))
            ->exists();

        return $isChain
            ? 'Tujuan ini sudah menjadi asal redirect lain — akan membentuk rantai (BR-008).'
            : null;
    }
}
