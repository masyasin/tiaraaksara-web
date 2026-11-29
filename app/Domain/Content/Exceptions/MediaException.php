<?php

declare(strict_types=1);

namespace App\Domain\Content\Exceptions;

use RuntimeException;

/**
 * Unggahan foto ditolak (BR-012, SEC-010). Pesan dipakai langsung sebagai
 * pesan validasi form sehingga harus bisa dibaca pengguna.
 */
final class MediaException extends RuntimeException
{
    public static function unreadable(): self
    {
        return new self('Berkas tidak dapat dibaca. Coba unggah ulang.');
    }

    public static function emptyFile(): self
    {
        return new self('Berkas kosong. Pilih foto lain.');
    }

    public static function unsupportedType(): self
    {
        return new self('Hanya foto JPEG, PNG, atau WebP yang dapat diunggah.');
    }

    public static function tooLarge(int $bytes): self
    {
        $mb = number_format($bytes / 1024 / 1024, 1, ',', '.');

        return new self("Ukuran foto {$mb} MB melebihi batas 10 MB.");
    }

    public static function tooManyPixels(int $width, int $height): self
    {
        return new self("Dimensi foto {$width}×{$height} piksel melebihi batas 25 megapiksel.");
    }

    public static function forbiddenFile(string $name): self
    {
        return new self('Nama berkas mengandung ekstensi yang tidak diizinkan.');
    }

    public static function alphaRequired(string $collection): self
    {
        return $collection === 'model'
            ? new self('Foto model harus PNG atau WebP dengan latar transparan.')
            : new self('Koleksi ini membutuhkan gambar dengan kanal transparan.');
    }

    public static function altRequired(): self
    {
        return new self('Teks alternatif wajib diisi, atau tandai gambar sebagai dekoratif.');
    }
}
