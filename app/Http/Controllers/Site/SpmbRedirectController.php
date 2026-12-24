<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Actions\RecordSpmbClick;
use App\Domain\Content\Services\SpmbDestinationResolver;
use App\Models\Unit;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * `GET /daftar` (05 §2.2, FR-011): catat klik, lalu alihkan 302 `no-store`.
 * Tidak pernah menolak pengunjung — parameter tak sah diabaikan, dan batas
 * laju hanya menghentikan pencatatan (09 §3).
 */
final class SpmbRedirectController
{
    private const SOURCES = ['nav', 'hero', 'panel', 'unit-card', 'footer', 'other'];

    private const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign'];

    public function __invoke(Request $request, SpmbDestinationResolver $destinations, RecordSpmbClick $clicks): RedirectResponse
    {
        $unit = $this->unit($request);
        $src = $this->source($request);
        $utm = $this->utm($request);

        if ($this->isCountable($request)) {
            $clicks->handle(
                $unit === null ? 'semua' : (string) $unit->getAttribute('slug'),
                $src,
                $utm['utm_source'] ?? '',
            );
        }

        $target = $destinations->resolve($unit, $src, $utm) ?? route('site.home');

        return new RedirectResponse($target, 302, ['Cache-Control' => 'no-store']);
    }

    /**
     * Unit aktif (BR-007); selain itu `null`.
     */
    private function unit(Request $request): ?Unit
    {
        $slug = $request->query('unit');

        // Pola slug sama dengan CHECK `units.slug`; collation MariaDB tidak
        // membedakan kapital, jadi disaring sebelum kueri.
        if (! is_string($slug) || preg_match('/^[a-z]{2,20}\z/', $slug) !== 1) {
            return null;
        }

        return Unit::query()->where('slug', $slug)->where('is_active', true)->first();
    }

    private function source(Request $request): string
    {
        $src = $request->query('src');

        return is_string($src) && in_array($src, self::SOURCES, true) ? $src : 'other';
    }

    /**
     * @return array<string, string>
     */
    private function utm(Request $request): array
    {
        $utm = [];

        foreach (self::UTM_KEYS as $key) {
            $value = $request->query($key);

            if (is_string($value) && preg_match('/^[A-Za-z0-9_\-]{1,60}\z/', $value) === 1) {
                $utm[$key] = $value;
            }
        }

        return $utm;
    }

    /**
     * Bot (BR-001) dan HEAD bukan klik; di atas 60/menit/IP tidak dicatat.
     */
    private function isCountable(Request $request): bool
    {
        if (! $request->isMethod('GET') || preg_match('/bot|crawl|spider|preview/i', (string) $request->userAgent()) === 1) {
            return false;
        }

        $limiter = RateLimiter::limiter('spmb-redirect');
        $limit = $limiter === null ? null : $limiter($request);

        if (! $limit instanceof Limit) {
            return true;
        }

        return (bool) RateLimiter::attempt(
            'spmb-redirect:'.(string) $limit->key,
            $limit->maxAttempts,
            static fn (): bool => true,
            $limit->decaySeconds,
        );
    }
}
