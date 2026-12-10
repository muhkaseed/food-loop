<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 30)->unique();
            // restrict: riwayat transaksi tidak ikut terhapus
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('total_amount', 12, 2);
            $table->enum('payment_method', ['qris', 'cash_at_store']);
            // Status pembayaran sengaja TIDAK disimpan di sini, hanya di tabel payments
            $table->enum('order_status', [
                'pending', 'confirmed', 'preparing', 'ready_for_pickup',
                'completed', 'cancelled', 'expired',
            ])->default('pending');
            $table->string('pickup_code', 20)->unique();
            $table->dateTime('pickup_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'order_status']);
            $table->index(['user_id', 'order_status']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
