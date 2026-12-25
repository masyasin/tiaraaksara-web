<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

/**
 * Pembaca situs WordPress lama: hanya `GET`, hanya host situs lama (anti
 * SSRF). Pengalihan diikuti sendiri agar setiap tujuan diperiksa ulang.
 */
final class WordpressClient
{
    public const CANONICAL_HOST = 'tiaraaksara.sch.id';

    public const USER_AGENT = 'site-migration-client/1.0';

    private const MAX_REDIRECTS = 3;

    private const MAX_JSON_BYTES = 33_554_432;

    private string $host = self::CANONICAL_HOST;

    /**
     * Sumber lain hanya boleh subdomain situs lama, dipakai bila situs lama
     * dipindah (mis. `lama.…`) setelah DNS utama beralih.
     */
    public function useHost(string $host): void
    {
        $host = strtolower(trim($host));

        if ($host !== self::CANONICAL_HOST
            && preg_match('/^[a-z0-9-]+\.'.preg_quote(self::CANONICAL_HOST, '/').'$/', $host) !== 1) {
            throw new InvalidArgumentException('Sumber impor harus '.self::CANONICAL_HOST.' atau subdomainnya.');
        }

        $this->host = $host;
    }

    /**
     * URL yang aman diambil (selalu https ke host sumber), atau `null`.
     */
    public function allowedUrl(string $url): ?string
    {
        $url = trim($url);

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        if (preg_match('/[\x00-\x20\\\\]/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || ! in_array(strtolower($parts['host'] ?? ''), [$this->host, self::CANONICAL_HOST, 'www.'.self::CANONICAL_HOST], true)) {
            return null;
        }

        return 'https://'.$this->host.($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    /**
     * Satu objek dari REST API.
     *
     * @param  array<string, scalar>  $query
     * @return array<mixed>
     */
    public function json(string $path, array $query = []): array
    {
        return $this->decode($this->get($this->apiUrl($path, $query)));
    }

    /**
     * Seluruh halaman sebuah daftar REST API.
     *
     * @param  array<string, scalar>  $query
     * @return list<array<mixed>>
     */
    public function all(string $path, array $query = []): array
    {
        $items = [];
        $page = 1;

        do {
            $response = $this->get($this->apiUrl($path, $query + ['per_page' => 100, 'page' => $page]));

            foreach ($this->decode($response) as $item) {
                if (is_array($item)) {
                    $items[] = $item;
                }
            }

            $pages = (int) $response->header('X-WP-TotalPages');
        } while (++$page <= min($pages, 200));

        return $items;
    }

    /**
     * Unduh ke berkas sementara di luar disk publik; pemanggil menghapusnya.
     */
    public function download(string $url, int $maxBytes): string
    {
        $safe = $this->allowedUrl($url) ?? throw new WordpressException('Host tidak diizinkan: '.$url);
        $body = $this->read($this->get($safe), $maxBytes, $url);

        if ($body === '') {
            throw new WordpressException('Ukuran berkas di luar batas: '.$url);
        }

        $path = tempnam(sys_get_temp_dir(), 'tiara-wp-');

        if ($path === false || file_put_contents($path, $body) === false) {
            throw new WordpressException('Berkas sementara tidak bisa ditulis.', true);
        }

        return $path;
    }

    /**
     * @param  array<string, scalar>  $query
     */
    private function apiUrl(string $path, array $query): string
    {
        return 'https://'.$this->host.'/wp-json/'.$path.($query === [] ? '' : '?'.http_build_query($query));
    }

    /**
     * @return array<mixed>
     */
    private function decode(Response $response): array
    {
        $data = json_decode($this->read($response, self::MAX_JSON_BYTES, 'REST API'), true);

        if (! is_array($data)) {
            throw new WordpressException('Balasan situs lama bukan JSON.', true);
        }

        return $data;
    }

    /**
     * Baca isi sedikit demi sedikit dan berhenti begitu melewati batas,
     * sebelum balasan raksasa memenuhi memori.
     */
    private function read(Response $response, int $maxBytes, string $url): string
    {
        $tooLarge = new WordpressException('Ukuran berkas di luar batas: '.$url);
        $declared = (int) $response->header('Content-Length');

        if ($declared > $maxBytes) {
            throw $tooLarge;
        }

        $stream = $response->toPsrResponse()->getBody();
        $body = '';

        while (! $stream->eof()) {
            $chunk = $stream->read(65536);

            if ($chunk === '') {
                break;
            }

            $body .= $chunk;

            if (strlen($body) > $maxBytes) {
                throw $tooLarge;
            }
        }

        if (strlen($body) < $declared) {
            throw new WordpressException('Unduhan terputus: '.$url, true);
        }

        return $body;
    }

    private function get(string $url): Response
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            try {
                $response = $this->request()->get($url);
            } catch (ConnectionException $exception) {
                throw new WordpressException('Gagal mengambil '.$url.': '.$exception->getMessage(), true);
            }

            if ($response->successful()) {
                return $response;
            }

            $status = $response->status();

            if ($status < 300 || $status >= 400) {
                throw new WordpressException('HTTP '.$status.' untuk '.$url, $status === 429 || $status >= 500);
            }

            $url = $this->allowedUrl($response->header('Location'))
                ?? throw new WordpressException('Pengalihan ke luar situs lama ditolak: '.$url);
        }

        throw new WordpressException('Terlalu banyak pengalihan: '.$url);
    }

    private function request(): PendingRequest
    {
        // Isi dialirkan dan tidak didekompresi: batas ukuran di `read()` berlaku
        // atas byte yang benar-benar diterima.
        return Http::withUserAgent(self::USER_AGENT)
            ->withHeaders(['Accept-Encoding' => 'identity'])
            ->withOptions(['stream' => true, 'decode_content' => false, 'read_timeout' => 60])
            ->connectTimeout(15)
            ->timeout(60)
            ->withoutRedirecting()
            ->retry(
                3,
                1000,
                // Untuk 3xx Laravel memberi `null`: pengalihan tidak diulang.
                static fn (?Throwable $exception): bool => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->status() === 429 || $exception->response->status() >= 500)),
                throw: false,
            );
    }
}
