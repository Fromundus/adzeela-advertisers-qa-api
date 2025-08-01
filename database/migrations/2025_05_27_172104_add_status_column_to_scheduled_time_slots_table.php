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
            $table->enum('status', [-1, 0, 1])
                ->default(0)
                ->comment('Status of the playlists: -1 = disapproved, 0 = pending, 1 = approved')
                ->after('end_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scheduled_time_slots', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
