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
        Schema::table('scheduled_time_slots', function (Blueprint $table) {
            $table->unsignedBigInteger('tv_screen_id')->change();
            $table->foreign('tv_screen_id')
                  ->references('id')
                  ->on('tv_screens')
                  ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scheduled_time_slots', function (Blueprint $table) {
            //
        });
    }
};
