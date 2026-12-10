<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // restrict: tenant/kategori yang masih punya produk tidak bisa dihapus (riwayat aman)
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->decimal('original_price', 12, 2);
            $table->decimal('discount_price', 12, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('initial_stock')->default(0);
            $table->date('production_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->dateTime('pickup_start');
            $table->dateTime('pickup_end');
            $table->text('storage_instruction')->nullable();
            $table->text('allergen_information')->nullable();
            $table->enum('status', ['active', 'sold_out', 'expired', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['status', 'tenant_id']);
            $table->index('category_id');
            $table->index('pickup_end');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
