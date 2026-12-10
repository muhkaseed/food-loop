<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function makeTenant(string $status = 'approved', string $name = 'Toko Uji'): Tenant
    {
        $user = User::factory()->create(['role' => 'tenant']);

        return Tenant::create([
            'user_id' => $user->id, 'store_name' => $name, 'slug' => 'toko-'.$user->id,
            'address' => 'Jl. A', 'province' => 'Jawa Timur', 'city' => 'Surabaya', 'district' => 'Gubeng',
            'verification_status' => $status,
        ]);
    }

    private function makeProduct(Tenant $tenant, Category $category, array $over = []): Product
    {
        return Product::create(array_merge([
            'tenant_id' => $tenant->id, 'category_id' => $category->id, 'name' => 'Roti Sisa',
            'slug' => 'roti-sisa-'.uniqid(), 'original_price' => 10000, 'discount_price' => 5000,
            'stock' => 5, 'initial_stock' => 5, 'pickup_start' => now(), 'pickup_end' => now()->addHours(3),
        ], $over));
    }

    private function makeOrder(Tenant $tenant, Product $product, string $orderStatus, string $payStatus, int $qty = 2): Order
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $total = $product->discount_price * $qty;

        $order = Order::create([
            'order_code' => 'FL-'.uniqid(), 'user_id' => $customer->id, 'tenant_id' => $tenant->id,
            'subtotal' => $total, 'total_amount' => $total, 'payment_method' => 'cash_at_store',
            'order_status' => $orderStatus, 'pickup_code' => strtoupper(substr(uniqid(), -6)),
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => $qty, 'original_price' => $product->original_price,
            'discount_price' => $product->discount_price, 'subtotal' => $total,
        ]);
        Payment::create(['order_id' => $order->id, 'amount' => $total, 'payment_status' => $payStatus]);

        return $order;
    }

    // ---------- Akses ----------
    public function test_semua_halaman_admin_ditolak_untuk_customer_dan_tenant(): void
    {
        $urls = ['/admin/dashboard', '/admin/tenants', '/admin/customers', '/admin/categories', '/admin/products',
            '/admin/orders', '/admin/reports', '/admin/settings'];

        foreach ([User::factory()->create(['role' => 'customer']), $this->makeTenant()->user] as $user) {
            $this->actingAs($user);
            foreach ($urls as $url) {
                $this->get($url)->assertForbidden();
            }
        }
    }

    public function test_semua_halaman_admin_dapat_dibuka_admin(): void
    {
        $this->actingAs($this->admin);
        foreach (['/admin/dashboard', '/admin/tenants', '/admin/customers', '/admin/categories', '/admin/products',
            '/admin/orders', '/admin/reports', '/admin/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---------- Tenant ----------
    public function test_admin_dapat_menangguhkan_dan_mengaktifkan_tenant(): void
    {
        $tenant = $this->makeTenant('approved');
        $this->actingAs($this->admin);

        $this->post(route('admin.tenants.suspend', $tenant));
        $this->assertSame('suspended', $tenant->fresh()->verification_status);

        // tenant yang ditangguhkan tidak bisa mengakses dashboard berjualan
        $this->actingAs($tenant->user)->get('/tenant/dashboard')->assertRedirect(route('tenant.status'));

        $this->actingAs($this->admin)->post(route('admin.tenants.reactivate', $tenant));
        $this->assertSame('approved', $tenant->fresh()->verification_status);
        $this->assertSame(2, $tenant->user->notifications()->count());
    }

    public function test_tangguhkan_hanya_untuk_tenant_disetujui(): void
    {
        $pending = $this->makeTenant('pending');
        $this->actingAs($this->admin)->post(route('admin.tenants.suspend', $pending));
        $this->assertSame('pending', $pending->fresh()->verification_status);

        $this->post(route('admin.tenants.reactivate', $pending));
        $this->assertSame('pending', $pending->fresh()->verification_status);
    }

    public function test_pencarian_dan_filter_data_tenant(): void
    {
        $this->makeTenant('approved', 'Roti Enak');
        $this->makeTenant('pending', 'Kopi Senja');
        $this->actingAs($this->admin);

        $this->get('/admin/tenants?q=Roti')->assertSee('Roti Enak')->assertDontSee('Kopi Senja');
        $this->get('/admin/tenants?status=pending')->assertSee('Kopi Senja')->assertDontSee('Roti Enak');
    }

    // ---------- Customer ----------
    public function test_admin_dapat_menonaktifkan_customer_dan_customer_tidak_bisa_login(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($this->admin)->post(route('admin.customers.suspend', $customer));
        $this->assertSame('suspended', $customer->fresh()->account_status);

        auth()->logout();
        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->actingAs($this->admin)->post(route('admin.customers.activate', $customer));
        $this->assertSame('active', $customer->fresh()->account_status);
    }

    public function test_halaman_customer_tidak_bisa_dipakai_untuk_akun_admin_atau_tenant(): void
    {
        $tenantUser = $this->makeTenant()->user;
        $this->actingAs($this->admin);

        $this->get(route('admin.customers.show', $tenantUser))->assertNotFound();
        $this->post(route('admin.customers.suspend', $tenantUser))->assertNotFound();
        $this->post(route('admin.customers.suspend', $this->admin))->assertNotFound();
        $this->assertSame('active', $this->admin->fresh()->account_status);
    }

    public function test_detail_customer_tampil(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Siti Aminah']);
        $this->actingAs($this->admin)->get(route('admin.customers.show', $customer))->assertOk()->assertSee('Siti Aminah');
    }

    // ---------- Kategori ----------
    public function test_crud_kategori(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/categories', ['name' => 'Roti & Kue', 'description' => 'Roti'])->assertRedirect(route('admin.categories.index'));
        $cat = Category::where('name', 'Roti & Kue')->first();
        $this->assertSame('roti-kue', $cat->slug);

        $this->put(route('admin.categories.update', $cat), ['name' => 'Roti Manis'])->assertRedirect();
        $this->assertSame('roti-manis', $cat->fresh()->slug);

        $this->delete(route('admin.categories.destroy', $cat))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);
    }

    public function test_validasi_kategori(): void
    {
        Category::create(['name' => 'Minuman', 'slug' => 'minuman']);
        $this->actingAs($this->admin);

        $this->post('/admin/categories', ['name' => ''])->assertSessionHasErrors('name');
        $this->post('/admin/categories', ['name' => 'Minuman'])->assertSessionHasErrors('name');
        $this->assertSame(1, Category::count());

        // slug unik walau nama menghasilkan slug sama
        $this->post('/admin/categories', ['name' => 'minuman!']);
        $this->assertSame(['minuman', 'minuman-2'], Category::orderBy('id')->pluck('slug')->all());
    }

    public function test_kategori_yang_dipakai_produk_tidak_bisa_dihapus(): void
    {
        $cat = Category::create(['name' => 'Camilan', 'slug' => 'camilan']);
        $this->makeProduct($this->makeTenant(), $cat);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $cat));
        $this->assertDatabaseHas('categories', ['id' => $cat->id]);
    }

    // ---------- Produk & pesanan ----------
    public function test_monitoring_produk_dengan_filter(): void
    {
        $cat = Category::create(['name' => 'Camilan', 'slug' => 'camilan']);
        $tenant = $this->makeTenant();
        $this->makeProduct($tenant, $cat, ['name' => 'Keripik Pedas']);
        $this->makeProduct($tenant, $cat, ['name' => 'Donat Habis', 'status' => 'sold_out', 'stock' => 0]);
        $this->actingAs($this->admin);

        $this->get('/admin/products')->assertOk()->assertSee('Keripik Pedas')->assertSee('Donat Habis');
        $this->get('/admin/products?status=sold_out')->assertSee('Donat Habis')->assertDontSee('Keripik Pedas');
        $this->get('/admin/products?q=Keripik')->assertSee('Keripik Pedas')->assertDontSee('Donat Habis');
        $this->get('/admin/products?status=ngawur&category=abc')->assertOk();
    }

    public function test_monitoring_pesanan_dan_detail(): void
    {
        $cat = Category::create(['name' => 'Camilan', 'slug' => 'camilan']);
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, $cat);
        $o1 = $this->makeOrder($tenant, $product, 'completed', 'paid');
        $o2 = $this->makeOrder($tenant, $product, 'pending', 'unpaid');
        $this->actingAs($this->admin);

        $this->get('/admin/orders')->assertSee($o1->order_code)->assertSee($o2->order_code);
        $this->get('/admin/orders?status=completed')->assertSee($o1->order_code)->assertDontSee($o2->order_code);
        $this->get('/admin/orders?payment=unpaid')->assertSee($o2->order_code)->assertDontSee($o1->order_code);
        $this->get(route('admin.orders.show', $o1))->assertOk()->assertSee('Roti Sisa')->assertSee('Rp 10.000');
    }

    // ---------- Laporan ----------
    public function test_laporan_menghitung_dengan_benar(): void
    {
        $cat = Category::create(['name' => 'Camilan', 'slug' => 'camilan']);
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, $cat); // diskon 5000

        $this->makeOrder($tenant, $product, 'completed', 'paid', 2);   // 10.000 lunas, 2 item terjual
        $this->makeOrder($tenant, $product, 'completed', 'paid', 1);   //  5.000 lunas, 1 item terjual
        $this->makeOrder($tenant, $product, 'pending', 'unpaid', 3);   // belum dibayar -> bukan pendapatan
        $this->makeOrder($tenant, $product, 'cancelled', 'rejected', 4);

        $this->actingAs($this->admin);
        $res = $this->get('/admin/reports')->assertOk();

        $data = $res->viewData('revenue');
        $this->assertEquals(15000, $data);
        $this->assertSame(4, $res->viewData('totalOrders'));
        $this->assertEquals(3, $res->viewData('itemsSold'));
        $this->assertSame(2, (int) $res->viewData('byStatus')['completed']);
        $this->assertEquals(15000, $res->viewData('tenantRows')->first()->revenue);
        $this->assertSame('Roti Sisa', $res->viewData('topProducts')->first()->product_name);
    }

    public function test_laporan_memfilter_periode_dan_memvalidasi_tanggal(): void
    {
        $cat = Category::create(['name' => 'Camilan', 'slug' => 'camilan']);
        $tenant = $this->makeTenant();
        $order = $this->makeOrder($tenant, $this->makeProduct($tenant, $cat), 'completed', 'paid');
        $order->forceFill(['created_at' => now()->subMonths(3)])->save();

        $this->actingAs($this->admin);
        $this->assertSame(0, $this->get('/admin/reports')->viewData('totalOrders')); // bulan ini kosong
        $from = now()->subMonths(4)->toDateString();
        $to = now()->subMonths(2)->toDateString();
        $this->assertSame(1, $this->get("/admin/reports?from={$from}&to={$to}")->viewData('totalOrders'));

        $this->get('/admin/reports?from=2026-05-10&to=2026-05-01')->assertSessionHasErrors('to');
    }

    // ---------- Pengaturan ----------
    public function test_admin_ubah_profil_dan_password(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/settings/profile', ['name' => 'Admin Baru', 'phone' => '081111111111'])->assertSessionHasNoErrors();
        $this->assertSame('Admin Baru', $this->admin->fresh()->name);

        $this->put('/admin/settings/password', ['current_password' => 'salah', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])
            ->assertSessionHasErrors('current_password');
        $this->put('/admin/settings/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');

        $this->put('/admin/settings/password', ['current_password' => 'password', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('passwordbaru1', $this->admin->fresh()->password));
    }
}
