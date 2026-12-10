<?php $__env->startSection('body'); ?>
<nav class="navbar navbar-expand-lg fl-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?php echo e(route('home')); ?>"><?php if (isset($component)) { $__componentOriginal987d96ec78ed1cf75b349e2e5981978f = $component; } ?>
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
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-1">
                <li class="nav-item"><a class="nav-link <?php echo e(request()->routeIs('home') ? 'active' : ''); ?>" href="<?php echo e(route('home')); ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link <?php echo e(request()->routeIs('products.*') ? 'active' : ''); ?>" href="<?php echo e(route('products.index')); ?>">Jelajahi Produk</a></li>
            </ul>
            <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center">
                <?php if(($navIsShopper ?? true)): ?>
                    <a href="<?php echo e(route('cart.index')); ?>" class="btn btn-outline-fl position-relative"><i class="bi bi-cart3 me-1"></i> Keranjang
                        <?php if(($navCartCount ?? 0) > 0): ?><span class="badge rounded-pill fl-count"><?php echo e($navCartCount); ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
                <?php if(auth()->guard()->check()): ?>
                    <?php if(auth()->user()->isCustomer()): ?>
                        <a href="<?php echo e(route('customer.notifications.index')); ?>" class="btn btn-outline-fl position-relative" aria-label="Notifikasi"><i class="bi bi-bell"></i>
                            <?php if(($navUnread ?? 0) > 0): ?><span class="badge rounded-pill fl-count"><?php echo e($navUnread); ?></span><?php endif; ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-outline-fl"><i class="bi bi-grid me-1"></i> Dashboard</a>
                    <form method="POST" action="<?php echo e(route('logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-fl w-100"><i class="bi bi-box-arrow-right me-1"></i> Keluar</button>
                    </form>
                <?php else: ?>
                    <a href="<?php echo e(route('register.tenant')); ?>" class="nav-link fl-nav-sell">Jual di FOOD LOOP</a>
                    <a href="<?php echo e(route('login')); ?>" class="btn btn-outline-fl">Masuk</a>
                    <a href="<?php echo e(route('register')); ?>" class="btn btn-fl">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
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

<footer class="fl-footer border-top mt-5 py-4 bg-white">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
        <span>&copy; <?php echo e(date('Y')); ?> FOOD LOOP — Save Food. Save Money.</span>
        <span>Marketplace makanan &amp; minuman surplus. Ambil langsung di toko.</span>
    </div>
</footer>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/layouts/app.blade.php ENDPATH**/ ?>