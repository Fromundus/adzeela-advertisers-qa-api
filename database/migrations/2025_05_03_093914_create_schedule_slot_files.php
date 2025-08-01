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
        Schema::create('schedule_slot_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_slot_id');
            $table->unsignedBigInteger('file_id');
            $table->timestamps();

            $table->foreign('schedule_slot_id')->references('id')->on('scheduled_slots')->onDelete('cascade');
            $table->foreign('file_id')->references('id')->on('files')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_slot_files');
    }
};
