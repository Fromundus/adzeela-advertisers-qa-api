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
        Schema::create('order_summary', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('pending');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('amount_payable', 10, 2);
            $table->string('payment_method')->nullable();
            $table->decimal('tax', 8, 2);
            $table->unsignedBigInteger('scheduled_slot_id');
            $table->foreign('scheduled_slot_id')->references('id')->on('scheduled_slots');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_summary');
    }
};
