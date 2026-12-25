<?php

declare(strict_types=1);

namespace App\Domain\Content\Exceptions;

use RuntimeException;

/**
 * Pertukaran yang ditolak mesin revisi. Pesan pengguna mengikuti 07 §8.3
 * dan tidak boleh membocorkan data di luar scope peninjau.
 */
final class RevisionException extends RuntimeException
{
    public static function conflict(): self
    {
        return new self('Konten sudah diubah orang lain sejak revisi ini dibuat. Buka versi terbaru lalu ajukan ulang.');
    }

    public static function alreadyReviewed(string $status): self
    {
        return new self("Revisi ini sudah berstatus `{$status}` dan tidak dapat diproses lagi.");
    }

    public static function fourEyes(): self
    {
        return new self('Revisi harus ditinjau orang lain; four-eyes aktif.');
    }

    public static function outOfScope(): self
    {
        return new self('Revisi ini menyangkut unit di luar scope Anda.');
    }

    public static function reasonRequired(): self
    {
        return new self('Alasan penolakan wajib diisi 5 sampai 500 karakter.');
    }

    public static function wrongAction(string $action): self
    {
        return new self("Revisi beraksi `{$action}` tidak dapat disetujui lewat alur ini.");
    }
}
