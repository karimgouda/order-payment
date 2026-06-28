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
            $table->string('id')->primary(); // Unique Payment UUID/String
            $table->foreignId('order_id')->constrained('orders')->onDelete('restrict');
            $table->string('status'); // pending, successful, failed
            $table->string('payment_method'); // credit_card, paypal, etc.
            $table->string('transaction_id'); // Simulated gateway reference
            $table->decimal('amount', 10, 2);
            $table->json('gateway_response')->nullable();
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
