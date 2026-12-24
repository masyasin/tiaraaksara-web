<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Content\Services\RedirectResolver;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengalihan URL lama (BR-008): hanya dipakai saat permintaan akan berakhir
 * 404, sehingga halaman yang ada tidak pernah tertimpa dan tidak ada kueri
 * tambahan untuk permintaan biasa.
 */
final class HandleRedirects
{
    public function __construct(private readonly RedirectResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404 || ! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $response;
        }

        $match = $this->resolver->resolve($request->getHost(), $request->getPathInfo());

        if ($match === null) {
            return $response;
        }

        if ($match['to'] === null) {
            abort($match['status']);
        }

        return new RedirectResponse($match['to'], $match['status']);
    }
}
