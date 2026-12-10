@extends('layouts.base')

@php
    $user = auth()->user();
    $tenantApproved = $user->isTenant() && $user->tenant?->isApproved();

    $menu = match ($user->role) {
        'admin' => [
            ['admin.dashboard', 'bi-speedometer2', 'Dashboard', 'admin.dashboard'],
            ['admin.tenants.index', 'bi-patch-check', 'Verifikasi Tenant', 'admin.tenants.index'],
            ['admin.tenants.all', 'bi-shop', 'Data Tenant', ['admin.tenants.all', 'admin.tenants.show']],
            ['admin.customers.index', 'bi-people', 'Data Customer', 'admin.customers.*'],
            ['admin.categories.index', 'bi-tags', 'Kategori Produk', 'admin.categories.*'],
            ['admin.products.index', 'bi-basket', 'Data Produk', 'admin.products.*'],
            ['admin.orders.index', 'bi-receipt', 'Data Pesanan', 'admin.orders.*'],
            ['admin.reports.index', 'bi-bar-chart-line', 'Laporan', 'admin.reports.*'],
            ['admin.settings.edit', 'bi-gear', 'Pengaturan', 'admin.settings.*'],
        ],
        'tenant' => $tenantApproved ? [
            ['tenant.dashboard', 'bi-speedometer2', 'Dashboard', 'tenant.dashboard'],
            ['tenant.profile.edit', 'bi-shop', 'Profil Toko', 'tenant.profile.*'],
            ['tenant.products.index', 'bi-basket', 'Kelola Produk', ['tenant.products.index', 'tenant.products.edit']],
            ['tenant.products.create', 'bi-plus-circle', 'Tambah Produk', 'tenant.products.create'],
            ['tenant.stock.index', 'bi-boxes', 'Kelola Stok', 'tenant.stock.*'],
            ['tenant.qris.edit', 'bi-qr-code', 'Pengaturan QRIS', 'tenant.qris.*'],
            ['tenant.orders.index', 'bi-bag-check', 'Pesanan Masuk', 'tenant.orders.*'],
            ['tenant.payments.index', 'bi-cash-coin', 'Verifikasi Pembayaran', 'tenant.payments.*'],
            ['tenant.sales.index', 'bi-graph-up', 'Riwayat Penjualan', 'tenant.sales.*'],
            ['tenant.settings.edit', 'bi-gear', 'Pengaturan Akun', 'tenant.settings.*'],
        ] : [
            ['tenant.status', 'bi-shop', 'Status Toko', 'tenant.status'],
            ['tenant.settings.edit', 'bi-gear', 'Pengaturan Akun', 'tenant.settings.*'],
        ],
        default => [
            ['customer.dashboard', 'bi-house-heart', 'Beranda Saya', 'customer.dashboard'],
        ],
    };

    // Angka kecil di samping menu (hal yang perlu perhatian)
    $badges = [];
    if ($user->isAdmin()) {
        $badges['admin.tenants.index'] = \App\Models\Tenant::where('verification_status', 'pending')->count();
    }
    if ($tenantApproved) {
        $tid = $user->tenant->id;
        $badges['tenant.orders.index'] = \App\Models\Order::where('tenant_id', $tid)->where('order_status', 'pending')->count();
        $badges['tenant.payments.index'] = \App\Models\Order::where('tenant_id', $tid)
            ->whereNotIn('order_status', \App\Models\Order::FINAL_STATUSES)
            ->whereHas('payment', fn ($p) => $p->where('payment_status', 'waiting_verification'))->count();
    }

    $roleLabel = ['admin' => 'Admin', 'tenant' => 'Tenant', 'customer' => 'Customer'][$user->role] ?? '';
@endphp

@section('body')
<div class="d-lg-flex">
    <aside class="fl-side offcanvas-lg offcanvas-start p-3 d-flex flex-column" tabindex="-1" id="sideMenu" aria-label="Menu navigasi">
        <div class="d-flex justify-content-between align-items-start mb-4 px-2 pt-2">
            <a href="{{ route('home') }}" class="text-decoration-none"><x-logo /></a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sideMenu" aria-label="Tutup menu"></button>
        </div>
        <nav class="nav flex-column gap-1">
            @foreach ($menu as [$route, $icon, $label, $pattern])
                <a class="nav-link {{ request()->routeIs(...(array) $pattern) ? 'active' : '' }}" href="{{ route($route) }}">
                    <i class="bi {{ $icon }}"></i> {{ $label }}
                    @if (($badges[$route] ?? 0) > 0)
                        <span class="badge rounded-pill bg-warning text-dark ms-auto">{{ $badges[$route] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="mt-auto pt-4">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-outline-light w-100"><i class="bi bi-box-arrow-right me-1"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <div class="fl-main">
        <header class="fl-topbar px-3 px-lg-4 py-3 d-flex justify-content-between align-items-center gap-2 sticky-top">
            <button class="btn btn-outline-fl d-lg-none px-2 py-1 flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideMenu" aria-controls="sideMenu" aria-label="Buka menu"><i class="bi bi-list fs-4"></i></button>
            <h1 class="h5 mb-0 me-auto text-truncate">@yield('heading')</h1>
            <div class="text-end small flex-shrink-0">
                <div class="fw-bold">{{ $user->name }}</div>
                <div class="text-muted">{{ $roleLabel }}</div>
            </div>
        </header>
        <main class="p-3 p-lg-4">
            <x-flash />
            @yield('content')
        </main>
    </div>
</div>
@endsection
