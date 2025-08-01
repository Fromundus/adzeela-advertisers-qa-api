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
        Schema::create('payments', function (Blueprint $table) {
            $table->id(); 
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('scheduled_slot_id')->nullable();

            $table->timestamp('payment_date')->useCurrent();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3);
            $table->string('payment_intent_id')->nullable();
            $table->string('payment_method');
            $table->string('status');

            // Foreign keys
            $table->foreign('customer_id')->references('id')->on('users');
            $table->foreign('seller_id')->references('id')->on('users');
            $table->foreign('scheduled_slot_id')->references('id')->on('scheduled_slots');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
