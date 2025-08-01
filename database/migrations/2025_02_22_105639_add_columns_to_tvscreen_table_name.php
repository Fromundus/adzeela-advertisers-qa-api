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
        Schema::table('tv_screens', function (Blueprint $table) {
            $table->boolean('active')->default(false)->nullable();
            $table->timestamp('last_active_datetime')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tv_screens', function (Blueprint $table) {
            //
        });
    }
};
