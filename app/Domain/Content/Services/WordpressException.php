<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use RuntimeException;

/**
 * Kegagalan mengambil data dari situs lama. `transient` = layak dicoba lagi
 * pada impor berikutnya (koneksi, 429, 5xx).
 */
final class WordpressException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $transient = false)
    {
        parent::__construct($message);
    }
}
