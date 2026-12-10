<?php $__env->startSection('title', 'Beranda'); ?>

<?php $__env->startSection('content'); ?>
<section class="fl-hero p-4 p-md-5 mb-5">
    <div class="row">
        <div class="col-lg-7 position-relative" style="z-index:1">
            <span class="fl-pill mb-3">Marketplace makanan surplus</span>
            <h1 class="display-4 fw-bold mb-3">Save Food.<br>Save Money.</h1>
            <p class="lead mb-4">Makanan dan minuman yang masih layak dari toko di sekitarmu, dijual dengan harga lebih hemat. Pesan lewat website, ambil langsung di toko.</p>
            <form action="<?php echo e(route('products.index')); ?>" method="GET" class="fl-search mb-3">
                <input type="search" name="q" class="form-control form-control-lg" placeholder="Cari roti, nasi, minuman…" maxlength="100">
                <button class="btn btn-lime btn-lg"><i class="bi bi-search"></i></button>
            </form>
            <?php if(auth()->guard()->guest()): ?>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?php echo e(route('register')); ?>" class="btn btn-lime btn-lg">Daftar sebagai Customer</a>
                    <a href="<?php echo e(route('register.tenant')); ?>" class="btn btn-outline-light btn-lg">Jual produk surplus</a>
                </div>
            <?php else: ?>
                <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-outline-light btn-lg">Buka Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if($categories->isNotEmpty()): ?>
<section class="mb-5">
    <h2 class="h4 mb-3">Kategori</h2>
    <div class="d-flex flex-wrap gap-2">
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('products.index', ['category' => $c->slug])); ?>" class="fl-chip"><?php echo e($c->name); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</section>
<?php endif; ?>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h4 mb-0">Diskon terbesar hari ini</h2>
        <a href="<?php echo e(route('products.index', ['sort' => 'diskon'])); ?>" class="fw-bold small">Lihat semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <?php $__empty_1 = true; $__currentLoopData = $featured; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php if($loop->first): ?><div class="row g-3"><?php endif; ?>
        <div class="col-6 col-md-4 col-lg-3"><?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $product]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($product)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $attributes = $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $component = $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?></div>
        <?php if($loop->last): ?></div><?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="fl-card fl-empty"><i class="bi bi-basket2 fs-1 d-block mb-2"></i>Belum ada produk surplus yang tersedia saat ini. Silakan cek lagi nanti.</div>
    <?php endif; ?>
</section>

<?php if($stores->isNotEmpty()): ?>
<section class="mb-5">
    <h2 class="h4 mb-3">Toko dengan produk tersedia</h2>
    <div class="row g-3">
        <?php $__currentLoopData = $stores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $store): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-md-6 col-lg-4">
                <a href="<?php echo e(route('stores.show', $store->slug)); ?>" class="fl-card p-3 d-flex gap-3 align-items-center text-decoration-none h-100">
                    <div class="fl-thumb-empty" style="width:52px;height:52px"><i class="bi bi-shop fs-4"></i></div>
                    <div>
                        <div class="fw-bold text-dark"><?php echo e($store->store_name); ?></div>
                        <div class="small text-muted"><?php echo e($store->district); ?><?php echo e($store->district && $store->city ? ', ' : ''); ?><?php echo e($store->city); ?></div>
                        <div class="small fw-semibold" style="color:var(--fl-green)"><?php echo e($store->available_count); ?> produk tersedia</div>
                    </div>
                </a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</section>
<?php endif; ?>

<section class="mb-5">
    <h2 class="h3 mb-4">Bagaimana FOOD LOOP bekerja?</h2>
    <div class="row g-3">
        <div class="col-md-4"><div class="fl-card fl-step h-100"><div class="n">1</div><h3 class="h6">Toko mengunggah surplus</h3><p class="text-muted mb-0">Tenant terverifikasi menjual produk yang belum terjual dengan harga diskon.</p></div></div>
        <div class="col-md-4"><div class="fl-card fl-step h-100"><div class="n">2</div><h3 class="h6">Customer memesan</h3><p class="text-muted mb-0">Pilih produk, checkout, lalu bayar dengan QRIS atau cash di toko.</p></div></div>
        <div class="col-md-4"><div class="fl-card fl-step h-100"><div class="n">3</div><h3 class="h6">Ambil di toko</h3><p class="text-muted mb-0">Datang sesuai jadwal pengambilan dan tunjukkan kode pesanan. Tanpa kurir.</p></div></div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/home.blade.php ENDPATH**/ ?>