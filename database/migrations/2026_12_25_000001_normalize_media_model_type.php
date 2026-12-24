<?php

declare(strict_types=1);

use App\Domain\Content\Services\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyeragamkan `media.model_type` menjadi alias morph (04 §5.4).
 *
 * Sebelumnya peta morph saling menimpa antar-model, sehingga baris tersimpan
 * sebagai nama kelas atau alias tergantung urutan boot dan relasi foto bisa
 * meleset. Daftar ditulis eksplisit agar migrasi tidak berubah bila peta
 * aplikasi berubah kelak.
 */
return new class extends Migration
{
    private const ALIASES = [
        'unit' => 'App\\Models\\Unit',
        'unit_program' => 'App\\Domain\\Content\\Models\\UnitProgram',
        'content_block' => 'App\\Domain\\Content\\Models\\ContentBlock',
        'faq' => 'App\\Domain\\Content\\Models\\Faq',
        'facility' => 'App\\Domain\\Content\\Models\\Facility',
        'testimonial' => 'App\\Domain\\Content\\Models\\Testimonial',
        'post' => 'App\\Domain\\Content\\Models\\Post',
    ];

    public function up(): void
    {
        $changed = 0;

        foreach (self::ALIASES as $alias => $class) {
            $changed += DB::table('media')->where('model_type', $class)->update(['model_type' => $alias]);
        }

        // Foto yang tadinya tidak ditemukan kini tampil: halaman ter-cache harus dibuang (BR-010).
        if ($changed > 0) {
            app(PageCache::class)->bump();
        }
    }

    public function down(): void
    {
        foreach (self::ALIASES as $alias => $class) {
            DB::table('media')->where('model_type', $alias)->update(['model_type' => $class]);
        }
    }
};
