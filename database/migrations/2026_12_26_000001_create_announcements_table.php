<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengumuman situs publik: popup dan teks berjalan (04 §5.2 `announcements`).
 * Baris yang dihapus disimpan (`deleted_at`) sebagai histori.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->enum('type', ['popup', 'ticker']);
            $table->string('title', 140);
            $table->string('body', 300)->nullable();
            $table->string('link_label', 30)->nullable();
            $table->string('link_url', 255)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->smallInteger('sort_order')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at')->nullable();

            $table->index(['unit_id', 'type', 'status'], 'idx_announcements_scope');
            $table->index(['type', 'status', 'is_active', 'ends_on'], 'idx_announcements_feed');
            $table->foreign('unit_id', 'fk_announcements_unit')->references('id')->on('units')->cascadeOnDelete();
        });

        // SQLite (uji lokal) tidak mendukung ALTER TABLE ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `announcements` ADD CONSTRAINT `ck_announcements_dates` CHECK (`ends_on` IS NULL OR `starts_on` IS NULL OR `ends_on` >= `starts_on`)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
