<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna baru wajib mengganti password sebelum memakai panel (SEC-004).
 * Halaman profil, logout, dan setup MFA tetap boleh diakses agar tidak loop.
 */
final class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->must_change_password) {
            return $next($request);
        }

        $routeName = $request->route()?->getName() ?? '';

        if (
            str_ends_with($routeName, '.auth.profile') ||
            str_ends_with($routeName, '.auth.logout') ||
            str_contains($routeName, '.auth.multi-factor-authentication.')
        ) {
            return $next($request);
        }

        $profileUrl = Filament::getCurrentPanel()?->getProfileUrl();

        if ($profileUrl === null) {
            return $next($request);
        }

        return redirect()->to($profileUrl);
    }
}
