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
        Schema::create('links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('file_name')->unique()->nullable();
            $table->string('video_type')->nullable();
            $table->string('url')->nullable();
            $table->string('name')->nullable();


            $table->foreign('created_by')
                  ->references('id')
                  ->on('users') 
                  ->onDelete('SET NULL'); 

            $table->index('created_by');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('links');
    }
};
