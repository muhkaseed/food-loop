<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $this->category = Category::create(['name' => 'Roti', 'slug' => 'roti']);
        $this->tenant = $this->makeTenant();
        $this->actingAs($this->tenant->user);
    }

    private function makeTenant(string $status = 'approved', string $name = 'Toko Saya'): Tenant
    {
        $user = User::factory()->create(['role' => 'tenant']);

        return Tenant::create([
            'user_id' => $user->id, 'store_name' => $name, 'slug' => 'toko-'.$user->id,
            'address' => 'Jl. A', 'province' => 'Jawa Timur', 'city' => 'Surabaya', 'district' => 'Gubeng',
            'verification_status' => $status,
        ]);
    }

    private function makeProduct(?Tenant $tenant = null, array $over = []): Product
    {
        return Product::create(array_merge([
            'tenant_id' => ($tenant ?? $this->tenant)->id, 'category_id' => $this->category->id, 'name' => 'Roti Sisa',
            'slug' => 'roti-'.uniqid(), 'original_price' => 10000, 'discount_price' => 5000,
            'stock' => 10, 'initial_stock' => 10, 'pickup_start' => now()->subHour(), 'pickup_end' => now()->addHours(5),
        ], $over));
    }

    private function makeOrder(Product $product, string $method = 'cash_at_store', string $payStatus = 'unpaid', string $orderStatus = 'pending', int $qty = 2, ?Tenant $tenant = null): Order
    {
        $tenant ??= $this->tenant;
        $customer = User::factory()->create(['role' => 'customer']);
        $total = $product->discount_price * $qty;

        $order = Order::create([
            'order_code' => 'FL-'.uniqid(), 'user_id' => $customer->id, 'tenant_id' => $tenant->id,
            'subtotal' => $total, 'total_amount' => $total, 'payment_method' => $method,
            'order_status' => $orderStatus, 'pickup_code' => strtoupper(substr(uniqid(), -6)),
            'expires_at' => now()->addHour(),
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => $qty, 'original_price' => $product->original_price,
            'discount_price' => $product->discount_price, 'subtotal' => $total,
        ]);
        // stok sudah berkurang saat pesanan dibuat (seperti checkout nanti)
        $product->decrement('stock', $qty);
        Payment::create([
            'order_id' => $order->id, 'amount' => $total, 'payment_status' => $payStatus,
            'proof_image' => $payStatus === 'waiting_verification' ? 'payment-proofs/bukti.jpg' : null,
        ]);

        return $order->fresh();
    }

    private function productPayload(array $over = []): array
    {
        return array_merge([
            'name' => 'Donat Cokelat', 'category_id' => $this->category->id, 'description' => 'Enak',
            'original_price' => 12000, 'discount_price' => 6000, 'stock' => 8,
            'pickup_start' => now()->addHour()->format('Y-m-d\TH:i'),
            'pickup_end' => now()->addHours(6)->format('Y-m-d\TH:i'),
            'is_listed' => 1,
            'images' => [UploadedFile::fake()->image('a.jpg', 600, 400), UploadedFile::fake()->image('b.png', 600, 400)],
        ], $over);
    }

    // ---------- Akses ----------
    public function test_halaman_tenant_ditolak_untuk_customer_dan_admin(): void
    {
        $urls = ['/tenant/dashboard', '/tenant/profile', '/tenant/qris', '/tenant/products', '/tenant/products/create',
            '/tenant/stock', '/tenant/orders', '/tenant/payments', '/tenant/sales', '/tenant/settings'];

        foreach ([User::factory()->create(['role' => 'customer']), User::factory()->create(['role' => 'admin'])] as $user) {
            $this->actingAs($user);
            foreach ($urls as $url) {
                $this->get($url)->assertForbidden();
            }
        }
    }

    public function test_tenant_belum_disetujui_hanya_bisa_status_dan_pengaturan(): void
    {
        $pending = $this->makeTenant('pending', 'Toko Pending');
        $this->actingAs($pending->user);

        foreach (['/tenant/dashboard', '/tenant/profile', '/tenant/qris', '/tenant/products', '/tenant/products/create',
            '/tenant/stock', '/tenant/orders', '/tenant/payments', '/tenant/sales'] as $url) {
            $this->get($url)->assertRedirect(route('tenant.status'));
        }
        $this->post('/tenant/products', $this->productPayload())->assertRedirect(route('tenant.status'));
        $this->assertSame(0, Product::count());

        $this->get('/tenant/status')->assertOk();
        $this->get('/tenant/settings')->assertOk();
    }

    public function test_semua_halaman_tenant_disetujui_dapat_dibuka(): void
    {
        foreach (['/tenant/dashboard', '/tenant/profile', '/tenant/qris', '/tenant/products', '/tenant/products/create',
            '/tenant/stock', '/tenant/orders', '/tenant/payments', '/tenant/sales', '/tenant/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---------- Profil & dokumen ----------
    public function test_ubah_profil_toko(): void
    {
        $this->put('/tenant/profile', [
            'store_name' => 'Toko Baru', 'address' => 'Jl. Baru', 'province' => 'Jatim', 'city' => 'Malang', 'district' => 'Klojen',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Toko Baru', $this->tenant->fresh()->store_name);

        $this->put('/tenant/profile', ['store_name' => ''])->assertSessionHasErrors(['store_name', 'address']);
    }

    public function test_upload_dokumen_toko(): void
    {
        $this->post('/tenant/profile/documents', ['document_type' => 'storefront', 'file' => UploadedFile::fake()->image('d1.jpg')]);
        $first = $this->tenant->documents()->where('document_type', 'storefront')->first();
        Storage::disk('public')->assertExists($first->file_path);

        // foto depan diganti, bukan ditambah
        $this->post('/tenant/profile/documents', ['document_type' => 'storefront', 'file' => UploadedFile::fake()->image('d2.jpg')]);
        $this->assertSame(1, $this->tenant->documents()->where('document_type', 'storefront')->count());
        Storage::disk('public')->assertMissing($first->file_path);

        // validasi
        $this->post('/tenant/profile/documents', ['document_type' => 'storefront', 'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('file');
        $this->post('/tenant/profile/documents', ['document_type' => 'rahasia', 'file' => UploadedFile::fake()->image('d.jpg')])
            ->assertSessionHasErrors('document_type');
    }

    public function test_foto_tambahan_dibatasi_dan_hanya_foto_tambahan_yang_bisa_dihapus(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/tenant/profile/documents', ['document_type' => 'other', 'file' => UploadedFile::fake()->image("o{$i}.jpg")]);
        }
        $this->post('/tenant/profile/documents', ['document_type' => 'other', 'file' => UploadedFile::fake()->image('o6.jpg')])
            ->assertSessionHasErrors('file');
        $this->assertSame(5, $this->tenant->documents()->count());

        $other = $this->tenant->documents()->first();
        $this->delete(route('tenant.profile.documents.destroy', $other));
        $this->assertSame(4, $this->tenant->documents()->count());

        $front = $this->tenant->documents()->create(['document_type' => 'storefront', 'file_path' => 'x.jpg']);
        $this->delete(route('tenant.profile.documents.destroy', $front));
        $this->assertDatabaseHas('tenant_documents', ['id' => $front->id]);
    }

    public function test_tidak_bisa_menghapus_dokumen_toko_lain(): void
    {
        $other = $this->makeTenant('approved', 'Toko Lain');
        $doc = $other->documents()->create(['document_type' => 'other', 'file_path' => 'x.jpg']);

        $this->delete(route('tenant.profile.documents.destroy', $doc))->assertNotFound();
        $this->assertDatabaseHas('tenant_documents', ['id' => $doc->id]);
    }

    // ---------- QRIS ----------
    public function test_qris_wajib_gambar_lalu_bisa_diubah_dan_dinonaktifkan(): void
    {
        $this->put('/tenant/qris', ['account_name' => 'Budi'])->assertSessionHasErrors('qris_image');
        $this->put('/tenant/qris', ['qris_image' => UploadedFile::fake()->create('q.pdf', 10, 'application/pdf')])->assertSessionHasErrors('qris_image');
        $this->put('/tenant/qris', ['qris_image' => UploadedFile::fake()->image('q.png')->size(3000)])->assertSessionHasErrors('qris_image');

        $this->put('/tenant/qris', ['qris_image' => UploadedFile::fake()->image('q.png'), 'account_name' => 'Budi', 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $qris = $this->tenant->fresh()->paymentMethod;
        Storage::disk('public')->assertExists($qris->qris_image);
        $this->assertTrue($qris->is_active);

        // tanpa gambar baru: gambar lama tetap, status berubah
        $this->put('/tenant/qris', ['account_name' => 'Budi S', 'is_active' => 0])->assertSessionHasNoErrors();
        $qris->refresh();
        $this->assertFalse($qris->is_active);
        Storage::disk('public')->assertExists($qris->qris_image);

        // ganti gambar: file lama dihapus, tetap satu data
        $old = $qris->qris_image;
        $this->put('/tenant/qris', ['qris_image' => UploadedFile::fake()->image('q2.jpg'), 'is_active' => 1]);
        Storage::disk('public')->assertMissing($old);
        $this->assertSame(1, PaymentMethod::where('tenant_id', $this->tenant->id)->count());
    }

    // ---------- Produk ----------
    public function test_tambah_produk_berhasil(): void
    {
        $this->post('/tenant/products', $this->productPayload())->assertRedirect(route('tenant.products.index'));

        $p = Product::first();
        $this->assertSame($this->tenant->id, $p->tenant_id);
        $this->assertSame(8, $p->stock);
        $this->assertSame(8, $p->initial_stock);
        $this->assertSame('active', $p->status);
        $this->assertCount(2, $p->images);
        $this->assertSame(1, $p->images->where('is_primary', true)->count());
        foreach ($p->images as $img) {
            Storage::disk('public')->assertExists($img->image_path);
        }
    }

    public function test_tenant_id_dan_status_tidak_bisa_dimanipulasi_dari_form(): void
    {
        $other = $this->makeTenant('approved', 'Toko Lain');
        $this->post('/tenant/products', $this->productPayload(['tenant_id' => $other->id, 'status' => 'sold_out', 'initial_stock' => 999]));

        $p = Product::first();
        $this->assertSame($this->tenant->id, $p->tenant_id);
        $this->assertSame('active', $p->status);
        $this->assertSame(8, $p->initial_stock);
    }

    public function test_validasi_produk(): void
    {
        $this->post('/tenant/products', $this->productPayload(['discount_price' => 12000]))->assertSessionHasErrors('discount_price');
        $this->post('/tenant/products', $this->productPayload(['discount_price' => 15000]))->assertSessionHasErrors('discount_price');
        $this->post('/tenant/products', $this->productPayload(['stock' => -1]))->assertSessionHasErrors('stock');
        $this->post('/tenant/products', $this->productPayload(['stock' => 'banyak']))->assertSessionHasErrors('stock');
        $this->post('/tenant/products', $this->productPayload(['category_id' => 9999]))->assertSessionHasErrors('category_id');
        $this->post('/tenant/products', $this->productPayload(['expiry_date' => now()->subDay()->toDateString()]))->assertSessionHasErrors('expiry_date');
        $this->post('/tenant/products', $this->productPayload(['production_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('production_date');
        $this->post('/tenant/products', $this->productPayload([
            'production_date' => now()->toDateString(), 'expiry_date' => now()->addDay()->toDateString(),
        ]))->assertSessionHasNoErrors();
        $this->post('/tenant/products', $this->productPayload([
            'pickup_start' => now()->addHours(5)->format('Y-m-d\TH:i'), 'pickup_end' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('pickup_end');
        $this->post('/tenant/products', $this->productPayload([
            'pickup_start' => now()->subHours(5)->format('Y-m-d\TH:i'), 'pickup_end' => now()->subHours(2)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('pickup_end');

        $this->assertSame(1, Product::count()); // hanya yang valid
    }

    public function test_validasi_foto_produk(): void
    {
        $this->post('/tenant/products', $this->productPayload(['images' => []]))->assertSessionHasErrors('images');
        $this->post('/tenant/products', $this->productPayload(['images' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]]))->assertSessionHasErrors('images.0');
        $this->post('/tenant/products', $this->productPayload(['images' => [UploadedFile::fake()->image('a.jpg')->size(3000)]]))->assertSessionHasErrors('images.0');
        $six = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 6));
        $this->post('/tenant/products', $this->productPayload(['images' => $six]))->assertSessionHasErrors('images');
        $this->assertSame(0, Product::count());
    }

    public function test_produk_tidak_ditampilkan_menjadi_inactive_dan_stok_nol_menjadi_habis(): void
    {
        $this->post('/tenant/products', $this->productPayload(['name' => 'Tersembunyi', 'is_listed' => 0]));
        $this->post('/tenant/products', $this->productPayload(['name' => 'Kosong', 'stock' => 0]));

        $this->assertSame('inactive', Product::where('name', 'Tersembunyi')->first()->status);
        $this->assertSame('sold_out', Product::where('name', 'Kosong')->first()->status);
    }

    public function test_ubah_produk_dan_foto(): void
    {
        $this->post('/tenant/products', $this->productPayload());
        $p = Product::first();
        [$a, $b] = $p->images->all();

        // hapus foto a, jadikan b utama, tambah 1 foto baru
        $this->put(route('tenant.products.update', $p), $this->productPayload([
            'name' => 'Donat Baru', 'stock' => 20, 'images' => [UploadedFile::fake()->image('c.jpg')],
            'delete_images' => [$a->id], 'primary_image' => $b->id,
        ]))->assertRedirect(route('tenant.products.index'));

        $p->refresh()->load('images');
        $this->assertSame('Donat Baru', $p->name);
        $this->assertSame(20, $p->initial_stock); // stok melebihi stok awal -> stok awal ikut naik
        $this->assertCount(2, $p->images);
        $this->assertSame($b->id, $p->images->firstWhere('is_primary', true)->id);
        Storage::disk('public')->assertMissing($a->image_path);
    }

    public function test_produk_tidak_boleh_kehilangan_semua_foto(): void
    {
        $this->post('/tenant/products', $this->productPayload(['images' => [UploadedFile::fake()->image('a.jpg')]]));
        $p = Product::first();

        $this->put(route('tenant.products.update', $p), $this->productPayload(['images' => [], 'delete_images' => [$p->images->first()->id]]))
            ->assertSessionHasErrors('images');
        $this->assertCount(1, $p->fresh()->images);
    }

    public function test_foto_produk_lain_tidak_bisa_dihapus_atau_dijadikan_utama(): void
    {
        $this->post('/tenant/products', $this->productPayload(['images' => [UploadedFile::fake()->image('a.jpg')]]));
        $mine = Product::first();

        $otherProduct = $this->makeProduct($this->makeTenant('approved', 'Toko Lain'));
        $foreign = ProductImage::create(['product_id' => $otherProduct->id, 'image_path' => 'product-images/x.jpg', 'is_primary' => true]);

        $this->put(route('tenant.products.update', $mine), $this->productPayload([
            'images' => [UploadedFile::fake()->image('n.jpg')], 'delete_images' => [$foreign->id], 'primary_image' => $foreign->id,
        ]));

        $this->assertDatabaseHas('product_images', ['id' => $foreign->id, 'is_primary' => true]);
        $this->assertSame(1, $mine->fresh()->images()->where('is_primary', true)->count());
        $this->assertTrue($mine->fresh()->images()->where('is_primary', true)->where('id', '!=', $foreign->id)->exists());
    }

    public function test_tenant_tidak_bisa_mengelola_produk_toko_lain(): void
    {
        $theirs = $this->makeProduct($this->makeTenant('approved', 'Toko Lain'), ['name' => 'Milik Lain']);

        $this->get(route('tenant.products.edit', $theirs))->assertNotFound();
        $this->put(route('tenant.products.update', $theirs), $this->productPayload(['name' => 'Dibajak']))->assertNotFound();
        $this->put(route('tenant.stock.update', $theirs), ['stock' => 999])->assertNotFound();
        $this->delete(route('tenant.products.destroy', $theirs))->assertNotFound();

        $theirs->refresh();
        $this->assertSame('Milik Lain', $theirs->name);
        $this->assertSame(10, $theirs->stock);

        $this->get('/tenant/products')->assertDontSee('Milik Lain');
    }

    public function test_hapus_produk(): void
    {
        $this->post('/tenant/products', $this->productPayload());
        $p = Product::first();
        $paths = $p->images->pluck('image_path');

        $this->delete(route('tenant.products.destroy', $p))->assertRedirect(route('tenant.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $p->id]);
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_produk_yang_pernah_dipesan_tidak_bisa_dihapus(): void
    {
        $p = $this->makeProduct();
        $this->makeOrder($p);

        $this->delete(route('tenant.products.destroy', $p));
        $this->assertDatabaseHas('products', ['id' => $p->id]);
    }

    // ---------- Stok ----------
    public function test_kelola_stok_dan_status_otomatis(): void
    {
        $p = $this->makeProduct();

        $this->put(route('tenant.stock.update', $p), ['stock' => 0])->assertSessionHasNoErrors();
        $this->assertSame('sold_out', $p->fresh()->status);

        $this->put(route('tenant.stock.update', $p), ['stock' => 15]);
        $p->refresh();
        $this->assertSame('active', $p->status);
        $this->assertSame(15, $p->initial_stock);

        $this->put(route('tenant.stock.update', $p), ['stock' => -3])->assertSessionHasErrors('stock');
        $this->put(route('tenant.stock.update', $p), ['stock' => 'x'])->assertSessionHasErrors('stock');
        $this->assertSame(15, $p->fresh()->stock);
    }

    public function test_stok_tidak_mengaktifkan_produk_nonaktif_atau_kedaluwarsa(): void
    {
        $inactive = $this->makeProduct(null, ['status' => 'inactive']);
        $expired = $this->makeProduct(null, ['expiry_date' => now()->subDay()->toDateString(), 'status' => 'expired']);

        $this->put(route('tenant.stock.update', $inactive), ['stock' => 5]);
        $this->put(route('tenant.stock.update', $expired), ['stock' => 5]);

        $this->assertSame('inactive', $inactive->fresh()->status);
        $this->assertSame('expired', $expired->fresh()->status);
    }

    // ---------- Aturan produk bisa dibeli ----------
    public function test_aturan_produk_bisa_dibeli(): void
    {
        $ok = $this->makeProduct()->fresh(); // fresh(): muat nilai default dari database (status = active)
        $habis = $this->makeProduct(null, ['stock' => 0, 'status' => 'sold_out']);
        $lewatTanggal = $this->makeProduct(null, ['expiry_date' => now()->subDay()->toDateString()]);
        $lewatAmbil = $this->makeProduct(null, ['pickup_end' => now()->subMinute()]);
        $nonaktif = $this->makeProduct(null, ['status' => 'inactive']);
        $tokoDitangguhkan = $this->makeProduct($this->makeTenant('suspended', 'Toko S'));

        $this->assertTrue($ok->isPurchasable());
        foreach ([$habis, $lewatTanggal, $lewatAmbil, $nonaktif, $tokoDitangguhkan] as $bad) {
            $this->assertFalse($bad->fresh()->isPurchasable(), $bad->name);
        }
        $this->assertSame([$ok->id], Product::purchasable()->pluck('id')->all());
    }

    public function test_mark_expired(): void
    {
        $a = $this->makeProduct(null, ['expiry_date' => now()->subDay()->toDateString()]);
        $b = $this->makeProduct(null, ['pickup_end' => now()->subMinute(), 'stock' => 0, 'status' => 'sold_out']);
        $fine = $this->makeProduct();
        $inactive = $this->makeProduct(null, ['pickup_end' => now()->subMinute(), 'status' => 'inactive']);

        Product::markExpired();

        $this->assertSame('expired', $a->fresh()->status);
        $this->assertSame('expired', $b->fresh()->status);
        $this->assertSame('active', $fine->fresh()->status);
        $this->assertSame('inactive', $inactive->fresh()->status);
    }

    // ---------- Pesanan ----------
    public function test_tenant_hanya_melihat_pesanan_miliknya(): void
    {
        $mine = $this->makeOrder($this->makeProduct());
        $otherTenant = $this->makeTenant('approved', 'Toko Lain');
        $theirs = $this->makeOrder($this->makeProduct($otherTenant), 'cash_at_store', 'unpaid', 'pending', 1, $otherTenant);

        $this->get('/tenant/orders')->assertSee($mine->order_code)->assertDontSee($theirs->order_code);
        $this->get(route('tenant.orders.show', $mine))->assertOk()->assertSee('Roti Sisa');
        $this->get(route('tenant.orders.show', $theirs))->assertNotFound();
        $this->post(route('tenant.orders.status', $theirs), ['status' => 'confirmed'])->assertNotFound();
        $this->post(route('tenant.payments.cash', $theirs))->assertNotFound();
        $this->post(route('tenant.payments.approve', $theirs))->assertNotFound();
        $this->post(route('tenant.payments.reject', $theirs), ['rejection_reason' => 'tes tes'])->assertNotFound();
        $this->get(route('tenant.payments.proof', $theirs))->assertNotFound();
        $this->assertSame('pending', $theirs->fresh()->order_status);
    }

    public function test_alur_status_pesanan_cash(): void
    {
        $order = $this->makeOrder($this->makeProduct());

        $this->post(route('tenant.orders.status', $order), ['status' => 'confirmed']);
        $this->assertSame('confirmed', $order->fresh()->order_status);

        // tidak boleh melompat
        $this->post(route('tenant.orders.status', $order), ['status' => 'completed']);
        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->post(route('tenant.orders.status', $order), ['status' => 'ready_for_pickup']);
        $this->assertSame('confirmed', $order->fresh()->order_status);

        $this->post(route('tenant.orders.status', $order), ['status' => 'preparing']);
        $this->post(route('tenant.orders.status', $order), ['status' => 'ready_for_pickup']);
        $this->assertSame('ready_for_pickup', $order->fresh()->order_status);

        // belum lunas -> tidak bisa selesai
        $this->post(route('tenant.orders.status', $order), ['status' => 'completed']);
        $this->assertSame('ready_for_pickup', $order->fresh()->order_status);

        $this->post(route('tenant.payments.cash', $order));
        $this->post(route('tenant.orders.status', $order), ['status' => 'completed']);
        $this->assertSame('completed', $order->fresh()->order_status);

        // status akhir tidak bisa diubah lagi
        $this->post(route('tenant.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertGreaterThanOrEqual(4, Notification::where('user_id', $order->user_id)->count());
    }

    public function test_status_pesanan_tidak_valid_ditolak(): void
    {
        $order = $this->makeOrder($this->makeProduct());
        $this->post(route('tenant.orders.status', $order), ['status' => 'expired'])->assertSessionHasErrors('status');
        $this->post(route('tenant.orders.status', $order), ['status' => 'ngawur'])->assertSessionHasErrors('status');
        $this->post(route('tenant.orders.status', $order), [])->assertSessionHasErrors('status');
        $this->assertSame('pending', $order->fresh()->order_status);
    }

    public function test_qris_harus_lunas_sebelum_pesanan_dikonfirmasi(): void
    {
        $order = $this->makeOrder($this->makeProduct(), 'qris', 'waiting_verification');

        $this->post(route('tenant.orders.status', $order), ['status' => 'confirmed']);
        $this->assertSame('pending', $order->fresh()->order_status);

        $this->post(route('tenant.payments.approve', $order));
        $this->post(route('tenant.orders.status', $order), ['status' => 'confirmed']);
        $this->assertSame('confirmed', $order->fresh()->order_status);
    }

    public function test_pembatalan_mengembalikan_stok_dan_tidak_dobel(): void
    {
        $p = $this->makeProduct();
        $order = $this->makeOrder($p, 'cash_at_store', 'unpaid', 'pending', 3);
        $this->assertSame(7, $p->fresh()->stock);

        $this->post(route('tenant.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(10, $p->fresh()->stock);

        // dibatalkan lagi -> stok tidak bertambah lagi
        $this->post(route('tenant.orders.status', $order), ['status' => 'cancelled']);
        $this->assertFalse($order->fresh()->releaseStock('cancelled'));
        $this->assertSame(10, $p->fresh()->stock);
    }

    public function test_stok_habis_lalu_kembali_aktif_setelah_pembatalan(): void
    {
        $p = $this->makeProduct(null, ['stock' => 2, 'initial_stock' => 2]);
        $order = $this->makeOrder($p, 'cash_at_store', 'unpaid', 'pending', 2);
        $p->update(['status' => 'sold_out']);

        $this->post(route('tenant.orders.status', $order), ['status' => 'cancelled']);
        $p->refresh();
        $this->assertSame(2, $p->stock);
        $this->assertSame('active', $p->status);
    }

    public function test_pesanan_lunas_tidak_bisa_dibatalkan(): void
    {
        $p = $this->makeProduct();
        $order = $this->makeOrder($p, 'cash_at_store', 'paid', 'confirmed');

        $this->post(route('tenant.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame(8, $p->fresh()->stock);
    }

    // ---------- Pembayaran ----------
    public function test_verifikasi_pembayaran_qris_disetujui(): void
    {
        $order = $this->makeOrder($this->makeProduct(), 'qris', 'waiting_verification');

        $this->post(route('tenant.payments.approve', $order));

        $pay = $order->payment->fresh();
        $this->assertSame('paid', $pay->payment_status);
        $this->assertSame($this->tenant->user_id, $pay->verified_by);
        $this->assertNotNull($pay->verified_at);
        $this->assertSame('pending', $order->fresh()->order_status); // status pesanan terpisah dari pembayaran
        $this->assertSame(1, Notification::where('user_id', $order->user_id)->where('type', 'payment')->count());
    }

    public function test_verifikasi_pembayaran_qris_ditolak_wajib_alasan(): void
    {
        $order = $this->makeOrder($this->makeProduct(), 'qris', 'waiting_verification');

        $this->post(route('tenant.payments.reject', $order), ['rejection_reason' => ''])->assertSessionHasErrors('rejection_reason');
        $this->post(route('tenant.payments.reject', $order), ['rejection_reason' => 'abc'])->assertSessionHasErrors('rejection_reason');
        $this->assertSame('waiting_verification', $order->payment->fresh()->payment_status);

        $this->post(route('tenant.payments.reject', $order), ['rejection_reason' => 'Nominal tidak sesuai.']);
        $pay = $order->payment->fresh();
        $this->assertSame('rejected', $pay->payment_status);
        $this->assertSame('Nominal tidak sesuai.', $pay->rejection_reason);
    }

    public function test_konfirmasi_cash(): void
    {
        $order = $this->makeOrder($this->makeProduct(), 'cash_at_store', 'unpaid');

        $this->post(route('tenant.payments.cash', $order));
        $this->assertSame('paid', $order->payment->fresh()->payment_status);

        // tidak bisa dikonfirmasi dua kali
        $verifiedAt = $order->payment->fresh()->verified_at;
        $this->post(route('tenant.payments.cash', $order));
        $this->assertEquals($verifiedAt, $order->payment->fresh()->verified_at);
    }

    public function test_aksi_pembayaran_yang_tidak_cocok_ditolak(): void
    {
        $qrisUnpaid = $this->makeOrder($this->makeProduct(), 'qris', 'unpaid');
        $cash = $this->makeOrder($this->makeProduct(), 'cash_at_store', 'unpaid');

        $this->post(route('tenant.payments.approve', $qrisUnpaid)); // belum ada bukti
        $this->post(route('tenant.payments.cash', $qrisUnpaid));    // bukan cash
        $this->post(route('tenant.payments.approve', $cash));       // bukan qris & bukan waiting

        $this->assertSame('unpaid', $qrisUnpaid->payment->fresh()->payment_status);
        $this->assertSame('unpaid', $cash->payment->fresh()->payment_status);
    }

    public function test_pembayaran_pesanan_berstatus_akhir_tidak_bisa_diubah(): void
    {
        $order = $this->makeOrder($this->makeProduct(), 'qris', 'waiting_verification', 'cancelled');
        $this->post(route('tenant.payments.approve', $order));
        $this->assertSame('waiting_verification', $order->payment->fresh()->payment_status);
    }

    public function test_bukti_pembayaran_hanya_untuk_tenant_pemilik(): void
    {
        Storage::disk('local')->put('payment-proofs/bukti.jpg', 'isi-gambar');
        $order = $this->makeOrder($this->makeProduct(), 'qris', 'waiting_verification');

        $this->get(route('tenant.payments.proof', $order))->assertOk();

        $this->actingAs($this->makeTenant('approved', 'Toko Lain')->user);
        $this->get(route('tenant.payments.proof', $order))->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'customer']));
        $this->get(route('tenant.payments.proof', $order))->assertForbidden();
    }

    public function test_halaman_verifikasi_pembayaran_per_tab(): void
    {
        $waiting = $this->makeOrder($this->makeProduct(), 'qris', 'waiting_verification');
        $cash = $this->makeOrder($this->makeProduct(), 'cash_at_store', 'unpaid');
        $done = $this->makeOrder($this->makeProduct(), 'cash_at_store', 'paid', 'confirmed');

        $this->get('/tenant/payments')->assertSee($waiting->order_code)->assertDontSee($cash->order_code);
        $this->get('/tenant/payments?tab=cash')->assertSee($cash->order_code)->assertDontSee($waiting->order_code);
        $this->get('/tenant/payments?tab=done')->assertSee($done->order_code)->assertDontSee($cash->order_code);
        $this->get('/tenant/payments?tab=ngawur')->assertOk();
    }

    // ---------- Kedaluwarsa pesanan ----------
    public function test_pesanan_melewati_batas_waktu_menjadi_expired_dan_stok_kembali(): void
    {
        $p = $this->makeProduct();
        $unpaid = $this->makeOrder($p, 'cash_at_store', 'unpaid', 'pending', 2);
        $rejected = $this->makeOrder($p, 'qris', 'rejected', 'pending', 1);
        $waiting = $this->makeOrder($p, 'qris', 'waiting_verification', 'pending', 1);
        $paid = $this->makeOrder($p, 'cash_at_store', 'paid', 'pending', 1);
        $fresh = $this->makeOrder($p, 'cash_at_store', 'unpaid', 'pending', 1);

        foreach ([$unpaid, $rejected, $waiting, $paid] as $o) {
            $o->update(['expires_at' => now()->subMinute()]);
        }
        $this->assertSame(4, $p->fresh()->stock); // 10 - (2+1+1+1+1)... = 4

        $this->assertSame(2, Order::expireDue());

        $this->assertSame('expired', $unpaid->fresh()->order_status);
        $this->assertSame('expired', $rejected->fresh()->order_status);
        $this->assertSame('pending', $waiting->fresh()->order_status); // menunggu keputusan tenant
        $this->assertSame('pending', $paid->fresh()->order_status);
        $this->assertSame('pending', $fresh->fresh()->order_status);
        $this->assertSame(7, $p->fresh()->stock); // +2 +1
        $this->assertSame(1, Notification::where('user_id', $unpaid->user_id)->where('title', 'Pesanan kedaluwarsa')->count());

        // dijalankan lagi: tidak ada perubahan stok
        $this->assertSame(0, Order::expireDue());
        $this->assertSame(7, $p->fresh()->stock);
    }

    public function test_command_foodloop_expire(): void
    {
        $p = $this->makeProduct(null, ['expiry_date' => now()->subDay()->toDateString()]);
        $order = $this->makeOrder($p);
        $order->update(['expires_at' => now()->subMinute()]);

        $this->artisan('foodloop:expire')->assertSuccessful();

        $this->assertSame('expired', $order->fresh()->order_status);
        $this->assertSame('expired', $p->fresh()->status);
    }

    // ---------- Dashboard & riwayat ----------
    public function test_dashboard_menghitung_data_milik_sendiri(): void
    {
        $p = $this->makeProduct();
        $this->makeOrder($p, 'cash_at_store', 'paid', 'confirmed', 2);          // lunas 10.000
        $this->makeOrder($p, 'qris', 'waiting_verification', 'pending', 1);     // menunggu
        $this->makeOrder($p, 'cash_at_store', 'unpaid', 'pending', 1);          // pending
        $other = $this->makeTenant('approved', 'Toko Lain');
        $this->makeOrder($this->makeProduct($other), 'cash_at_store', 'paid', 'confirmed', 5, $other);

        $res = $this->get('/tenant/dashboard')->assertOk();
        $this->assertEquals(10000, $res->viewData('revenue'));
        $this->assertSame(2, $res->viewData('newOrders'));
        $this->assertSame(1, $res->viewData('waitingPayments'));
        $this->assertSame(1, $res->viewData('activeProducts'));
        $this->assertFalse($res->viewData('hasQris'));
    }

    public function test_riwayat_penjualan_hanya_pesanan_selesai_dalam_periode(): void
    {
        $p = $this->makeProduct();
        $done = $this->makeOrder($p, 'cash_at_store', 'paid', 'completed', 2);
        $this->makeOrder($p, 'cash_at_store', 'paid', 'confirmed', 1);
        $old = $this->makeOrder($p, 'cash_at_store', 'paid', 'completed', 1);
        $old->forceFill(['created_at' => now()->subMonths(2)])->save();

        $res = $this->get('/tenant/sales')->assertOk();
        $this->assertSame(1, $res->viewData('orderCount'));
        $this->assertEquals(10000, $res->viewData('revenue'));
        $this->assertEquals(2, $res->viewData('itemsSold'));
        $res->assertSee($done->order_code);

        $from = now()->subMonths(3)->toDateString();
        $this->assertSame(2, $this->get("/tenant/sales?from={$from}&to=".now()->toDateString())->viewData('orderCount'));
        $this->get('/tenant/sales?from=2026-05-10&to=2026-05-01')->assertSessionHasErrors('to');
    }

    // ---------- Pengaturan ----------
    public function test_pengaturan_akun_tenant(): void
    {
        $this->put('/tenant/settings/profile', ['name' => 'Nama Baru', 'phone' => '081234567899'])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $this->tenant->user->fresh()->name);

        $this->put('/tenant/settings/password', ['current_password' => 'salah', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])
            ->assertSessionHasErrors('current_password');
        $this->put('/tenant/settings/password', ['current_password' => 'password', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('passwordbaru1', $this->tenant->user->fresh()->password));
    }

    // ---------- Seeder demo ----------
    public function test_seeder_demo_membuat_pesanan_contoh_sekali_saja(): void
    {
        $this->seed(\Database\Seeders\DemoOrderSeeder::class);

        $this->assertSame(3, Order::where('tenant_id', $this->tenant->id)->count());
        $product = Product::where('name', 'Roti Sisa (Demo)')->first();
        $this->assertSame(14, $product->stock); // 20 - (2+1+3)
        Storage::disk('local')->assertExists('payment-proofs/demo-bukti-'.$this->tenant->id.'.png');
        $this->assertSame(1, Payment::where('payment_status', 'waiting_verification')->count());

        $this->seed(\Database\Seeders\DemoOrderSeeder::class); // kedua kali: tidak menambah
        $this->assertSame(3, Order::where('tenant_id', $this->tenant->id)->count());
        $this->assertSame(14, $product->fresh()->stock);

        // dan halaman tenant dapat menampilkannya, termasuk bukti pembayaran
        $order = Order::whereHas('payment', fn ($p) => $p->where('payment_status', 'waiting_verification'))->first();
        $this->get(route('tenant.orders.show', $order))->assertOk()->assertSee('Bukti pembayaran');
        $this->get(route('tenant.payments.proof', $order))->assertOk();
    }
}
