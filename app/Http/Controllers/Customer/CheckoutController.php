<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Checkout per toko: satu pesanan hanya berisi produk dari satu Tenant.
 * Isi keranjang berasal dari database; harga & stok SELALU dibaca ulang dari database.
 */
class CheckoutController extends Controller
{
    /** Batas waktu pesanan belum dibayar (menit). */
    public const EXPIRE_QRIS_MINUTES = 60;
    public const EXPIRE_CASH_MINUTES = 180;

    public function __construct(private CartService $cart)
    {
    }

    public function show(Tenant $tenant): View|RedirectResponse
    {
        $lines = $this->cart->lines()->filter(fn ($l) => $l->product->tenant_id === $tenant->id)->values();

        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->with('warning', 'Tidak ada produk dari toko ini di keranjang Anda.');
        }
        if (! $tenant->isApproved()) {
            return redirect()->route('cart.index')->with('warning', 'Toko ini sedang tidak melayani pesanan.');
        }
        if ($lines->contains(fn ($l) => ! $l->available)) {
            return redirect()->route('cart.index')->with('warning', 'Ada produk yang stoknya berubah atau sudah tidak tersedia. Perbarui keranjang terlebih dahulu.');
        }

        [$lower, $upper] = $this->pickupWindow($lines->pluck('product'));
        if ($lower->gt($upper)) {
            return redirect()->route('cart.index')->with('warning', 'Jadwal pengambilan produk-produk dari toko ini tidak beririsan. Pesan produknya secara terpisah.');
        }

        return view('customer.checkout', [
            'tenant' => $tenant,
            'lines' => $lines,
            'total' => $lines->sum('subtotal'),
            'qris' => $tenant->paymentMethod()->where('is_active', true)->first(),
            'lower' => $lower,
            'upper' => $upper,
            'defaultPickup' => $lower->copy()->addMinutes(30)->min($upper),
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:'.Order::METHOD_QRIS.','.Order::METHOD_CASH],
            'pickup_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran.',
            'pickup_date.required' => 'Pilih jadwal pengambilan.',
        ]);

        $quantities = $this->tenantQuantities($tenant);
        if ($quantities === []) {
            return redirect()->route('cart.index')->with('warning', 'Tidak ada produk dari toko ini di keranjang Anda.');
        }

