<?php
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
?>

<?php $__env->startSection('body'); ?>
<div class="d-lg-flex">
    <aside class="fl-side offcanvas-lg offcanvas-start p-3 d-flex flex-column" tabindex="-1" id="sideMenu" aria-label="Menu navigasi">
        <div class="d-flex justify-content-between align-items-start mb-4 px-2 pt-2">
            <a href="<?php echo e(route('home')); ?>" class="text-decoration-none"><?php if (isset($component)) { $__componentOriginal987d96ec78ed1cf75b349e2e5981978f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal987d96ec78ed1cf75b349e2e5981978f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.logo','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal987d96ec78ed1cf75b349e2e5981978f)): ?>
<?php $attributes = $__attributesOriginal987d96ec78ed1cf75b349e2e5981978f; ?>
<?php unset($__attributesOriginal987d96ec78ed1cf75b349e2e5981978f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal987d96ec78ed1cf75b349e2e5981978f)): ?>
<?php $component = $__componentOriginal987d96ec78ed1cf75b349e2e5981978f; ?>
<?php unset($__componentOriginal987d96ec78ed1cf75b349e2e5981978f); ?>
<?php endif; ?></a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sideMenu" aria-label="Tutup menu"></button>
        </div>
        <nav class="nav flex-column gap-1">
            <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $icon, $label, $pattern]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a class="nav-link <?php echo e(request()->routeIs(...(array) $pattern) ? 'active' : ''); ?>" href="<?php echo e(route($route)); ?>">
                    <i class="bi <?php echo e($icon); ?>"></i> <?php echo e($label); ?>

                    <?php if(($badges[$route] ?? 0) > 0): ?>
                        <span class="badge rounded-pill bg-warning text-dark ms-auto"><?php echo e($badges[$route]); ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
        <div class="mt-auto pt-4">
            <form method="POST" action="<?php echo e(route('logout')); ?>">
                <?php echo csrf_field(); ?>
                <button class="btn btn-outline-light w-100"><i class="bi bi-box-arrow-right me-1"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <div class="fl-main">
        <header class="fl-topbar px-3 px-lg-4 py-3 d-flex justify-content-between align-items-center gap-2 sticky-top">
            <button class="btn btn-outline-fl d-lg-none px-2 py-1 flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideMenu" aria-controls="sideMenu" aria-label="Buka menu"><i class="bi bi-list fs-4"></i></button>
            <h1 class="h5 mb-0 me-auto text-truncate"><?php echo $__env->yieldContent('heading'); ?></h1>
            <div class="text-end small flex-shrink-0">
                <div class="fw-bold"><?php echo e($user->name); ?></div>
                <div class="text-muted"><?php echo e($roleLabel); ?></div>
            </div>
        </header>
        <main class="p-3 p-lg-4">
            <?php if (isset($component)) { $__componentOriginal5168fdb0c14fd91c6598264bc4be63f2 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5168fdb0c14fd91c6598264bc4be63f2 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.flash','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('flash'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5168fdb0c14fd91c6598264bc4be63f2)): ?>
<?php $attributes = $__attributesOriginal5168fdb0c14fd91c6598264bc4be63f2; ?>
<?php unset($__attributesOriginal5168fdb0c14fd91c6598264bc4be63f2); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5168fdb0c14fd91c6598264bc4be63f2)): ?>
<?php $component = $__componentOriginal5168fdb0c14fd91c6598264bc4be63f2; ?>
<?php unset($__componentOriginal5168fdb0c14fd91c6598264bc4be63f2); ?>
<?php endif; ?>
            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/layouts/dashboard.blade.php ENDPATH**/ ?>