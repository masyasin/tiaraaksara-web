<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Kolom tambahan portal dinamis (04 §5): isian jenjang pada `units`, `slug`
 * fasilitas, serta jenis blok dan tautan baru pada `content_blocks`.
 * Seluruhnya aditif: tidak ada baris lama yang diubah selain pengisian slug.
 */
return new class extends Migration
{
    /**
     * Tanpa transaksi: `->change()` di SQLite membangun ulang tabel dan
     * `pragma foreign_keys = 0` diabaikan di dalam transaksi, sehingga baris
     * pivot fasilitas akan ikut terhapus.
     *
     * @var bool
     */
    public $withinTransaction = false;

    private const UNIT_JSON = ['missions', 'graduate_profile', 'subjects', 'extracurriculars'];

    private const BLOCK_TYPES = ['hero', 'ribbon', 'stat', 'milestone', 'activity', 'reason'];

    private const NEW_BLOCK_TYPES = ['section', 'partner', 'curriculum', 'video'];

    public function up(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->text('head_greeting')->nullable()->after('schedule');
            $table->text('vision')->nullable()->after('head_greeting');

            $previous = 'vision';

            foreach (self::UNIT_JSON as $column) {
                $table->json($column)->nullable()->after($previous);
                $previous = $column;
            }
        });

        Schema::table('facilities', function (Blueprint $table): void {
            $table->string('slug', 100)->nullable()->after('name');
        });

        $this->backfillFacilitySlugs();

        Schema::table('facilities', function (Blueprint $table): void {
            $table->string('slug', 100)->nullable(false)->change();
            $table->unique('slug', 'uq_facilities_slug');
        });

        Schema::table('content_blocks', function (Blueprint $table): void {
            $table->enum('block_type', [...self::BLOCK_TYPES, ...self::NEW_BLOCK_TYPES])->change();
            $table->string('link_url', 255)->nullable()->after('label_small');
            $table->string('link_label', 40)->nullable()->after('link_url');
        });
    }

    /**
     * Memundurkan skema membuang baris blok berjenis baru: enum lama tidak
     * bisa menampungnya.
     */
    public function down(): void
    {
        DB::table('content_blocks')->whereIn('block_type', self::NEW_BLOCK_TYPES)->delete();

        Schema::table('content_blocks', function (Blueprint $table): void {
            $table->dropColumn(['link_url', 'link_label']);
        });

        Schema::table('content_blocks', function (Blueprint $table): void {
            $table->enum('block_type', self::BLOCK_TYPES)->change();
        });

        Schema::table('facilities', function (Blueprint $table): void {
            $table->dropUnique('uq_facilities_slug');
        });

        Schema::table('facilities', function (Blueprint $table): void {
            $table->dropColumn('slug');
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->dropColumn(['head_greeting', 'vision', ...self::UNIT_JSON]);
        });
    }

    /**
     * Aturan slug ditulis di sini, bukan memanggil model, agar migrasi tidak
     * berubah perilaku bila kode aplikasi berubah kelak.
     */
    private function backfillFacilitySlugs(): void
    {
        $taken = [];

        foreach (DB::table('facilities')->orderBy('id')->get(['id', 'name']) as $row) {
            $base = rtrim(substr(Str::slug(str_replace(['/', '\\'], '-', (string) $row->name)), 0, 90), '-');
            $base = $base === '' ? 'fasilitas' : $base;
            $slug = $base;

            for ($suffix = 2; in_array($slug, $taken, true); $suffix++) {
                $slug = $base.'-'.$suffix;
            }

            $taken[] = $slug;

            DB::table('facilities')->where('id', $row->id)->update(['slug' => $slug]);
        }
    }
};
