<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Tahap 7: pemeriksaan akses lintas role pada SEMUA route dan pencegahan XSS. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    /** Route yang memang publik (boleh dibuka tamu). */
    private const PUBLIC = ['home', 'products.index', 'products.show', 'stores.show', 'cart.index', 'cart.add', 'cart.update', 'cart.remove', 'login', 'register', 'register.tenant'];

    private function protectedRoutes(): array
    {
        $out = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            $mw = $route->gatherMiddleware();
            if (! $name || ! in_array('auth', $mw, true)) {
                continue;
            }
            $role = null;
            foreach ($mw as $m) {
                if (is_string($m) && str_starts_with($m, 'role:')) {
                    $role = substr($m, 5);
                }
            }
            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            foreach ($route->methods() as $method) {
                if (in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    $out[] = [$name, $method, '/'.$uri, $role];
                    break;
                }
            }
        }

        return $out;
    }

    public function test_tamu_selalu_diarahkan_ke_login_untuk_route_terproteksi(): void
    {
        $routes = $this->protectedRoutes();
        $this->assertGreaterThan(60, count($routes));
        foreach ($routes as [$name, $method, $uri]) {
            if ($name === 'logout') {
                continue;
            }
            $res = $this->call($method, $uri);
            $this->assertSame(302, $res->getStatusCode(), "$method $uri ($name) harus redirect untuk tamu");
            $this->assertStringContainsString('/login', $res->headers->get('Location'), "$name tidak mengarah ke login");
        }
    }

    public function test_role_lain_tidak_pernah_mendapat_akses_ke_route_role_berbeda(): void
    {
        $users = [];
        foreach (['admin', 'tenant', 'customer'] as $r) {
            $u = User::factory()->create(['role' => $r]);
            if ($r === 'tenant') {
                Tenant::create(['user_id' => $u->id, 'store_name' => 'T', 'slug' => 't', 'address' => 'x', 'verification_status' => 'approved']);
            }
            $users[$r] = $u;
        }

        $checked = 0;
        foreach ($this->protectedRoutes() as [$name, $method, $uri, $role]) {
            if (! $role) {
                continue;
            }
            foreach ($users as $r => $user) {
                if ($r === $role) {
                    continue;
                }
                $res = $this->actingAs($user)->call($method, $uri);
                $this->assertContains($res->getStatusCode(), [403, 404], "$r mengakses $method $uri ($name) -> ".$res->getStatusCode());
                $checked++;
            }
        }
        $this->assertGreaterThan(100, $checked);
    }

    public function test_route_publik_dapat_dibuka_tamu_tanpa_error(): void
    {
        foreach (['/', '/products', '/cart', '/login', '/register', '/register/tenant'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/products/tidak-ada')->assertNotFound();
        $this->get('/stores/tidak-ada')->assertNotFound();
    }

    public function test_nama_produk_dan_toko_di_escape_dari_xss(): void
    {
        $user = User::factory()->create(['role' => 'tenant']);
        $tenant = Tenant::create(['user_id' => $user->id, 'store_name' => '<script>alert(1)</script>Toko', 'slug' => 'toko-x', 'address' => 'x', 'verification_status' => 'approved']);
        $cat = Category::create(['name' => 'Roti', 'slug' => 'roti']);
        $p = Product::create(['tenant_id' => $tenant->id, 'category_id' => $cat->id, 'name' => '<img src=x onerror=alert(2)>', 'slug' => 'xss', 'description' => '<script>alert(3)</script>',
            'original_price' => 10000, 'discount_price' => 5000, 'stock' => 3, 'initial_stock' => 3, 'pickup_start' => now()->subHour(), 'pickup_end' => now()->addHours(3)]);

        foreach (['/', '/products', '/products/xss', '/stores/toko-x'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert', $html, $url);
            $this->assertStringNotContainsString('<img src=x onerror', $html, $url);
        }
    }

    public function test_akun_ditangguhkan_tidak_bisa_masuk(): void
    {
        $u = User::factory()->create(['role' => 'customer', 'account_status' => 'suspended']);
        $this->post('/login', ['email' => $u->email, 'password' => 'password']);
        $this->assertGuest();
    }
}
