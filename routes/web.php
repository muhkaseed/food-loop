<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TenantController as AdminTenantController;
use App\Http\Controllers\Admin\TenantVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\NotificationController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboardController;
use App\Http\Controllers\Tenant\OrderController as TenantOrderController;
use App\Http\Controllers\Tenant\PaymentController as TenantPaymentController;
use App\Http\Controllers\Tenant\ProductController as TenantProductController;
use App\Http\Controllers\Tenant\ProfileController as TenantProfileController;
use App\Http\Controllers\Tenant\QrisController;
use App\Http\Controllers\Tenant\SalesController;
use App\Http\Controllers\Tenant\SettingsController as TenantSettingsController;
use App\Http\Controllers\Tenant\StockController;
use App\Http\Controllers\Tenant\StoreStatusController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', HomeController::class)->name('home');
Route::get('/products', [CatalogController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/stores/{slug}', [CatalogController::class, 'store'])->name('stores.show');

// Keranjang: tamu memakai session, customer login memakai database
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/items/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{product}', [CartController::class, 'remove'])->name('cart.remove');

// ---------- Tamu (belum login) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/register', [RegisterController::class, 'showCustomerForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'registerCustomer']);

    Route::get('/register/tenant', [RegisterController::class, 'showTenantForm'])->name('register.tenant');
    Route::post('/register/tenant', [RegisterController::class, 'registerTenant']);
});

// ---------- Sudah login ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Mengarahkan ke dashboard sesuai role
    Route::get('/dashboard', function () {
        return redirect()->route(match (auth()->user()->role) {
            'admin' => 'admin.dashboard',
            'tenant' => 'tenant.dashboard',
            default => 'customer.dashboard',
        });
    })->name('dashboard');
});

// ---------- Admin ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

    // Verifikasi & data tenant
    Route::get('/tenants/verification', [TenantVerificationController::class, 'index'])->name('tenants.index');
    Route::get('/tenants', [AdminTenantController::class, 'index'])->name('tenants.all');
    Route::get('/tenants/{tenant}', [TenantVerificationController::class, 'show'])->name('tenants.show');
    Route::post('/tenants/{tenant}/approve', [TenantVerificationController::class, 'approve'])->name('tenants.approve');
    Route::post('/tenants/{tenant}/reject', [TenantVerificationController::class, 'reject'])->name('tenants.reject');
    Route::post('/tenants/{tenant}/suspend', [AdminTenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/reactivate', [AdminTenantController::class, 'reactivate'])->name('tenants.reactivate');

    // Customer
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('/customers/{customer}/suspend', [CustomerController::class, 'suspend'])->name('customers.suspend');
    Route::post('/customers/{customer}/activate', [CustomerController::class, 'activate'])->name('customers.activate');

    // Kategori
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Monitoring produk & pesanan
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');

    // Laporan & pengaturan
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
});

// ---------- Tenant ----------
Route::middleware(['auth', 'role:tenant'])->prefix('tenant')->name('tenant.')->group(function () {
    // Boleh diakses tenant yang belum disetujui (untuk melihat status pendaftaran)
    Route::get('/status', [StoreStatusController::class, 'show'])->name('status');
    Route::put('/status/resubmit', [StoreStatusController::class, 'resubmit'])->name('resubmit');

    // Pengaturan akun (boleh diakses tenant yang belum disetujui)
    Route::get('/settings', [TenantSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/profile', [TenantSettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [TenantSettingsController::class, 'updatePassword'])->name('settings.password');

    // Hanya tenant yang SUDAH disetujui Admin
    Route::middleware('tenant.approved')->group(function () {
        Route::get('/dashboard', TenantDashboardController::class)->name('dashboard');

        // Profil toko & dokumen
        Route::get('/profile', [TenantProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [TenantProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/documents', [TenantProfileController::class, 'storeDocument'])->name('profile.documents.store');
        Route::delete('/profile/documents/{document}', [TenantProfileController::class, 'destroyDocument'])->name('profile.documents.destroy');

        // QRIS
        Route::get('/qris', [QrisController::class, 'edit'])->name('qris.edit');
        Route::put('/qris', [QrisController::class, 'update'])->name('qris.update');

        // Produk & stok
        Route::get('/products', [TenantProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [TenantProductController::class, 'create'])->name('products.create');
        Route::post('/products', [TenantProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [TenantProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [TenantProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [TenantProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
        Route::put('/stock/{product}', [StockController::class, 'update'])->name('stock.update');

        // Pesanan & pembayaran
        Route::get('/orders', [TenantOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [TenantOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/status', [TenantOrderController::class, 'updateStatus'])->name('orders.status');
        Route::get('/payments', [TenantPaymentController::class, 'index'])->name('payments.index');
        Route::post('/orders/{order}/payment/approve', [TenantPaymentController::class, 'approve'])->name('payments.approve');
        Route::post('/orders/{order}/payment/reject', [TenantPaymentController::class, 'reject'])->name('payments.reject');
        Route::post('/orders/{order}/payment/cash', [TenantPaymentController::class, 'confirmCash'])->name('payments.cash');
        Route::get('/orders/{order}/payment/proof', [TenantPaymentController::class, 'proof'])->name('payments.proof');

        // Riwayat penjualan
        Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
    });
});

// ---------- Customer ----------
Route::middleware(['auth', 'role:customer'])->group(function () {
    // Checkout (wajib login). Satu checkout = satu toko.
    Route::get('/checkout/{tenant}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{tenant}', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::prefix('customer')->name('customer.')->group(function () {
        Route::get('/dashboard', CustomerDashboardController::class)->name('dashboard');

        Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/proof', [CustomerOrderController::class, 'storeProof'])->name('orders.proof.store');
        Route::get('/orders/{order}/proof', [CustomerOrderController::class, 'proof'])->name('orders.proof');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');

        Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [CustomerProfileController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [CustomerProfileController::class, 'updatePassword'])->name('profile.password');
    });
});
