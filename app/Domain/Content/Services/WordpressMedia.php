<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Media\MediaValidator;

/**
 * Daftar media situs lama (`wp/v2/media`): mencari berkas dari id atau URL dan
 * memilih varian yang cukup besar namun hemat ruang (NFR-001).
 */
final class WordpressMedia
{
    private const PREFERRED_WIDTH = 1600;

    /** @var array<int, array<string, mixed>> */
    private array $byId = [];

    /** @var array<string, int> path berkas => id media */
    private array $byPath = [];

    public function load(WordpressClient $client): void
    {
        $this->byId = [];
        $this->byPath = [];

        $items = $client->all('wp/v2/media', [
            'orderby' => 'id',
            'order' => 'asc',
            '_fields' => 'id,source_url,mime_type,media_details',
        ]);

        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);

            if ($id <= 0) {
                continue;
            }

            /** @var array<string, mixed> $item */
            $this->byId[$id] = $item;
            $this->byPath[$this->path((string) ($item['source_url'] ?? ''))] = $id;

            foreach ((array) data_get($item, 'media_details.sizes', []) as $size) {
                $this->byPath[$this->path((string) data_get($size, 'source_url', ''))] = $id;
            }
        }
    }

    /**
     * Media situs lama berdasarkan id atau URL; URL unggahan yang tidak
     * terdaftar tetap dipakai apa adanya. `null` = bukan berkas unggahan.
     *
     * @return array<string, mixed>|null
     */
    public function find(?int $id, string $url): ?array
    {
        if ($id !== null && isset($this->byId[$id])) {
            return $this->byId[$id];
        }

        $path = $this->path($url);

        if (isset($this->byPath[$path])) {
            return $this->byId[$this->byPath[$path]];
        }

        return $url !== '' && str_contains($path, '/wp-content/uploads/') ? ['source_url' => $url] : null;
    }

    /**
     * Varian yang diunduh, atau `null` bila tipe/ukurannya tidak diterima.
     *
     * @param  array<string, mixed>  $item
     * @return array{url: string, bytes: int}|null
     */
    public function pick(array $item): ?array
    {
        $mime = $item['mime_type'] ?? null;

        if (is_string($mime) && ! array_key_exists($mime, MediaValidator::ALLOWED_MIME)) {
            return null;
        }

        $width = (int) data_get($item, 'media_details.width', 0);
        $height = (int) data_get($item, 'media_details.height', 0);
        $full = [
            'source_url' => $item['source_url'] ?? '',
            'width' => $width,
            'height' => $height,
            'filesize' => data_get($item, 'media_details.filesize'),
        ];

        $candidates = [];

        foreach ([$full, ...array_values((array) data_get($item, 'media_details.sizes', []))] as $variant) {
            $url = (string) data_get($variant, 'source_url', '');
            $w = (int) data_get($variant, 'width', 0);
            $h = (int) data_get($variant, 'height', 0);
            $bytes = (int) data_get($variant, 'filesize', 0);

            if ($url === ''
                || $bytes > MediaValidator::MAX_BYTES
                || $w * $h > MediaValidator::MAX_MEGAPIXELS * 1_000_000
                // Potongan (thumbnail, crop tema) beda rasio dan tidak dipakai.
                || ($width > 0 && $height > 0 && $h > 0 && abs($w / $h - $width / $height) > 0.03)) {
                continue;
            }

            $candidates[] = ['url' => $url, 'bytes' => $bytes, 'width' => $w];
        }

        if ($candidates === []) {
            return null;
        }

        usort($candidates, static function (array $a, array $b): int {
            $bigA = $a['width'] >= self::PREFERRED_WIDTH;
            $bigB = $b['width'] >= self::PREFERRED_WIDTH;

            if ($bigA !== $bigB) {
                return $bigB <=> $bigA;
            }

            // Sama-sama cukup besar: yang paling ringan; selain itu yang terlebar.
            return $bigA
                ? ($a['bytes'] ?: PHP_INT_MAX) <=> ($b['bytes'] ?: PHP_INT_MAX)
                : $b['width'] <=> $a['width'];
        });

        return ['url' => $candidates[0]['url'], 'bytes' => $candidates[0]['bytes']];
    }

    private function path(string $url): string
    {
        return rawurldecode((string) parse_url($url, PHP_URL_PATH));
    }
}
