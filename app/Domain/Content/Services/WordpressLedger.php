<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\SiteSetting;

/**
 * Catatan item situs lama yang sudah pernah dibuat (`site_settings`), agar
 * impor ulang tidak menggandakan yang judulnya sudah diperbaiki admin dan
 * tidak menghidupkan kembali yang sudah dihapus.
 */
final class WordpressLedger
{
    public const KEY = 'legacy.imported';

    /** @var array<string, true>|null */
    private ?array $entries = null;

    public function has(string $entry): bool
    {
        return isset($this->entries()[$this->hash($entry)]);
    }

    public function add(string $entry): void
    {
        $hash = $this->hash($entry);

        if (isset($this->entries()[$hash])) {
            return;
        }

        $this->entries[$hash] = true;

        SiteSetting::set(self::KEY, array_keys($this->entries));
    }

    /** Baca ulang dari database (mis. setelah transaksi dibatalkan). */
    public function reload(): void
    {
        $this->entries = null;
    }

    /**
     * @return array<string, true>
     */
    private function entries(): array
    {
        if ($this->entries === null) {
            $stored = SiteSetting::get(self::KEY, []);
            $this->entries = is_array($stored) ? array_fill_keys(array_map(strval(...), $stored), true) : [];
        }

        return $this->entries;
    }

    private function hash(string $entry): string
    {
        return substr(hash('sha256', $entry), 0, 20);
    }
}
