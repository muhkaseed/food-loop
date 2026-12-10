<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Tenant $tenant;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $this->category = Category::create(['name' => 'Roti', 'slug' => 'roti']);
        $this->tenant = $this->makeTenant();
        $this->customer = User::factory()->create(['role' => 'customer', 'phone' => '081234567890']);
    }

    private function makeTenant(string $status = 'approved', string $name = 'Toko Roti'): Tenant
    {
        $user = User::factory()->create(['role' => 'tenant']);

        return Tenant::create([
            'user_id' => $user->id, 'store_name' => $name, 'slug' => 'toko-'.$user->id,
            'address' => 'Jl. A', 'city' => 'Surabaya', 'district' => 'Gubeng', 'verification_status' => $status,
        ]);
    }

    private function makeProduct(?Tenant $tenant = null, array $over = []): Product
    {
        return Product::create(array_merge([
            'tenant_id' => ($tenant ?? $this->tenant)->id, 'category_id' => $this->category->id, 'name' => 'Roti Sisa',
            'slug' => 'roti-'.uniqid(), 'original_price' => 10000, 'discount_price' => 5000,
            'stock' => 10, 'initial_stock' => 10, 'pickup_start' => now()->subHour(), 'pickup_end' => now()->addHours(5),
        ], $over))->fresh();
    }

    private function addQris(?Tenant $tenant = null): PaymentMethod
    {
        return PaymentMethod::create(['tenant_id' => ($tenant ?? $this->tenant)->id, 'method_type' => 'qris', 'qris_image' => 'qris/x.png', 'is_active' => true]);
    }

    private function checkoutData(array $over = []): array
    {
        return array_merge(['payment_method' => 'cash_at_store', 'pickup_date' => now()->addHour()->format('Y-m-d\TH:i')], $over);
    }

    private function placeOrder(Product $p, int $qty = 2, array $over = []): Order
    {
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => $qty]);
        $this->post(route('checkout.store', $p->tenant_id), $this->checkoutData($over));

        return Order::latest('id')->firstOrFail();
    }

    // ---------- Katalog ----------
    public function test_katalog_hanya_menampilkan_produk_yang_bisa_dibeli(): void
    {
        $ok = $this->makeProduct(null, ['name' => 'Produk Aman']);
        $this->makeProduct(null, ['name' => 'Produk Habis', 'stock' => 0, 'status' => 'sold_out']);
        $this->makeProduct(null, ['name' => 'Produk Nonaktif', 'status' => 'inactive']);
        $this->makeProduct(null, ['name' => 'Produk Lewat', 'pickup_end' => now()->subMinute()]);
        $this->makeProduct(null, ['name' => 'Produk Basi', 'expiry_date' => now()->subDay()->toDateString()]);
        $this->makeProduct($this->makeTenant('pending', 'Toko Baru'), ['name' => 'Produk Toko Pending']);
        $this->makeProduct($this->makeTenant('suspended', 'Toko Suspend'), ['name' => 'Produk Toko Suspend']);

        $r = $this->get('/products')->assertOk();
        $r->assertSee('Produk Aman');
        foreach (['Habis', 'Nonaktif', 'Lewat', 'Basi', 'Toko Pending', 'Toko Suspend'] as $x) {
            $r->assertDontSee('Produk '.$x);
        }
        $this->assertSame($ok->id, Product::purchasable()->first()->id);
    }

    public function test_pencarian_filter_dan_urutan(): void
    {
        $cat2 = Category::create(['name' => 'Minuman', 'slug' => 'minuman']);
        $this->makeProduct(null, ['name' => 'Donat Cokelat', 'discount_price' => 3000]);
        $this->makeProduct(null, ['name' => 'Kopi Susu', 'category_id' => $cat2->id, 'discount_price' => 9000]);
        $this->makeProduct(null, ['name' => 'Roti Tawar', 'discount_price' => 6000]);

        $this->get('/products?q=donat')->assertSee('Donat Cokelat')->assertDontSee('Kopi Susu');
        $this->get('/products?category=minuman')->assertSee('Kopi Susu')->assertDontSee('Donat Cokelat');
        $this->get('/products?min_price=5000&max_price=7000')->assertSee('Roti Tawar')->assertDontSee('Donat Cokelat')->assertDontSee('Kopi Susu');
        $this->get('/products?sort=termurah')->assertSeeInOrder(['Donat Cokelat', 'Roti Tawar', 'Kopi Susu']);
        $this->get('/products?sort=termahal')->assertSeeInOrder(['Kopi Susu', 'Roti Tawar', 'Donat Cokelat']);
        $this->get('/products?sort=ngawur&min_price=abc')->assertOk();
        $this->get('/products?q=tidakada')->assertSee('Tidak ada produk');
    }

    public function test_detail_produk_dan_404_untuk_yang_tidak_boleh_terlihat(): void
    {
        $p = $this->makeProduct(null, ['name' => 'Roti Detail']);
        $this->get('/products/'.$p->slug)->assertOk()->assertSee('Roti Detail')->assertSee('Tambah ke Keranjang');

        $off = $this->makeProduct(null, ['status' => 'inactive']);
        $this->get('/products/'.$off->slug)->assertNotFound();

        $pending = $this->makeProduct($this->makeTenant('pending'));
        $this->get('/products/'.$pending->slug)->assertNotFound();

        $soldOut = $this->makeProduct(null, ['stock' => 0, 'status' => 'sold_out']);
        $this->get('/products/'.$soldOut->slug)->assertOk()->assertSee('tidak dapat dibeli')->assertDontSee('Tambah ke Keranjang');

        $past = $this->makeProduct(null, ['pickup_end' => now()->subMinute()]);
        $this->get('/products/'.$past->slug)->assertOk()->assertDontSee('Tambah ke Keranjang');
        $this->assertSame('expired', $past->fresh()->status);
    }

    public function test_detail_toko(): void
    {
        $this->makeProduct(null, ['name' => 'Roti Toko']);
        $this->get('/stores/'.$this->tenant->slug)->assertOk()->assertSee('Toko Roti')->assertSee('Roti Toko');
        $this->get('/stores/'.$this->makeTenant('pending')->slug)->assertNotFound();
        $this->get('/stores/tidak-ada')->assertNotFound();
    }

    public function test_beranda_menampilkan_produk_dan_toko(): void
    {
        $this->makeProduct(null, ['name' => 'Roti Beranda']);
        $this->get('/')->assertOk()->assertSee('Roti Beranda')->assertSee('Toko Roti')->assertSee('Roti'); // kategori
    }

    // ---------- Keranjang ----------
    public function test_tamu_bisa_memakai_keranjang_session_dan_digabung_saat_login(): void
    {
        $p = $this->makeProduct();
        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 3])->assertSessionHas('success');
        $this->assertSame([$p->id => 3], session('cart'));
        $this->get('/cart')->assertOk()->assertSee('Roti Sisa')->assertSee('Masuk untuk checkout');

        $this->post('/login', ['email' => $this->customer->email, 'password' => 'password']);
        $this->assertSame(3, $this->customer->cart->items()->first()->quantity);
        $this->assertEmpty(session('cart', []));
    }

    public function test_keranjang_tamu_digabung_saat_registrasi(): void
    {
        $p = $this->makeProduct();
        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 2]);
        $this->post('/register', [
            'name' => 'Budi', 'email' => 'budi@example.com', 'phone' => '081234567891',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);
        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame(2, $user->cart->items()->first()->quantity);
    }

    public function test_penggabungan_keranjang_dibatasi_stok(): void
    {
        $p = $this->makeProduct(null, ['stock' => 2]);
        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 2]);
        $p->update(['stock' => 1]);
        $this->post('/login', ['email' => $this->customer->email, 'password' => 'password']);
        $this->assertSame(1, $this->customer->cart->items()->first()->quantity);
    }

    public function test_keranjang_ditolak_melebihi_stok_dan_produk_tidak_tersedia(): void
    {
        $this->actingAs($this->customer);
        $p = $this->makeProduct(null, ['stock' => 3]);

        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 4])->assertSessionHas('warning');
        $this->assertSame(0, $this->customer->cart?->items()->count() ?? 0);

        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 2]);
        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 2])->assertSessionHas('warning');
        $this->assertSame(2, $this->customer->fresh()->cart->items()->first()->quantity);

        $this->patch(route('cart.update', $p), ['quantity' => 4])->assertSessionHas('warning');
        $this->patch(route('cart.update', $p), ['quantity' => 3])->assertSessionHas('success');
        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post(route('cart.add'), ['product_id' => 9999, 'quantity' => 1])->assertSessionHasErrors('product_id');

        $off = $this->makeProduct(null, ['status' => 'inactive']);
        $this->post(route('cart.add'), ['product_id' => $off->id, 'quantity' => 1])->assertSessionHas('warning');

        $this->delete(route('cart.remove', $p))->assertSessionHas('success');
        $this->assertSame(0, $this->customer->fresh()->cart->items()->count());
    }

    public function test_tenant_dan_admin_tidak_bisa_memakai_keranjang(): void
    {
        $p = $this->makeProduct();
        foreach ([$this->tenant->user, User::factory()->create(['role' => 'admin'])] as $u) {
            $this->actingAs($u);
            $this->get('/cart')->assertForbidden();
            $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 1])->assertForbidden();
        }
        $this->get('/products/'.$p->slug)->assertOk()->assertDontSee('Tambah ke Keranjang');
    }

    public function test_keranjang_menandai_produk_yang_berubah(): void
    {
        $this->actingAs($this->customer);
        $p = $this->makeProduct(null, ['stock' => 5]);
        $this->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 4]);
        $p->update(['stock' => 2]);
        $this->get('/cart')->assertOk()->assertSee('Perbaiki keranjang');
        $this->get(route('checkout.show', $this->tenant))->assertRedirect(route('cart.index'));
    }

    // ---------- Checkout ----------
    public function test_checkout_wajib_login_dan_role_customer(): void
    {
        $this->get(route('checkout.show', $this->tenant))->assertRedirect('/login');
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData())->assertRedirect('/login');
        $this->actingAs($this->tenant->user)->get(route('checkout.show', $this->tenant))->assertForbidden();
    }

    public function test_checkout_cash_membuat_pesanan_snapshot_dan_mengurangi_stok(): void
    {
        $p = $this->makeProduct(null, ['stock' => 10]);
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 3]);
        $this->get(route('checkout.show', $this->tenant))->assertOk()->assertSee('Buat Pesanan');

        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['notes' => 'Tolong dibungkus']))
            ->assertRedirect();

        $order = Order::with(['items', 'payment'])->firstOrFail();
        $this->assertSame($this->customer->id, $order->user_id);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('cash_at_store', $order->payment_method);
        $this->assertEquals(15000, $order->total_amount);
        $this->assertSame(6, strlen($order->pickup_code));
        $this->assertStringStartsWith('FL-', $order->order_code);
        $this->assertSame('unpaid', $order->payment->payment_status);
        $this->assertEquals(15000, $order->payment->amount);
        $this->assertTrue($order->expires_at->between(now()->addMinutes(170), now()->addMinutes(190)));

        $item = $order->items->first();
        $this->assertSame('Roti Sisa', $item->product_name);
        $this->assertEquals(5000, $item->discount_price);
        $this->assertEquals(10000, $item->original_price);
        $this->assertSame(7, $p->fresh()->stock);
        $this->assertSame(0, $this->customer->cart->items()->count());
        $this->assertSame(1, Notification::where('user_id', $this->tenant->user_id)->count());

        // snapshot tidak ikut berubah saat produk diubah
        $p->update(['discount_price' => 9000, 'name' => 'Roti Baru']);
        $this->get(route('customer.orders.show', $order))->assertSee('Roti Sisa')->assertDontSee('Roti Baru');
    }

    public function test_checkout_qris_batas_bayar_dan_syarat_qris_aktif(): void
    {
        $p = $this->makeProduct();
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 1]);

        // Toko belum punya QRIS
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['payment_method' => 'qris']))
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());
        $this->assertSame(10, $p->fresh()->stock);

        $qris = $this->addQris();
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['payment_method' => 'qris']))->assertRedirect();
        $order = Order::with('payment')->firstOrFail();
        $this->assertSame('qris', $order->payment_method);
        $this->assertSame($qris->id, $order->payment->payment_method_id);
        $this->assertTrue($order->expires_at->between(now()->addMinutes(55), now()->addMinutes(65)));
    }

    public function test_harga_dan_total_dari_browser_diabaikan(): void
    {
        $p = $this->makeProduct();
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 2]);
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData([
            'total_amount' => 1, 'subtotal' => 1, 'price' => 1, 'discount_price' => 1, 'quantity' => 99,
            'order_status' => 'completed', 'payment_status' => 'paid', 'user_id' => 999, 'product_id' => 123,
        ]));
        $order = Order::with('payment')->firstOrFail();
        $this->assertEquals(10000, $order->total_amount);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('unpaid', $order->payment->payment_status);
        $this->assertSame($this->customer->id, $order->user_id);
        $this->assertSame(8, $p->fresh()->stock);
    }

    public function test_validasi_checkout(): void
    {
        $p = $this->makeProduct();
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 1]);

        $this->post(route('checkout.store', $this->tenant), [])->assertSessionHasErrors(['payment_method', 'pickup_date']);
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['payment_method' => 'transfer']))->assertSessionHasErrors('payment_method');
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['notes' => str_repeat('a', 501)]))->assertSessionHasErrors('notes');
        // di luar jadwal pengambilan produk
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['pickup_date' => now()->addDays(3)->format('Y-m-d\TH:i')]))->assertSessionHasErrors('pickup_date');
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['pickup_date' => now()->subDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('pickup_date');
        $this->assertSame(0, Order::count());
        $this->assertSame(10, $p->fresh()->stock);
    }

    public function test_checkout_gagal_jika_stok_berubah_setelah_masuk_keranjang(): void
    {
        $p = $this->makeProduct(null, ['stock' => 5]);
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 4]);
        $p->update(['stock' => 2]);

        $this->post(route('checkout.store', $this->tenant), $this->checkoutData())->assertRedirect(route('cart.index'))->assertSessionHas('warning');
        $this->assertSame(0, Order::count());
        $this->assertSame(2, $p->fresh()->stock);
    }

    public function test_stok_terakhir_hanya_untuk_satu_pembeli(): void
    {
        $p = $this->makeProduct(null, ['stock' => 1]);
        $other = User::factory()->create(['role' => 'customer']);

        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 1]);
        // pembeli kedua sudah memasukkan ke keranjang lebih dulu
        $cart = \App\Models\Cart::create(['user_id' => $other->id]);
        \App\Models\CartItem::create(['cart_id' => $cart->id, 'product_id' => $p->id, 'quantity' => 1]);

        $this->post(route('checkout.store', $this->tenant), $this->checkoutData())->assertRedirect();
        $this->assertSame(0, $p->fresh()->stock);
        $this->assertSame('sold_out', $p->fresh()->status);

        $this->actingAs($other)->post(route('checkout.store', $this->tenant), $this->checkoutData())->assertRedirect(route('cart.index'))->assertSessionHas('warning');
        $this->assertSame(1, Order::count());
        $this->assertSame(0, $p->fresh()->stock);
    }

    public function test_keranjang_multi_toko_menghasilkan_pesanan_terpisah(): void
    {
        $t2 = $this->makeTenant('approved', 'Toko Dua');
        $p1 = $this->makeProduct();
        $p2 = $this->makeProduct($t2, ['name' => 'Kue Dua']);
        $this->actingAs($this->customer);
        $this->post(route('cart.add'), ['product_id' => $p1->id, 'quantity' => 1]);
        $this->post(route('cart.add'), ['product_id' => $p2->id, 'quantity' => 1]);
        $this->get('/cart')->assertSee('Toko Roti')->assertSee('Toko Dua');

        $this->post(route('checkout.store', $this->tenant), $this->checkoutData())->assertRedirect();
        $this->assertSame(1, Order::count());
        $this->assertSame($this->tenant->id, Order::first()->tenant_id);
        // hanya produk toko 1 yang keluar dari keranjang
        $this->assertSame([$p2->id], $this->customer->fresh()->cart->items()->pluck('product_id')->all());

        $this->post(route('checkout.store', $t2), $this->checkoutData())->assertRedirect();
        $this->assertSame(2, Order::count());
        $this->assertSame(2, Order::distinct('tenant_id')->count('tenant_id'));
        $this->assertSame(0, $this->customer->fresh()->cart->items()->count());
    }

    public function test_checkout_toko_tidak_aktif_dan_toko_lain_ditolak(): void
    {
        $p = $this->makeProduct();
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 1]);
        $this->tenant->update(['verification_status' => 'suspended']);

        $this->get(route('checkout.show', $this->tenant))->assertRedirect(route('cart.index'));
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData())->assertRedirect(route('cart.index'))->assertSessionHas('warning');
        $this->assertSame(0, Order::count());

        // checkout toko yang tidak punya produk di keranjang
        $t2 = $this->makeTenant('approved', 'Toko Kosong');
        $this->post(route('checkout.store', $t2), $this->checkoutData())->assertRedirect(route('cart.index'));
        $this->assertSame(0, Order::count());
    }

    public function test_jadwal_pengambilan_tidak_beririsan_ditolak(): void
    {
        $a = $this->makeProduct(null, ['pickup_start' => now()->subHour(), 'pickup_end' => now()->addHour()]);
        $b = $this->makeProduct(null, ['pickup_start' => now()->addHours(3), 'pickup_end' => now()->addHours(5)]);
        $this->actingAs($this->customer);
        $this->post(route('cart.add'), ['product_id' => $a->id, 'quantity' => 1]);
        $this->post(route('cart.add'), ['product_id' => $b->id, 'quantity' => 1]);

        $this->get(route('checkout.show', $this->tenant))->assertRedirect(route('cart.index'));
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData())->assertRedirect(route('cart.index'));
        $this->assertSame(0, Order::count());
    }

    // ---------- Pesanan & pembayaran ----------
    public function test_pesanan_hanya_terlihat_oleh_pemiliknya(): void
    {
        $order = $this->placeOrder($this->makeProduct());
        $this->get(route('customer.orders.show', $order))->assertOk()->assertSee($order->order_code)->assertSee($order->pickup_code);
        $this->get(route('customer.orders.index'))->assertOk()->assertSee($order->order_code);

        $other = User::factory()->create(['role' => 'customer']);
        $this->actingAs($other);
        $this->get(route('customer.orders.show', $order))->assertNotFound();
        $this->get(route('customer.orders.index'))->assertDontSee($order->order_code);
        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->image('b.jpg')])->assertNotFound();
        $this->get(route('customer.orders.proof', $order))->assertNotFound();

        $this->actingAs($this->tenant->user)->get(route('customer.orders.show', $order))->assertForbidden();
    }

    public function test_tab_aktif_dan_riwayat(): void
    {
        $o = $this->placeOrder($this->makeProduct());
        $this->get(route('customer.orders.index'))->assertSee($o->order_code);
        $this->get(route('customer.orders.index', ['tab' => 'history']))->assertDontSee($o->order_code);
        $o->update(['order_status' => 'completed']);
        $this->get(route('customer.orders.index'))->assertDontSee($o->order_code);
        $this->get(route('customer.orders.index', ['tab' => 'history']))->assertSee($o->order_code);
    }

    public function test_unggah_bukti_qris(): void
    {
        $this->addQris();
        $order = $this->placeOrder($this->makeProduct(), 1, ['payment_method' => 'qris']);
        $this->get(route('customer.orders.show', $order))->assertSee('Kirim Bukti Pembayaran');

        $this->post(route('customer.orders.proof.store', $order), [])->assertSessionHasErrors('proof');
        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('proof');
        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->image('big.jpg')->size(3000)])->assertSessionHasErrors('proof');
        $this->assertSame('unpaid', $order->payment->fresh()->payment_status);

        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->image('bukti.png')])->assertSessionHas('success');
        $payment = $order->payment->fresh();
        $this->assertSame('waiting_verification', $payment->payment_status);
        Storage::disk('local')->assertExists($payment->proof_image);
        Storage::disk('public')->assertMissing($payment->proof_image);
        $this->assertSame(2, Notification::where('user_id', $this->tenant->user_id)->count()); // pesanan baru + bukti masuk

        // sudah menunggu verifikasi: tidak bisa unggah lagi
        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->image('lagi.png')])->assertSessionHas('warning');
        $this->get(route('customer.orders.proof', $order))->assertOk();
    }

    public function test_unggah_ulang_setelah_ditolak_dan_bukti_lama_dihapus(): void
    {
        $this->addQris();
        $order = $this->placeOrder($this->makeProduct(), 1, ['payment_method' => 'qris']);
        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->image('a.png')]);
        $old = $order->payment->fresh()->proof_image;
        $order->payment->update(['payment_status' => 'rejected', 'rejection_reason' => 'Nominal salah']);

        $this->get(route('customer.orders.show', $order))->assertSee('Nominal salah');
        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->image('b.png')])->assertSessionHas('success');
        $p = $order->payment->fresh();
        $this->assertSame('waiting_verification', $p->payment_status);
        $this->assertNull($p->rejection_reason);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($p->proof_image);
    }

    public function test_bukti_tidak_diterima_untuk_cash_lunas_atau_pesanan_selesai(): void
    {
        $cash = $this->placeOrder($this->makeProduct());
        $this->post(route('customer.orders.proof.store', $cash), ['proof' => UploadedFile::fake()->image('a.png')])->assertSessionHas('warning');
        $this->assertNull($cash->payment->fresh()->proof_image);

        $this->addQris();
        $q = $this->placeOrder($this->makeProduct(), 1, ['payment_method' => 'qris']);
        $q->payment->update(['payment_status' => 'paid']);
        $this->post(route('customer.orders.proof.store', $q), ['proof' => UploadedFile::fake()->image('a.png')])->assertSessionHas('warning');
        $this->assertNull($q->payment->fresh()->proof_image);

        $q2 = $this->placeOrder($this->makeProduct(), 1, ['payment_method' => 'qris']);
        $q2->update(['order_status' => 'cancelled']);
        $this->post(route('customer.orders.proof.store', $q2), ['proof' => UploadedFile::fake()->image('a.png')])->assertSessionHas('warning');
    }

    public function test_pesanan_kedaluwarsa_mengembalikan_stok_saat_dibuka(): void
    {
        $p = $this->makeProduct(null, ['stock' => 5]);
        $order = $this->placeOrder($p, 2);
        $this->assertSame(3, $p->fresh()->stock);

        $order->update(['expires_at' => now()->subMinute()]);
        $this->get(route('customer.orders.show', $order))->assertOk();
        $this->assertSame('expired', $order->fresh()->order_status);
        $this->assertSame(5, $p->fresh()->stock);
        $this->get(route('customer.orders.index', ['tab' => 'history']))->assertSee($order->order_code);
    }

    // ---------- Profil & notifikasi ----------
    public function test_profil_dan_password(): void
    {
        $this->actingAs($this->customer);
        $this->get(route('customer.profile.edit'))->assertOk();

        $this->put(route('customer.profile.update'), ['name' => 'Nama Baru', 'phone' => '081299998888'])->assertSessionHas('success');
        $this->assertSame('Nama Baru', $this->customer->fresh()->name);
        $this->put(route('customer.profile.update'), ['name' => 'X', 'phone' => 'abc'])->assertSessionHasErrors('phone');
        $this->put(route('customer.profile.update'), ['name' => 'X', 'phone' => ''])->assertSessionHasErrors('phone');
        $this->put(route('customer.profile.update'), ['name' => 'X', 'phone' => '081299998888', 'role' => 'admin', 'email' => 'x@x.com']);
        $this->assertSame('customer', $this->customer->fresh()->role);
        $this->assertNotSame('x@x.com', $this->customer->fresh()->email);

        $this->put(route('customer.profile.password'), ['current_password' => 'salah', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])->assertSessionHasErrors('current_password');
        $this->put(route('customer.profile.password'), ['current_password' => 'password', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('passwordbaru1', $this->customer->fresh()->password));
    }

    public function test_notifikasi_dan_badge_navbar(): void
    {
        Notification::notify($this->customer->id, 'Pesanan dikonfirmasi', 'Pesanan Anda dikonfirmasi toko.', 'order');
        Notification::notify($this->tenant->user_id, 'Rahasia toko', 'Bukan untuk customer.', 'order');
        $this->actingAs($this->customer);

        $this->get('/')->assertSee('fl-count', false);
        $this->get(route('customer.notifications.index'))->assertOk()->assertSee('Pesanan dikonfirmasi')->assertSee('Baru')->assertDontSee('Rahasia toko');
        $this->assertSame(0, $this->customer->notifications()->where('is_read', false)->count());
        $this->get(route('customer.notifications.index'))->assertDontSee('>Baru<', false);

        Notification::notify($this->customer->id, 'Lagi', 'Pesan lain', 'order');
        $this->post(route('customer.notifications.readAll'))->assertSessionHas('success');
        $this->assertSame(0, $this->customer->notifications()->where('is_read', false)->count());
        $this->assertSame(1, $this->tenant->user->notifications()->where('is_read', false)->count());
    }

    public function test_dashboard_customer(): void
    {
        $this->placeOrder($this->makeProduct());
        $this->get(route('customer.dashboard'))->assertOk()->assertSee('Pesanan aktif')->assertSee('Toko Roti');
    }

    // ---------- Alur lengkap ----------
    public function test_alur_lengkap_customer_dan_tenant(): void
    {
        $this->addQris();
        $p = $this->makeProduct(null, ['stock' => 4]);

        $this->get('/products/'.$p->slug)->assertOk();
        $this->actingAs($this->customer)->post(route('cart.add'), ['product_id' => $p->id, 'quantity' => 2]);
        $this->post(route('checkout.store', $this->tenant), $this->checkoutData(['payment_method' => 'qris']));
        $order = Order::firstOrFail();
        $this->post(route('customer.orders.proof.store', $order), ['proof' => UploadedFile::fake()->image('b.png')]);

        // Tenant memverifikasi pembayaran lalu memproses pesanan
        $this->actingAs($this->tenant->user);
        $this->post(route('tenant.payments.approve', $order))->assertSessionHas('success');
        foreach (['confirmed', 'preparing', 'ready_for_pickup', 'completed'] as $s) {
            $this->post(route('tenant.orders.status', $order), ['status' => $s]);
        }
        $order->refresh();
        $this->assertSame('completed', $order->order_status);
        $this->assertSame('paid', $order->payment->payment_status);
        $this->assertSame(2, $p->fresh()->stock);

        $this->actingAs($this->customer)->get(route('customer.orders.index', ['tab' => 'history']))->assertSee($order->order_code);
        $this->get(route('customer.notifications.index'))->assertOk();
    }
}
