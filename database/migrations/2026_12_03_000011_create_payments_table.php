<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            // Versi awal: satu pesanan maksimal satu pembayaran
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            // Kosong untuk metode cash_at_store
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('proof_image')->nullable();
            $table->enum('payment_status', ['unpaid', 'waiting_verification', 'paid', 'rejected', 'refunded'])
                ->default('unpaid');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
