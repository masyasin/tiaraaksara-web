<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Content\SiteContext;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolusi alamat situs (03 §5, ADR-009): di domain utama, segmen pertama
 * `/sd` dsb. menandai halaman jenjang, selain itu portal. Subdomain (termasuk
 * alamat jenjang lama dan www) 301 ke padanannya di domain utama; admin
 * dilewatkan ke panel Filament. Host di luar TIARA_DOMAIN tidak diberi konteks
 * dan ditolak TrustHosts.
 */
final class ResolveSiteContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $domain = strtolower((string) config('tiara.domain'));
        $host = strtolower($request->getHost());

        if ($host === 'admin.'.$domain) {
            return $next($request);
        }

        if ($host === $domain) {
            $slug = SiteContext::slugForPath((string) $request->segment(1));
            $this->bind($request, $slug === null ? SiteContext::portal() : SiteContext::unit($slug));

            return $next($request);
        }

        if (str_ends_with($host, '.'.$domain)) {
            return $this->redirectToApex($request, $domain, substr($host, 0, -strlen('.'.$domain)));
        }

        return $next($request);
    }

    /**
     * Beranda dan berita subdomain jenjang lama pindah ke bawah path-nya;
     * halaman lain (privasi, daftar, pratinjau) memang milik domain utama.
     */
    private function redirectToApex(Request $request, string $domain, string $subdomain): RedirectResponse
    {
        $uri = $request->getRequestUri();
        $path = $request->getPathInfo();

        if (is_array(config('tiara.units.'.$subdomain))) {
            $unit = '/'.SiteContext::pathFor($subdomain);

            if ($path === '/') {
                $uri = $unit.substr($uri, 1);
            } elseif ($path === '/berita' || str_starts_with($path, '/berita/')) {
                $uri = $unit.$uri;
            }
        }

        return redirect()->to($request->getScheme().'://'.$domain.$uri, 301);
    }

    private function bind(Request $request, SiteContext $context): void
    {
        app()->instance(SiteContext::class, $context);
        $request->attributes->set(SiteContext::class, $context);
    }
}
