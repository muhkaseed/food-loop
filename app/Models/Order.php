<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'order_code', 'user_id', 'tenant_id', 'subtotal', 'total_amount', 'payment_method',
    'order_status', 'pickup_code', 'pickup_date', 'notes', 'expires_at',
])]
class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready_for_pickup';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    /** Status akhir: tidak bisa berubah lagi. */
    public const FINAL_STATUSES = ['completed', 'cancelled', 'expired'];

    /** Alur status yang diizinkan (pembatalan ditangani terpisah). */
    public const NEXT_STATUS = [
        'pending' => ['confirmed'],
        'confirmed' => ['preparing'],
        'preparing' => ['ready_for_pickup'],
        'ready_for_pickup' => ['completed'],
    ];

    public const METHOD_QRIS = 'qris';
    public const METHOD_CASH = 'cash_at_store';

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'pickup_date' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function isFinal(): bool
    {
        return in_array($this->order_status, self::FINAL_STATUSES, true);
    }

    /**
     * Membatalkan / mengakhiri pesanan (cancelled atau expired) dan MENGEMBALIKAN stok.
     * Aman dipanggil dua kali: pesanan yang sudah berstatus akhir tidak diproses lagi,
     * sehingga stok tidak pernah dikembalikan dobel.
     */
    public function releaseStock(string $newStatus): bool
    {
        if (! in_array($newStatus, [self::STATUS_CANCELLED, self::STATUS_EXPIRED], true)) {
            throw new \InvalidArgumentException('Status harus cancelled atau expired.');
        }

        $released = DB::transaction(function () use ($newStatus) {
            $order = static::whereKey($this->id)->lockForUpdate()->first();

            if (! $order || $order->isFinal()) {
                return false;
            }

            foreach ($order->items as $item) {
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $product->stock += $item->quantity;
                    $product->status = $product->resolveStatus();
                    $product->save();
                }
            }

            $order->update(['order_status' => $newStatus]);

            return true;
        });

        $this->refresh();

        return $released;
    }

    /** Pesanan yang melewati batas waktu dan belum dibayar otomatis menjadi expired (stok kembali). */
    public static function expireDue(?int $tenantId = null): int
    {
        $orders = static::query()
            ->where('order_status', self::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where(fn ($q) => $q->whereDoesntHave('payment')
                ->orWhereHas('payment', fn ($p) => $p->whereIn('payment_status', [Payment::STATUS_UNPAID, Payment::STATUS_REJECTED])))
            ->get();

        $count = 0;
        foreach ($orders as $order) {
            if ($order->releaseStock(self::STATUS_EXPIRED)) {
                Notification::notify($order->user_id, 'Pesanan kedaluwarsa',
                    'Pesanan '.$order->order_code.' melewati batas waktu pembayaran dan dibatalkan otomatis.', 'order');
                $count++;
            }
        }

        return $count;
    }
}
