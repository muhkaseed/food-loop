<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthRoleTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'customer', array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $attrs));
    }

    private function makeTenant(string $status = 'pending'): Tenant
    {
        $user = $this->makeUser('tenant');

        return Tenant::create([
            'user_id' => $user->id,
            'store_name' => 'Toko Uji',
            'slug' => 'toko-uji-'.$user->id,
            'address' => 'Jl. Contoh 1',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Sukolilo',
            'verification_status' => $status,
        ]);
    }

    private function accountData(array $over = []): array
    {
        return array_merge([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $over);
    }

    private function tenantData(array $over = []): array
    {
        return $this->accountData(array_merge([
            'store_name' => 'Roti Sisa',
            'address' => 'Jl. Raya 10',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Gubeng',
            'storefront_photo' => UploadedFile::fake()->image('depan.jpg', 600, 400),
            'interior_photo' => UploadedFile::fake()->image('dalam.png', 600, 400),
        ], $over));
    }

    // ---------- Halaman ----------
    public function test_halaman_publik_dapat_dibuka(): void
    {
        foreach (['/', '/login', '/register', '/register/tenant'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---------- Registrasi customer ----------
    public function test_registrasi_customer_berhasil_dan_password_di_hash(): void
    {
        $this->post('/register', $this->accountData())->assertRedirect(route('customer.dashboard'));

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertSame('customer', $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertAuthenticatedAs($user);
    }

    public function test_role_tidak_bisa_dimanipulasi_dari_form(): void
    {
        $this->post('/register', $this->accountData(['role' => 'admin', 'account_status' => 'suspended']));

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertSame('customer', $user->role);
        $this->assertSame('active', $user->account_status);
    }

    public function test_validasi_registrasi(): void
    {
        $this->makeUser('customer', ['email' => 'budi@example.com']);

        $this->post('/register', $this->accountData())->assertSessionHasErrors('email'); // duplikat
        $this->post('/register', $this->accountData(['email' => 'x@y.com', 'password_confirmation' => 'beda']))->assertSessionHasErrors('password');
        $this->post('/register', $this->accountData(['email' => 'x@y.com', 'password' => 'pendek', 'password_confirmation' => 'pendek']))->assertSessionHasErrors('password');
        $this->post('/register', $this->accountData(['email' => 'x@y.com', 'phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    // ---------- Registrasi tenant ----------
    public function test_registrasi_tenant_berstatus_pending_dengan_dua_foto(): void
    {
        Storage::fake('public');

        $this->post('/register/tenant', $this->tenantData())->assertRedirect(route('tenant.status'));

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertSame('tenant', $user->role);
        $tenant = $user->tenant;
        $this->assertSame('pending', $tenant->verification_status);
        $this->assertCount(2, $tenant->documents);
        foreach ($tenant->documents as $doc) {
            Storage::disk('public')->assertExists($doc->file_path);
        }
    }

    public function test_upload_foto_tenant_divalidasi(): void
    {
        Storage::fake('public');

        $this->post('/register/tenant', $this->tenantData(['storefront_photo' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('storefront_photo');
        $this->post('/register/tenant', $this->tenantData(['interior_photo' => UploadedFile::fake()->image('big.jpg')->size(3000)]))
            ->assertSessionHasErrors('interior_photo');
        $this->post('/register/tenant', $this->tenantData(['storefront_photo' => null]))
            ->assertSessionHasErrors('storefront_photo');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('tenants', 0);
    }

    // ---------- Login / logout ----------
    public function test_login_mengarahkan_sesuai_role(): void
    {
        foreach (['admin' => 'admin.dashboard', 'customer' => 'customer.dashboard'] as $role => $route) {
            $user = $this->makeUser($role);
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
            $this->get('/dashboard')->assertRedirect(route($route));
            $this->post('/logout');
        }

        $tenant = $this->makeTenant('approved');
        $this->post('/login', ['email' => $tenant->user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertRedirect(route('tenant.dashboard'));
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $user = $this->makeUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_suspended_tidak_bisa_login(): void
    {
        $user = $this->makeUser('customer', ['account_status' => 'suspended']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_yang_disuspend_saat_login_langsung_dikeluarkan(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);
        $user->update(['account_status' => 'suspended']);

        $this->get('/customer/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->makeUser());
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_pengguna_login_tidak_bisa_membuka_halaman_login(): void
    {
        $this->actingAs($this->makeUser('admin'))->get('/login')->assertRedirect(route('dashboard'));
    }

    // ---------- Proteksi role ----------
    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['/dashboard', '/admin/dashboard', '/tenant/status', '/customer/dashboard'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_customer_tidak_bisa_akses_admin_dan_tenant(): void
    {
        $this->actingAs($this->makeUser('customer'));
        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/admin/tenants/verification')->assertForbidden();
        $this->get('/tenant/dashboard')->assertForbidden();
        $this->get('/tenant/status')->assertForbidden();
    }

    public function test_tenant_tidak_bisa_akses_admin_dan_customer(): void
    {
        $this->actingAs($this->makeTenant('approved')->user);
        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/customer/dashboard')->assertForbidden();
    }

    public function test_admin_tidak_bisa_akses_halaman_tenant_dan_customer(): void
    {
        $this->actingAs($this->makeUser('admin'));
        $this->get('/tenant/dashboard')->assertForbidden();
        $this->get('/customer/dashboard')->assertForbidden();
    }

    public function test_tenant_tidak_bisa_memverifikasi_dirinya_sendiri(): void
    {
        $tenant = $this->makeTenant('pending');
        $this->actingAs($tenant->user)->post(route('admin.tenants.approve', $tenant))->assertForbidden();
        $this->assertSame('pending', $tenant->fresh()->verification_status);
    }

    // ---------- Status verifikasi tenant ----------
    public function test_tenant_belum_disetujui_dialihkan_ke_halaman_status(): void
    {
        foreach (['pending', 'rejected', 'suspended'] as $status) {
            $tenant = $this->makeTenant($status);
            $this->actingAs($tenant->user)->get('/tenant/dashboard')->assertRedirect(route('tenant.status'));
            $this->actingAs($tenant->user)->get('/tenant/status')->assertOk();
        }
    }

    public function test_status_tenant_dibaca_langsung_dari_database(): void
    {
        $tenant = $this->makeTenant('approved');
        $this->actingAs($tenant->user)->get('/tenant/dashboard')->assertOk();

        $tenant->update(['verification_status' => 'suspended']);
        $this->get('/tenant/dashboard')->assertRedirect(route('tenant.status'));
    }

    // ---------- Verifikasi oleh Admin ----------
    public function test_admin_dapat_menyetujui_tenant(): void
    {
        $tenant = $this->makeTenant('pending');
        $this->actingAs($this->makeUser('admin'))->post(route('admin.tenants.approve', $tenant))
            ->assertRedirect(route('admin.tenants.index'));

        $tenant->refresh();
        $this->assertSame('approved', $tenant->verification_status);
        $this->assertNotNull($tenant->verified_at);
        $this->assertSame(1, Notification::where('user_id', $tenant->user_id)->count());
    }

    public function test_admin_menolak_tenant_wajib_dengan_alasan(): void
    {
        $tenant = $this->makeTenant('pending');
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('admin.tenants.reject', $tenant), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $tenant->fresh()->verification_status);

        $this->post(route('admin.tenants.reject', $tenant), ['rejection_reason' => 'Foto bagian dalam tidak jelas.']);
        $tenant->refresh();
        $this->assertSame('rejected', $tenant->verification_status);
        $this->assertSame('Foto bagian dalam tidak jelas.', $tenant->rejection_reason);
    }

    public function test_perubahan_status_hanya_dari_pending(): void
    {
        $tenant = $this->makeTenant('suspended');
        $this->actingAs($this->makeUser('admin'))->post(route('admin.tenants.approve', $tenant));
        $this->assertSame('suspended', $tenant->fresh()->verification_status);
    }

    public function test_halaman_verifikasi_admin_tampil(): void
    {
        $tenant = $this->makeTenant('pending');
        $this->actingAs($this->makeUser('admin'));
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/tenants/verification')->assertOk()->assertSee('Toko Uji');
        $this->get('/admin/tenants/verification?status=bukan-status')->assertOk();
        $this->get(route('admin.tenants.show', $tenant))->assertOk()->assertSee('Setujui Toko');
    }

    // ---------- Ajukan ulang ----------
    public function test_tenant_ditolak_dapat_mengajukan_ulang(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant('rejected');
        $tenant->update(['rejection_reason' => 'Foto buram']);

        $this->actingAs($tenant->user)->put(route('tenant.resubmit'), [
            'store_name' => 'Toko Uji Baru',
            'address' => 'Jl. Baru 2',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Gubeng',
            'storefront_photo' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('tenant.status'));

        $tenant->refresh();
        $this->assertSame('pending', $tenant->verification_status);
        $this->assertNull($tenant->rejection_reason);
        $this->assertSame('Toko Uji Baru', $tenant->store_name);
        $this->assertCount(1, $tenant->documents);
    }

    public function test_tenant_pending_tidak_bisa_ajukan_ulang(): void
    {
        $tenant = $this->makeTenant('pending');
        $this->actingAs($tenant->user)->put(route('tenant.resubmit'), [
            'store_name' => 'X', 'address' => 'Y', 'province' => 'Z', 'city' => 'A', 'district' => 'B',
        ]);
        $this->assertSame('Toko Uji', $tenant->fresh()->store_name);
    }
}
