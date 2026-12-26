<?php

namespace App\Providers;

use App\Domain\Access\Support\LoginLockout;
use App\Domain\Audit\Listeners\AuthEventSubscriber;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Services\WebAppIdentity;
use App\Domain\Content\SiteContext;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login as LoginEvent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Peta morph didaftarkan utuh sekali di sini: `revisable_type` dan
        // `media.model_type` memakai alias yang sama apa pun urutan boot model.
        Relation::morphMap(ContentRevision::MORPH_MAP);

        // 09 §3: laporan CSP dibatasi 30/menit per IP.
        RateLimiter::for('csp-report', fn (Request $request): Limit => Limit::perMinute(30)->by('ip:'.$request->ip()));

        // 09 §3: /daftar 60/menit per IP. Dibaca controller, bukan middleware
        // `throttle`, karena melewati batas tetap dialihkan — hanya tidak dicatat.
        RateLimiter::for('spmb-redirect', fn (Request $request): Limit => Limit::perMinute(60)->by('ip:'.$request->ip()));

        // SEC-004: dipakai halaman reset password dan profil Filament.
        // Bila HIBP tidak terjangkau, Laravel mencatat exception dan melewati cek (09 §4).
        Password::defaults(fn (): Password => Password::min(12)->letters()->numbers()->uncompromised());

        Event::listen(Failed::class, function (Failed $event): void {
            $email = $event->credentials['email'] ?? null;

            if (is_string($email) && $email !== '') {
                LoginLockout::recordFailure($email);
            }
        });

        Event::listen(LoginEvent::class, function (LoginEvent $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            LoginLockout::clear($event->user->email);
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        });

        // SEC-013: event autentikasi, password, dan MFA masuk audit log.
        Event::subscribe(AuthEventSubscriber::class);
        User::updated(fn (User $user) => app(AuthEventSubscriber::class)->handleUserUpdated($user));

        // PWA (ADR-008): tag di <head> mengikuti jenjang halaman yang dirender.
        View::composer('site', function (ViewContract $view): void {
            $context = request()->attributes->get(SiteContext::class);

            $view->with('webApp', app(WebAppIdentity::class)->for($context instanceof SiteContext ? $context->unit : null));
        });
    }
}
