<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja.
 * - Tamu (belum login): disimpan di session.
 * - Customer yang login: disimpan di database (tabel carts & cart_items).
 * Saat tamu login/daftar sebagai customer, isi session digabung ke database.
 */
class CartService
{
    /** Hanya tamu dan akun Customer yang boleh memakai keranjang. */
    public function ensureAllowed(): void
    {
        $user = auth()->user();
        abort_if($user && ! $user->isCustomer(), 403, 'Keranjang hanya tersedia untuk akun Customer.');
    }

    private function usesDatabase(): bool
    {
        return auth()->check() && auth()->user()->isCustomer();
    }

    /** @return array<int,int> [product_id => quantity] */
    public function raw(): array
    {
        if ($this->usesDatabase()) {
            $cart = Cart::where('user_id', auth()->id())->first();

            return $cart
                ? $cart->items()->orderBy('id')->pluck('quantity', 'product_id')->map(fn ($q) => (int) $q)->all()
                : [];
        }

        return array_map('intval', (array) session('cart', []));
    }

    public function quantityOf(int $productId): int
    {
        return $this->raw()[$productId] ?? 0;
    }

    public function set(int $productId, int $quantity): void
    {
        if ($quantity < 1) {
            $this->remove($productId);

            return;
        }

        if ($this->usesDatabase()) {
            $cart = Cart::firstOrCreate(['user_id' => auth()->id()]);
            CartItem::updateOrCreate(
                ['cart_id' => $cart->id, 'product_id' => $productId],
                ['quantity' => $quantity]
            );

            return;
        }

        $items = (array) session('cart', []);
        $items[$productId] = $quantity;
        session(['cart' => $items]);
    }

    public function remove(int $productId): void
    {
        $this->removeMany([$productId]);
    }

    /** @param array<int,int> $productIds */
    public function removeMany(array $productIds): void
    {
        if ($this->usesDatabase()) {
            $cart = Cart::where('user_id', auth()->id())->first();
            $cart?->items()->whereIn('product_id', $productIds)->delete();

            return;
        }

        $items = (array) session('cart', []);
        foreach ($productIds as $id) {
            unset($items[$id]);
        }
        session(['cart' => $items]);
    }

    public function count(): int
    {
        return count($this->raw());
    }

    /**
     * Isi keranjang beserta status ketersediaannya.
     * Harga selalu diambil dari database, tidak pernah dari browser.
     *
     * @return Collection<int, object{product: Product, quantity: int, available: bool, issue: ?string, subtotal: float}>
     */
    public function lines(): Collection
    {
        $raw = $this->raw();
        if ($raw === []) {
            return collect();
        }

        $products = Product::with(['tenant', 'primaryImage'])->whereIn('id', array_keys($raw))->get()->keyBy('id');

        return collect($raw)->map(function (int $qty, int $productId) use ($products) {
            $product = $products->get($productId);
            if (! $product) {
                return null;
            }

            $issue = null;
            if (! $product->isPurchasable()) {
                $issue = 'Produk sudah tidak tersedia.';
            } elseif ($qty > $product->stock) {
                $issue = 'Stok tersisa '.$product->stock.'. Kurangi jumlah pesanan.';
            }

            return (object) [
                'product' => $product,
                'quantity' => $qty,
                'available' => $issue === null,
                'issue' => $issue,
                'subtotal' => (float) $product->discount_price * $qty,
            ];
        })->filter()->values();
    }

    /** Menggabungkan keranjang tamu (session) ke keranjang database setelah login. */
    public function mergeSessionInto(User $user): void
    {
        $guest = (array) session('cart', []);
        session()->forget('cart');

        if (! $user->isCustomer() || $guest === []) {
            return;
        }

        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        $products = Product::with('tenant')->whereIn('id', array_keys($guest))->get()->keyBy('id');

        foreach ($guest as $productId => $qty) {
            $product = $products->get((int) $productId);
            if (! $product || ! $product->isPurchasable()) {
                continue;
            }

            $item = CartItem::firstOrNew(['cart_id' => $cart->id, 'product_id' => $product->id]);
            // Jumlah gabungan tidak boleh melebihi stok
            $item->quantity = min((int) $item->quantity + (int) $qty, $product->stock);
            if ($item->quantity > 0) {
                $item->save();
            }
        }
    }
}
