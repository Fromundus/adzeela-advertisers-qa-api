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
        Schema::table('users', function (Blueprint $table) {
            $table->string('stripe_customer_id')->unique()->nullable();

            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('created_by')
                  ->references('id')
                  ->on('users') 
                  ->onDelete('SET NULL'); 

            $table->index('stripe_customer_id'); 
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
