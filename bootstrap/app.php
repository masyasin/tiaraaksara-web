<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\ResolveSiteContext;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/site.php'],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hanya *.TIARA_DOMAIN (03 §5); localhost untuk `artisan serve` lokal.
        $middleware->trustHosts(at: static function (): array {
            $domain = preg_quote(strtolower((string) config('tiara.domain')), '/');
            $hosts = ['^(.+\.)?'.$domain.'$'];

            if (app()->environment(['local', 'testing'])) {
                $hosts[] = '^localhost$';
                $hosts[] = '^127\.0\.0\.1$';
            }

            return $hosts;
        }, subdomains: false);

        $middleware->append([
            AssignRequestId::class,
            SecurityHeaders::class,
            ResolveSiteContext::class,
            // Terdalam: hasil redirect tetap mendapat header keamanan (BR-008).
            HandleRedirects::class,
        ]);

        // Satu-satunya pengecualian CSRF: endpoint laporan CSP (SEC-007).
        $middleware->validateCsrfTokens(except: ['csp-report']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
