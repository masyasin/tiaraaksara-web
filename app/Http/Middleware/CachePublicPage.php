<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Content\Services\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache halaman publik penuh (05 §2.3, BR-010). Kunci = host + path +
 * `content_version` (T-025, tinjauan keamanan pasca-commit — lihat di
 * bawah); TTL & store dari `config('tiara.cache')`.
 *
 * Nonce CSP: `SecurityHeaders` menetapkan header `Content-Security-Policy`
 * dari nonce yang dibuatnya sendiri sebelum `$next()` dipanggil dan tidak
 * membacanya ulang — jadi header selalu benar terlepas dari cache. Yang
 * perlu dijaga hanya HTML yang disimpan: saat cache MISS, nonce asli
 * diganti sementara dengan placeholder sebelum halaman dirender, sehingga
 * berkas cache berisi placeholder (bukan nonce sekali-pakai yang hanya
 * valid untuk request itu); placeholder ditukar ke nonce asli tiap kali
 * disajikan (hit maupun miss) sebelum respons dikirim ke klien.
 *
 * `Cache-Control: private` (bukan `public`): rute ini terdaftar lewat
 * `web:` di `bootstrap/app.php`, jadi grup middleware `web` bawaan
 * (`StartSession`, `AddQueuedCookiesToResponse`) tetap memasang
 * `Set-Cookie` sesi pada SETIAP respons (hit maupun miss) — terlepas dari
 * cache server-side ini. `public` akan memberi tahu shared cache/CDN di
 * masa depan bahwa respons berisi cookie sesi satu pengunjung boleh
 * disajikan ulang ke pengunjung lain. `private` hanya mengizinkan cache
 * milik satu browser, tidak mengubah mekanisme cache server-side di atas.
 *
 * Kunci tanpa query string: `PageDataService` tidak pernah membaca query
 * string (keluaran halaman sama untuk query apa pun), jadi menyertakannya
 * di kunci hanya membuka celah penyerang membanjiri store `file` dengan
 * entri tak terbatas (variasi query tak berhingga) — risiko nyata di
 * shared hosting berkuota terbatas. Permintaan dengan query apa pun kini
 * disajikan dari entri kanonis yang sama.
 */
final class CachePublicPage
{
    private const NONCE_PLACEHOLDER = '__TIARA_CSP_NONCE__';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $store = Cache::store((string) config('tiara.cache.store'));
        $version = app(PageCache::class)->version();
        $key = $this->key($request, $version);
        $nonce = (string) Vite::cspNonce();

        /** @var array{content: string, content_type: ?string}|null $cached */
        $cached = $store->get($key);

        if (is_array($cached)) {
            return $this->serve($cached['content'], $cached['content_type'], $nonce)
                ->header('Cache-Control', 'private, max-age=300');
        }

        Vite::useCspNonce(self::NONCE_PLACEHOLDER);

        try {
            $response = $next($request);
        } finally {
            // Apa pun yang merender sesudah middleware ini harus memakai nonce asli.
            Vite::useCspNonce($nonce);
        }

        if ($response->getStatusCode() === 200 && $response instanceof HttpResponse) {
            $content = (string) $response->getContent();
            $ttl = (int) config('tiara.cache.ttl');

            $store->put($key, [
                'content' => $content,
                'content_type' => $response->headers->get('Content-Type'),
            ], now()->addMinutes($ttl));

            return $this->serve($content, $response->headers->get('Content-Type'), $nonce, $response)
                ->header('Cache-Control', 'private, max-age=300');
        }

        return $response;
    }

    private function serve(string $content, ?string $contentType, string $nonce, ?HttpResponse $base = null): HttpResponse
    {
        $response = $base ?? new HttpResponse;
        $response->setContent(str_replace(self::NONCE_PLACEHOLDER, $nonce, $content));

        if ($contentType !== null) {
            $response->headers->set('Content-Type', $contentType);
        }

        return $response;
    }

    private function key(Request $request, int $version): string
    {
        return implode(':', [
            (string) config('tiara.cache.prefix'),
            $request->getHost(),
            $request->getPathInfo(),
            'v'.$version,
        ]);
    }
}
