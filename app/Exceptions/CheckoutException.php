<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat checkout tidak bisa dilanjutkan (stok berubah, produk tidak lagi tersedia, dsb).
 * Dilempar di dalam transaksi database sehingga seluruh perubahan otomatis dibatalkan.
 */
class CheckoutException extends RuntimeException
{
}
