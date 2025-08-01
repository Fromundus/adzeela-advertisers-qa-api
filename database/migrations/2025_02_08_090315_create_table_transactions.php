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
        Schema::create('table_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // User ID (foreign key)
            $table->string('type'); // 'withdrawal' or 'billing'
            $table->decimal('amount', 10, 2); // Amount (decimal for currency)
            $table->string('status'); // 'pending', 'completed', 'failed', 'refunded'
            $table->string('transaction_id')->nullable(); // External transaction ID (e.g., Stripe)
            $table->json('details')->nullable(); // JSON for extra details
            $table->timestamps();

            // Foreign key constraints (after table creation)
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_transactions');
    }
};
