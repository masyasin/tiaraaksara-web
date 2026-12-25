<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis konten portal dinamis (04 §5.2): `pages`, `albums`, `staff`,
 * `staff_units`, `achievements`, `events`, `downloads`.
 *
 * `staff` sengaja tanpa NUPTK serta tempat dan tanggal lahir (data pribadi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80);
            $table->string('title', 120);
            $table->string('lead', 300)->nullable();
            $table->mediumText('body_html');
            $table->boolean('is_system')->default(false);
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $this->contentColumns($table);

            $table->unique('slug', 'uq_pages_slug');
            $table->index(['status', 'sort_order'], 'idx_pages_status');
        });

        Schema::create('albums', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->string('slug', 160);
            $table->string('title', 160);
            $table->string('description', 600)->nullable();
            $table->enum('category', ['kbm', 'munaqosyah', 'ekskul', 'upacara', 'outing', 'siswa', 'guru', 'lainnya'])
                ->default('lainnya');
            $table->date('event_date')->nullable();
            $this->contentColumns($table);

            $table->unique('slug', 'uq_albums_slug');
            $table->index(['unit_id', 'status', 'event_date'], 'idx_albums_scope');
            $table->index(['status', 'event_date'], 'idx_albums_feed');
            $this->unitForeign($table, 'fk_albums_unit');
        });

        Schema::create('staff', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('position', 100);
            $table->boolean('is_leader')->default(false);
            $this->contentColumns($table);

            $table->index(['status', 'sort_order'], 'idx_staff_status');
        });

        Schema::create('staff_units', function (Blueprint $table): void {
            $table->unsignedBigInteger('staff_id');
            $table->unsignedSmallInteger('unit_id');

            $table->primary(['staff_id', 'unit_id']);
            $table->index('unit_id', 'idx_su_unit');
            $table->foreign('staff_id', 'fk_su_staff')->references('id')->on('staff')->cascadeOnDelete();
            $this->unitForeign($table, 'fk_su_unit');
        });

        Schema::create('achievements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->string('title', 160);
            $table->string('description', 600)->nullable();
            $table->string('level', 40)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $this->contentColumns($table);

            $table->index(['unit_id', 'status', 'year'], 'idx_achievements_scope');
            $table->index(['status', 'year'], 'idx_achievements_feed');
            $this->unitForeign($table, 'fk_achievements_unit');
        });

        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->string('title', 160);
            $table->string('description', 600)->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('location', 120)->nullable();
            $this->contentColumns($table);

            $table->index(['unit_id', 'status', 'starts_on'], 'idx_events_scope');
            $table->index(['status', 'starts_on'], 'idx_events_feed');
            $this->unitForeign($table, 'fk_events_unit');
        });

        Schema::create('downloads', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->string('title', 120);
            $table->string('period_label', 40)->nullable();
            $table->string('url', 500);
            $this->contentColumns($table);

            $table->index(['unit_id', 'status', 'sort_order'], 'idx_downloads_scope');
            $this->unitForeign($table, 'fk_downloads_unit');
        });

        // SQLite (uji lokal) tidak mendukung ALTER TABLE ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `events` ADD CONSTRAINT `ck_events_dates` CHECK (`ends_on` IS NULL OR `ends_on` >= `starts_on`)');
        }
    }

    public function down(): void
    {
        foreach (['downloads', 'events', 'achievements', 'staff_units', 'staff', 'albums', 'pages'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * Kolom bersama konten (04 §2): status, urutan, optimistic lock, audit.
     */
    private function contentColumns(Blueprint $table): void
    {
        $table->enum('status', ['draft', 'published'])->default('draft');
        $table->smallInteger('sort_order')->default(0);
        $table->unsignedInteger('lock_version')->default(1);
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->dateTime('created_at');
        $table->dateTime('updated_at');
    }

    private function unitForeign(Blueprint $table, string $name): void
    {
        $table->foreign('unit_id', $name)->references('id')->on('units')->cascadeOnDelete();
    }
};
