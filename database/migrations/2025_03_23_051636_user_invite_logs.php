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
        Schema::create('invite_user_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->string('recipient')->nullable();
            $table->string('email_status')->default('pending'); 
            $table->timestamps();

            $table->foreign('sent_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
