<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_units', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('unit_id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('created_at');

            $table->primary(['user_id', 'unit_id']);
            $table->index('unit_id', 'idx_user_units_unit');

            $table->foreign('user_id', 'fk_uu_user')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('unit_id', 'fk_uu_unit')
                ->references('id')
                ->on('units')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_units');
    }
};
