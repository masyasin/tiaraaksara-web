<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memberi setiap request satu ID yang dipakai di header respons dan log
 * (SEC-016). ID dari proxy diterima hanya bila bentuknya aman.
 */
final class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) config('tiara.security.request_id.header', 'X-Request-Id');
        $pattern = (string) config('tiara.security.request_id.pattern', '/^[A-Za-z0-9._-]{8,64}$/');

        $incoming = $request->headers->get($header);
        $requestId = is_string($incoming) && preg_match($pattern, $incoming) === 1
            ? $incoming
            : (string) Str::ulid();

        $request->attributes->set('request_id', $requestId);

        Context::add('request_id', $requestId);

        $response = $next($request);
        $response->headers->set($header, $requestId);

        return $response;
    }
}
