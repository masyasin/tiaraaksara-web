<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `spmb_clicks` (04 §5.3) — statistik klik tombol Daftar.
 *
 * Hanya agregat per (hari, unit, sumber, utm_source); tidak menyimpan IP,
 * user agent, atau cookie pengunjung (SEC-021).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spmb_clicks', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('unit_slug', 20);
            $table->string('source', 40);
            $table->string('utm_source', 60)->default('');
            $table->unsignedInteger('clicks')->default(0);

            $table->unique(['day', 'unit_slug', 'source', 'utm_source'], 'uq_clicks_bucket');
            $table->index(['unit_slug', 'day'], 'idx_clicks_unit_day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spmb_clicks');
    }
};
