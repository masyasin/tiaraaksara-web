<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * Versi konten untuk kunci cache halaman (BR-010, 05 §1: kunci = host + path
 * + query + `content_version`).
 *
 * Menaikkan versi membuat seluruh halaman tersaji ulang pada request
 * berikutnya tanpa menghapus berkas cache satu per satu. Kelas ini baru
 * memuat versi; penyimpanan respons dan middleware `CachePublicPage`
 * ditambahkan T-025.
 */
final class PageCache
{
    public function version(): int
    {
        return (int) $this->store()->get($this->key(), 1);
    }

    /**
     * Naikkan versi dan kembalikan nilai baru. `add` lebih dulu agar
     * `increment` tidak bergantung pada perilaku kunci yang belum ada.
     */
    public function bump(): int
    {
        $store = $this->store();

        $store->add($this->key(), 1);

        return (int) $store->increment($this->key());
    }

    private function store(): Repository
    {
        return Cache::store((string) config('tiara.cache.store'));
    }

    private function key(): string
    {
        return config('tiara.cache.prefix').':content_version';
    }
}
