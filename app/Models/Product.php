<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'tenant_id', 'category_id', 'name', 'slug', 'description', 'original_price',
    'discount_price', 'stock', 'initial_stock', 'production_date', 'expiry_date',
    'pickup_start', 'pickup_end', 'storage_instruction', 'allergen_information', 'status',
])]
class Product extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SOLD_OUT = 'sold_out';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_INACTIVE = 'inactive';

    protected function casts(): array
    {
        return [
            'original_price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'stock' => 'integer',
            'initial_stock' => 'integer',
            'production_date' => 'date',
            'expiry_date' => 'date',
            'pickup_start' => 'datetime',
            'pickup_end' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Persentase diskon, dibulatkan (contoh: 10000 -> 5000 = 50). */
    public function discountPercent(): int
    {
        if ((float) $this->original_price <= 0) {
            return 0;
        }

        return (int) round((1 - ((float) $this->discount_price / (float) $this->original_price)) * 100);
    }

    /** Produk sudah lewat batas konsumsi atau batas waktu pengambilan. */
    public function isPastDue(): bool
    {
        return ($this->expiry_date !== null && $this->expiry_date->lt(today()))
            || ($this->pickup_end !== null && $this->pickup_end->isPast());
    }

    /**
     * Menentukan status produk dari kondisi sebenarnya.
     * $listed = apakah Tenant ingin produk ditampilkan (false = nonaktif manual).
     * Jika null, dipakai pilihan yang sekarang (inactive tetap inactive).
     */
    public function resolveStatus(?bool $listed = null): string
    {
        $listed ??= $this->status !== self::STATUS_INACTIVE;

        if (! $listed) {
            return self::STATUS_INACTIVE;
        }
        if ($this->isPastDue()) {
            return self::STATUS_EXPIRED;
        }
        if ($this->stock <= 0) {
            return self::STATUS_SOLD_OUT;
        }

        return self::STATUS_ACTIVE;
    }

    /** Aturan tunggal: apakah produk boleh dibeli sekarang (dipakai katalog, keranjang, checkout). */
    public function isPurchasable(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->stock > 0
            && ! $this->isPastDue()
            && $this->tenant?->isApproved() === true;
    }

    /** Produk yang boleh dibeli: aktif, ada stok, belum lewat batas, toko disetujui. */
    public function scopePurchasable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('stock', '>', 0)
            ->where('pickup_end', '>', now())
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
            ->whereHas('tenant', fn ($t) => $t->where('verification_status', Tenant::STATUS_APPROVED));
    }

    /** Menandai produk yang sudah lewat batas sebagai expired. Mengembalikan jumlah yang diubah. */
    public static function markExpired(?int $tenantId = null): int
    {
        return static::query()
            ->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_SOLD_OUT])
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where(fn ($q) => $q->where('expiry_date', '<', today())->orWhere('pickup_end', '<', now()))
            ->update(['status' => self::STATUS_EXPIRED]);
    }
}
