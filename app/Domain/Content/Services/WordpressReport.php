<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

/**
 * Hasil satu kali impor (atau perkiraannya saat dry-run).
 */
final class WordpressReport
{
    /** Urutan tampil di keluaran perintah. */
    private const KEYS = [
        'berita_baru', 'berita_sudah_ada', 'berita_gagal', 'gambar_berita',
        'album_baru', 'album_sudah_ada', 'foto_album',
        'foto_fasilitas', 'fasilitas_sudah_ada', 'fasilitas_dilewati',
        'redirect_baru', 'redirect_sudah_ada', 'redirect_ditolak',
    ];

    /** @var array<string, int> */
    private array $counts = [];

    /** Ukuran unduhan (byte) menurut metadata situs lama. */
    public int $bytes = 0;

    /** Ada unduhan gagal sementara: impor perlu diulang. */
    public bool $transientFailure = false;

    /** @var list<string> */
    public array $notes = [];

    /** @var array<string, string> alamat lama => alasan */
    public array $unmatched = [];

    public function add(string $key, int $amount = 1): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + $amount;
    }

    public function count(string $key): int
    {
        return $this->counts[$key] ?? 0;
    }

    /**
     * @return array<string, int>
     */
    public function counts(): array
    {
        $counts = [];

        foreach (self::KEYS as $key) {
            $counts[$key] = $this->count($key);
        }

        return $counts;
    }

    public function note(string $message): void
    {
        $this->notes[] = $message;
    }

    public function failure(string $message, WordpressException $exception): void
    {
        $this->transientFailure = $this->transientFailure || $exception->transient;
        $this->note($message.': '.$exception->getMessage());
    }
}
