<?php $__env->startSection('title', 'Akun Saya'); ?>

<?php $__env->startSection('content'); ?>
<h1 class="h3 mb-3">Halo, <?php echo e(auth()->user()->name); ?>!</h1>
<?php echo $__env->make('partials.customer-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4"><div class="fl-card fl-stat"><div class="d-flex justify-content-between"><div><div class="text-muted small mb-1">Pesanan aktif</div><div class="num"><?php echo e($activeOrders->count()); ?></div></div><div class="icon"><i class="bi bi-hourglass-split"></i></div></div></div></div>
    <div class="col-6 col-md-4"><div class="fl-card fl-stat"><div class="d-flex justify-content-between"><div><div class="text-muted small mb-1">Total pesanan</div><div class="num"><?php echo e($orderCount); ?></div></div><div class="icon"><i class="bi bi-receipt"></i></div></div></div></div>
    <div class="col-12 col-md-4"><div class="fl-card fl-stat"><div class="d-flex justify-content-between"><div><div class="text-muted small mb-1">Pesanan selesai</div><div class="num"><?php echo e($completedCount); ?></div></div><div class="icon"><i class="bi bi-bag-check"></i></div></div></div></div>
</div>

<div class="fl-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center"><h2 class="h6 mb-0">Pesanan aktif</h2><a href="<?php echo e(route('customer.orders.index')); ?>" class="small fw-bold">Semua pesanan</a></div>
    <?php $__empty_1 = true; $__currentLoopData = $activeOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <a href="<?php echo e(route('customer.orders.show', $o)); ?>" class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 text-decoration-none text-body">
            <div><div class="fw-bold"><?php echo e($o->order_code); ?></div><div class="small text-muted"><?php echo e($o->tenant->store_name); ?> · Rp <?php echo e(number_format($o->total_amount, 0, ',', '.')); ?></div></div>
            <div class="d-flex gap-2"><?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['value' => $o->order_status,'kind' => 'order']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($o->order_status),'kind' => 'order']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?><?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['value' => $o->payment->payment_status,'kind' => 'payment']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($o->payment->payment_status),'kind' => 'payment']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?></div>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="fl-empty">Belum ada pesanan aktif.<div class="mt-3"><a href="<?php echo e(route('products.index')); ?>" class="btn btn-fl">Cari produk surplus</a></div></div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/customer/dashboard.blade.php ENDPATH**/ ?>