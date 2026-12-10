<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'foodloop:expire';

    protected $description = 'Menandai pesanan yang melewati batas waktu dan produk yang kedaluwarsa';

    public function handle(): int
    {
        $orders = Order::expireDue();
        $products = Product::markExpired();

        $this->info("Pesanan kedaluwarsa: {$orders}, produk kedaluwarsa: {$products}");

        return self::SUCCESS;
    }
}
