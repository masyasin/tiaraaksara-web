<?php

declare(strict_types=1);

namespace App\Domain\Access\Contracts;

/**
 * Konten yang unitnya dihubungkan lewat pivot (fasilitas, testimoni, berita).
 * 06 §1.5: perubahan hanya boleh bila **semua** unit relasinya dalam scope
 * pengguna; bila ada yang di luar scope, konten hanya bisa dilihat.
 */
interface MultiUnitContent
{
    /**
     * Id unit yang terhubung, urut menaik. Daftar kosong berarti konten
     * yayasan (06 §1.4).
     *
     * @return list<int>
     */
    public function unitIds(): array;
}
