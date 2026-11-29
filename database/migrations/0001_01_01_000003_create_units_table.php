<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('slug', 20)->unique('uq_units_slug');
            $table->string('short_name', 30);
            $table->string('name', 120);
            $table->string('full_name', 160);
            $table->string('arabic_name', 160)->nullable();
            $table->enum('level', ['tk', 'sd', 'smp', 'smk', 'pesantren']);
            $table->string('age_label', 60);
            $table->string('tagline', 160);
            $table->text('intro');
            $table->string('program_title', 80);
            $table->string('day_title', 80);
            $table->json('theme');
            $table->json('facts');
            $table->json('pillars');
            $table->json('schedule');
            $table->string('whatsapp_e164', 16)->nullable();
            $table->enum('spmb_status', ['open', 'soon', 'closed'])->default('closed');
            $table->string('spmb_period_label', 80)->nullable();
            $table->string('spmb_url', 255)->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });

        // SQLite (uji lokal) tidak mendukung ALTER TABLE ADD CONSTRAINT;
        // paritas CHECK MariaDB diverifikasi di T-011.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `units` ADD CONSTRAINT `ck_units_slug` CHECK (`slug` REGEXP '^[a-z]{2,20}$')");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