        try {
            $order = DB::transaction(fn () => $this->placeOrder($tenant, $quantities, $data));
        } catch (CheckoutException $e) {
            return redirect()->route('cart.index')->with('warning', $e->getMessage());
        }

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Pesanan berhasil dibuat. '.($order->payment_method === Order::METHOD_QRIS
                ? 'Silakan lakukan pembayaran QRIS dan unggah bukti pembayaran.'
                : 'Bayar langsung di toko saat mengambil pesanan.'));
    }

    /** Seluruh proses pembuatan pesanan. Berjalan di dalam satu transaksi database. */
    private function placeOrder(Tenant $tenantInput, array $quantities, array $data): Order
    {
        $tenant = Tenant::whereKey($tenantInput->id)->first();
        if (! $tenant || ! $tenant->isApproved()) {
            throw new CheckoutException('Toko ini sedang tidak melayani pesanan.');
        }

        // Kunci baris produk (urut id agar tidak saling menunggu/deadlock):
        // dua pembeli tidak bisa mengambil stok terakhir secara bersamaan.
        $products = Product::with('tenant')
            ->whereIn('id', array_keys($quantities))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($products->count() !== count($quantities)) {
            throw new CheckoutException('Ada produk di keranjang yang sudah tidak ada. Perbarui keranjang Anda.');
        }

        foreach ($products as $product) {
            $qty = $quantities[$product->id];
            if ($product->tenant_id !== $tenant->id || ! $product->isPurchasable()) {
                throw new CheckoutException('"'.$product->name.'" sudah tidak tersedia. Perbarui keranjang Anda.');
            }
            if ($qty > $product->stock) {
                throw new CheckoutException('Stok "'.$product->name.'" tinggal '.$product->stock.'. Kurangi jumlah pesanan Anda.');
            }
        }

        [$lower, $upper] = $this->pickupWindow($products);
        if ($lower->gt($upper)) {
            throw new CheckoutException('Jadwal pengambilan produk-produk dari toko ini tidak beririsan. Pesan secara terpisah.');
        }

        $pickup = Carbon::parse($data['pickup_date']);
        if ($pickup->lt($lower) || $pickup->gt($upper)) {
            throw ValidationException::withMessages([
                'pickup_date' => 'Jadwal pengambilan harus antara '.$lower->format('d M Y H:i').' dan '.$upper->format('d M Y H:i').'.',
            ]);
        }

        $paymentMethodId = null;
        if ($data['payment_method'] === Order::METHOD_QRIS) {
            $qris = $tenant->paymentMethod()->where('is_active', true)->first();
            if (! $qris) {
                throw ValidationException::withMessages(['payment_method' => 'Toko ini belum menyediakan pembayaran QRIS. Pilih cash di toko.']);
            }
            $paymentMethodId = $qris->id;
        }

        $subtotal = 0;
        foreach ($products as $product) {
            $subtotal += (float) $product->discount_price * $quantities[$product->id];
        }

        $minutes = $data['payment_method'] === Order::METHOD_QRIS ? self::EXPIRE_QRIS_MINUTES : self::EXPIRE_CASH_MINUTES;

        $order = Order::create([
            'order_code' => $this->uniqueCode('order_code', fn () => 'FL-'.now()->format('ymd').'-'.Str::upper(Str::random(5))),
            'user_id' => auth()->id(),
            'tenant_id' => $tenant->id,
            'subtotal' => $subtotal,
            'total_amount' => $subtotal,
            'payment_method' => $data['payment_method'],
            'order_status' => Order::STATUS_PENDING,
            'pickup_code' => $this->uniqueCode('pickup_code', fn () => $this->randomPickupCode()),
            'pickup_date' => $pickup,
            'notes' => $data['notes'] ?? null,
            'expires_at' => now()->addMinutes($minutes),
        ]);

        foreach ($products as $product) {
            $qty = $quantities[$product->id];

            // Snapshot nama & harga saat transaksi, supaya riwayat tetap benar
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $qty,
                'original_price' => $product->original_price,
                'discount_price' => $product->discount_price,
                'subtotal' => (float) $product->discount_price * $qty,
            ]);

            $product->stock -= $qty;
            $product->status = $product->resolveStatus();
            $product->save();
        }

        Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $paymentMethodId,
            'amount' => $subtotal,
            'payment_status' => Payment::STATUS_UNPAID,
        ]);

        // Hapus hanya produk yang sudah dipesan dari keranjang
        Cart::where('user_id', auth()->id())->first()?->items()->whereIn('product_id', $products->pluck('id'))->delete();

        Notification::notify($tenant->user_id, 'Pesanan baru',
            'Pesanan baru '.$order->order_code.' senilai Rp '.number_format($subtotal, 0, ',', '.').' dari '.auth()->user()->name.'.', 'order');

        return $order;
    }

    /** Jendela waktu pengambilan yang berlaku untuk semua produk dalam pesanan. */
    private function pickupWindow($products): array
    {
        $lower = $products->max('pickup_start')->copy();
        if ($lower->lt(now())) {
            $lower = now()->startOfMinute();
        }

        return [$lower, $products->min('pickup_end')->copy()];
    }

    /** @return array<int,int> [product_id => quantity] untuk produk milik toko ini saja */
    private function tenantQuantities(Tenant $tenant): array
    {
        $cart = Cart::where('user_id', auth()->id())->first();
        if (! $cart) {
            return [];
        }

        return $cart->items()
            ->whereHas('product', fn ($p) => $p->where('tenant_id', $tenant->id))
            ->pluck('quantity', 'product_id')
            ->map(fn ($q) => (int) $q)
            ->all();
    }

    private function uniqueCode(string $column, \Closure $make): string
    {
        do {
            $code = $make();
        } while (Order::where($column, $code)->exists());

        return $code;
    }

    /** 6 karakter tanpa huruf/angka yang mirip (0/O, 1/I). */
    private function randomPickupCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $code;
    }
}
