<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Content\SiteContext;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolusi host situs (03 §5): apex = portal, subdomain unit dikenal = unit,
 * www & slug tidak dikenal = 301 ke apex dengan path/query tetap, admin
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

        if ($host === 'www.'.$domain) {
            return $this->redirectToApex($request, $domain);
        }

        if ($host === $domain) {
            $this->bind($request, SiteContext::portal());

            return $next($request);
        }

        if (str_ends_with($host, '.'.$domain)) {
            $slug = substr($host, 0, -strlen('.'.$domain));
            $units = config('tiara.units');

            if (is_array($units) && array_key_exists($slug, $units)) {
                $this->bind($request, SiteContext::unit($slug));

                return $next($request);
            }

            return $this->redirectToApex($request, $domain);
        }

        return $next($request);
    }

    private function redirectToApex(Request $request, string $domain): RedirectResponse
    {
        $target = $request->getScheme().'://'.$domain.$request->getRequestUri();

        return redirect()->to($target, 301);
    }

    private function bind(Request $request, SiteContext $context): void
    {
        app()->instance(SiteContext::class, $context);
        $request->attributes->set(SiteContext::class, $context);
    }
}
