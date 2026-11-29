<?php

declare(strict_types=1);

namespace App\Domain\Content\Media;

/**
 * Fakta berkas setelah divalidasi (BR-012). Nilai di sini — bukan kiriman
 * browser — yang disimpan ke `media.custom_properties`.
 */
final readonly class MediaInfo
{
    public function __construct(
        public string $mime,
        public string $extension,
        public int $width,
        public int $height,
        public int $size,
        public bool $hasAlpha,
    ) {}

    public function megapixels(): float
    {
        return ($this->width * $this->height) / 1_000_000;
    }

    /**
     * Ukuran < 4 MB dikonversi sinkron, di atasnya lewat antrean (BR-012).
     */
    public function needsQueue(): bool
    {
        return $this->size >= 4 * 1024 * 1024;
    }
}
