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
        Schema::create('scheduled_slots', function (Blueprint $table) {
            $table->id();
            $table->string('tv_screen_id')->nullable();
            $table->string('slot_name')->nullable();
            $table->string('file_type')->nullable();
            $table->string('schedule_type')->nullable();
            $table->string('schedule_days')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->timestamps();


            $table->foreign('media_id')->references('id')->on('medias')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scheduled_slots');
    }
};
