<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index(): View
    {
        $this->cart->ensureAllowed();

        $groups = $this->cart->lines()
            ->groupBy(fn ($line) => $line->product->tenant_id)
            ->map(fn ($lines) => (object) [
                'tenant' => $lines->first()->product->tenant,
                'lines' => $lines,
                'total' => $lines->where('available', true)->sum('subtotal'),
                'ready' => $lines->every(fn ($l) => $l->available) && $lines->first()->product->tenant->isApproved(),
            ]);

        return view('customer.cart', ['groups' => $groups]);
    }

    public function add(Request $request): RedirectResponse
    {
        $this->cart->ensureAllowed();

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'quantity.min' => 'Jumlah minimal 1.',
            'quantity.integer' => 'Jumlah harus berupa angka.',
        ]);

        $product = Product::with('tenant')->findOrFail($data['product_id']);

        if (! $product->isPurchasable()) {
            return back()->with('warning', 'Produk ini sudah tidak tersedia.');
        }

        $existing = $this->cart->quantityOf($product->id);
        $newTotal = $existing + $data['quantity'];

        if ($newTotal > $product->stock) {
            $msg = 'Stok "'.$product->name.'" hanya '.$product->stock.'.';
            if ($existing > 0) {
                $msg .= ' Di keranjang Anda sudah ada '.$existing.'.';
            }

            return back()->with('warning', $msg);
        }

        $this->cart->set($product->id, $newTotal);

        return back()->with('success', '"'.$product->name.'" ditambahkan ke keranjang.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->cart->ensureAllowed();

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], ['quantity.min' => 'Jumlah minimal 1. Gunakan tombol hapus untuk mengeluarkan produk.']);

        abort_unless($this->cart->quantityOf($product->id) > 0, 404);

        if ($data['quantity'] > $product->stock) {
            return back()->with('warning', 'Stok "'.$product->name.'" hanya '.$product->stock.'.');
        }

        $this->cart->set($product->id, $data['quantity']);

        return back()->with('success', 'Jumlah diperbarui.');
    }

    public function remove(Product $product): RedirectResponse
    {
        $this->cart->ensureAllowed();
        $this->cart->remove($product->id);

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }
}
