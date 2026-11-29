<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel konten 04 §5.2: unit_programs, content_blocks, faqs, facilities,
 * unit_facilities, testimonials, testimonial_units, posts, post_units,
 * content_revisions, site_settings, redirects.
 *
 * Urutan mengikuti 04 §5: konten → media → spmb_clicks.
 */
return new class extends Migration
{
    /**
     * Kolom `scope_unit_id` adalah generated column STORED (04 §5.2) sehingga
     * tidak bisa dibuat lewat `Blueprint`; ditambahkan dengan ALTER TABLE.
     * Index yang memakainya harus dibuat SETELAH kolom itu ada — lihat
     * DEPENDENT_INDEXES.
     */
    private const GENERATED_COLUMNS = [
        'content_revisions' => 'ALTER TABLE `content_revisions` ADD COLUMN `scope_unit_id` SMALLINT UNSIGNED AS (IFNULL(`unit_id`, 0)) STORED AFTER `unit_id`',
        'site_settings' => 'ALTER TABLE `site_settings` ADD COLUMN `scope_unit_id` SMALLINT UNSIGNED AS (IFNULL(`unit_id`, 0)) STORED AFTER `unit_id`',
    ];

    /**
     * Index yang bergantung pada `scope_unit_id`, dibuat setelah generated
     * column tersedia (04 §5.2).
     */
    private const DEPENDENT_INDEXES = [
        'ALTER TABLE `content_revisions` ADD KEY `idx_revisions_queue` (`status`, `scope_unit_id`, `created_at`)',
        'ALTER TABLE `site_settings` ADD UNIQUE KEY `uq_settings_scope_key` (`scope_unit_id`, `setting_key`)',
    ];

    private const CHECKS = [
        "ALTER TABLE `testimonials` ADD CONSTRAINT `ck_testimonials_publish` CHECK (`status` <> 'published' OR `consent_on_file` = 1)",
        "ALTER TABLE `posts` ADD CONSTRAINT `ck_posts_schedule` CHECK (`status` NOT IN ('scheduled','published') OR `published_at` IS NOT NULL)",
        'ALTER TABLE `redirects` ADD CONSTRAINT `ck_redirects_code` CHECK (`status_code` IN (301, 302, 410))',
    ];

    public function up(): void
    {
        $this->createUnitPrograms();
        $this->createContentBlocks();
        $this->createFaqs();
        $this->createFacilities();
        $this->createUnitFacilities();
        $this->createTestimonials();
        $this->createTestimonialUnits();
        $this->createPosts();
        $this->createPostUnits();
        $this->createContentRevisions();
        $this->createSiteSettings();
        $this->createRedirects();

        // SQLite (uji lokal) tidak mendukung generated column STORED maupun
        // ALTER TABLE ADD CONSTRAINT; paritas MariaDB dijaga SchemaParityTest.
        if (! $this->supportsMariaDbFeatures()) {
            return;
        }

        foreach (self::GENERATED_COLUMNS as $sql) {
            DB::statement($sql);
        }

        // Baru setelah kolomnya ada, index yang memakainya bisa dibentuk utuh.
        foreach (self::DEPENDENT_INDEXES as $sql) {
            DB::statement($sql);
        }

        foreach (self::CHECKS as $sql) {
            DB::statement($sql);
        }
    }

    public function down(): void
    {
        // Urutan terbalik agar FK tidak menghalangi DROP.
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('post_units');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('testimonial_units');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('unit_facilities');
        Schema::dropIfExists('facilities');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('content_blocks');
        Schema::dropIfExists('unit_programs');
    }

    private function createUnitPrograms(): void
    {
        Schema::create('unit_programs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('unit_id');
            $table->string('title', 100);
            $table->string('description', 400);
            $table->string('tag', 30)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['unit_id', 'sort_order'], 'idx_unit_programs_unit');
            $table->foreign('unit_id', 'fk_unit_programs_unit')
                ->references('id')->on('units')->cascadeOnDelete();
        });
    }

    private function createContentBlocks(): void
    {
        Schema::create('content_blocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->enum('block_type', ['hero', 'ribbon', 'stat', 'milestone', 'activity', 'reason']);
            $table->string('title', 120);
            $table->string('body', 600)->nullable();
            $table->integer('value_num')->nullable();
            $table->string('value_suffix', 10)->nullable();
            $table->string('label_small', 40)->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->smallInteger('sort_order')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['unit_id', 'block_type', 'status', 'sort_order'], 'idx_blocks_scope');
            $table->foreign('unit_id', 'fk_blocks_unit')
                ->references('id')->on('units')->cascadeOnDelete();
        });
    }

    private function createFaqs(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->string('question', 200);
            $table->text('answer');
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->smallInteger('sort_order')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['unit_id', 'status', 'sort_order'], 'idx_faqs_unit');
            $table->foreign('unit_id', 'fk_faqs_unit')
                ->references('id')->on('units')->cascadeOnDelete();
        });
    }

    private function createFacilities(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('description', 300)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->smallInteger('sort_order')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['status', 'is_featured', 'sort_order'], 'idx_facilities_featured');
        });
    }

    private function createUnitFacilities(): void
    {
        Schema::create('unit_facilities', function (Blueprint $table) {
            $table->unsignedSmallInteger('unit_id');
            $table->unsignedBigInteger('facility_id');
            $table->smallInteger('sort_order')->default(0);

            $table->primary(['unit_id', 'facility_id']);
            $table->index('facility_id', 'idx_uf_facility');
            $table->foreign('unit_id', 'fk_uf_unit')
                ->references('id')->on('units')->cascadeOnDelete();
            $table->foreign('facility_id', 'fk_uf_facility')
                ->references('id')->on('facilities')->cascadeOnDelete();
        });
    }

    private function createTestimonials(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('person_name', 100);
            $table->string('person_role', 100);
            $table->string('summary', 300);
            $table->boolean('consent_on_file')->default(false);
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->smallInteger('sort_order')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['status', 'sort_order'], 'idx_testimonials_status');
        });
    }

    private function createTestimonialUnits(): void
    {
        Schema::create('testimonial_units', function (Blueprint $table) {
            $table->unsignedBigInteger('testimonial_id');
            $table->unsignedSmallInteger('unit_id');

            $table->primary(['testimonial_id', 'unit_id']);
            $table->index('unit_id', 'idx_tu_unit');
            $table->foreign('testimonial_id', 'fk_tu_t')
                ->references('id')->on('testimonials')->cascadeOnDelete();
            $table->foreign('unit_id', 'fk_tu_u')
                ->references('id')->on('units')->cascadeOnDelete();
        });
    }

    private function createPosts(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->string('slug', 160);
            $table->string('title', 200);
            $table->string('excerpt', 300);
            $table->mediumText('body_html');
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->unsignedInteger('legacy_wp_id')->nullable();
            $table->string('legacy_path', 255)->nullable();
            $table->unsignedInteger('lock_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at')->nullable();

            $table->unique('public_id', 'uq_posts_public_id');
            $table->unique('slug', 'uq_posts_slug');
            $table->unique('legacy_wp_id', 'uq_posts_legacy');
            $table->index(['status', 'published_at'], 'idx_posts_feed');
        });
    }

    private function createPostUnits(): void
    {
        Schema::create('post_units', function (Blueprint $table) {
            $table->unsignedBigInteger('post_id');
            $table->unsignedSmallInteger('unit_id');

            $table->primary(['post_id', 'unit_id']);
            $table->index(['unit_id', 'post_id'], 'idx_post_units_unit');
            $table->foreign('post_id', 'fk_pu_post')
                ->references('id')->on('posts')->cascadeOnDelete();
            $table->foreign('unit_id', 'fk_pu_unit')
                ->references('id')->on('units')->cascadeOnDelete();
        });
    }

    private function createContentRevisions(): void
    {
        Schema::create('content_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('revisable_type', 40);
            $table->unsignedBigInteger('revisable_id')->nullable();
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->enum('action', ['create', 'update', 'delete', 'publish', 'unpublish', 'rollback']);
            $table->enum('status', ['submitted', 'approved', 'rejected', 'superseded']);
            $table->unsignedInteger('base_lock_version')->nullable();
            $table->json('snapshot');
            $table->string('note', 500)->nullable();
            $table->string('review_note', 500)->nullable();
            $table->unsignedBigInteger('submitted_by');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['revisable_type', 'revisable_id', 'created_at'], 'idx_revisions_entity');
            // idx_revisions_queue dibuat di DEPENDENT_INDEXES (butuh scope_unit_id).
            $table->index(['submitted_by', 'status'], 'idx_revisions_submitter');
        });
    }

    private function createSiteSettings(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('unit_id')->nullable();
            $table->string('setting_key', 60);
            $table->json('value');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('updated_at');

            $table->foreign('unit_id', 'fk_settings_unit')
                ->references('id')->on('units')->cascadeOnDelete();
            // uq_settings_scope_key dibuat di DEPENDENT_INDEXES (butuh scope_unit_id).
        });
    }

    private function createRedirects(): void
    {
        Schema::create('redirects', function (Blueprint $table) {
            $table->increments('id');
            $table->string('from_host', 80);
            $table->string('from_path', 255);
            $table->string('to_url', 255);
            $table->smallInteger('status_code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->dateTime('last_hit_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique(['from_host', 'from_path'], 'uq_redirects_from');
        });
    }

    private function supportsMariaDbFeatures(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
