<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menggantikan Authenticate Filament: akun suspended diputus dan diarahkan ke
 * login sebelum pengecekan canAccessPanel menghasilkan 403. Berlaku juga pada
 * request Livewire karena didaftarkan persistent (SEC-003, SEC-006).
 */
final class EnsureUserActive extends FilamentAuthenticate
{
    public function handle($request, Closure $next, ...$guards): Response
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && ! $user->isActive()) {
            Filament::auth()->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to(Filament::getLoginUrl());
        }

        return parent::handle($request, $next, ...$guards);
    }
}
