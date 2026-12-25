<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan HTTP dua profil (09 §8): situs publik CSP ketat ber-nonce,
 * panel admin CSP untuk Livewire/Alpine. Q-11: Filament 5 belum berjalan di
 * mode CSP-safe Livewire 4, sehingga 'unsafe-eval' hanya dipasang di host admin.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = $this->nonce();

        Vite::useCspNonce($nonce);

        $response = $next($request);

        foreach ($this->headers($request, $nonce) as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function headers(Request $request, string $nonce): array
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'X-Frame-Options' => 'DENY',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        $enforce = (bool) config('tiara.security.csp.enforce', true);
        $name = $enforce ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';

        $headers[$name] = $this->policy($request, $nonce);

        return $headers;
    }

    private function policy(Request $request, string $nonce): string
    {
        $report = 'report-uri '.(string) config('tiara.security.csp.report_uri', '/csp-report');

        if ($this->isAdminHost($request)) {
            $script = "'self' 'nonce-{$nonce}'";

            if (! config('livewire.csp_safe', false) && (bool) config('tiara.security.csp.admin_unsafe_eval', true)) {
                $script .= " 'unsafe-eval'";
            }

            return implode('; ', [
                "default-src 'self'",
                "script-src {$script}",
                // Pratinjau foto FilePond diproses di worker dari URL blob (disetujui engineer, 09 §8).
                "worker-src 'self' blob:",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self'",
                "connect-src 'self'",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
                $report,
            ]);
        }

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'nonce-{$nonce}'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            'frame-src https://www.google.com/maps/',
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        // Hanya saat HTTPS: upgrade-insecure-requests akan memaksa aset lokal
        // (http://…*.test) ke https dan mematahkan pengembangan.
        if ($request->isSecure()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        $directives[] = $report;

        return implode('; ', $directives);
    }

    private function isAdminHost(Request $request): bool
    {
        return $request->getHost() === 'admin.'.(string) config('tiara.domain');
    }

    private function nonce(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }
}
