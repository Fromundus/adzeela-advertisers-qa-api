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
        Schema::create('tv_screens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('playlist_id')->nullable();
            $table->string('name');
            $table->string('address');
            $table->string('zip_code');
            $table->string('setup');
            $table->string('size');
            
            $table->string('tv_screen_location')->nullable();
            $table->timestamps();

            $table->foreign('playlist_id')->references('id')->on('playlists')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tv_screens');
    }
};
