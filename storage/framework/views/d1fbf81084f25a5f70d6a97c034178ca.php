<?php $__env->startSection('title', 'Dashboard Tenant'); ?>
<?php $__env->startSection('heading', 'Dashboard Tenant'); ?>

<?php $__env->startSection('content'); ?>
<div class="fl-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h2 class="h4 mb-1"><?php echo e($tenant->store_name); ?></h2>
            <p class="text-muted mb-0"><?php echo e($tenant->address); ?>, <?php echo e($tenant->district); ?>, <?php echo e($tenant->city); ?></p>
        </div>
        <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $tenant->verification_status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tenant->verification_status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
    </div>
</div>

<?php if (! ($hasQris)): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-qr-code"></i>
        <div class="flex-grow-1">QRIS toko belum diatur atau nonaktif, jadi customer belum bisa membayar dengan QRIS.</div>
        <a href="<?php echo e(route('tenant.qris.edit')); ?>" class="btn btn-sm btn-fl">Atur QRIS</a>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php $__currentLoopData = [
        ['Produk aktif', $activeProducts, 'bi-basket'],
        ['Total stok tersedia', $totalStock, 'bi-boxes'],
        ['Pesanan baru', $newOrders, 'bi-bag-plus'],
        ['Menunggu verifikasi bayar', $waitingPayments, 'bi-hourglass-split'],
        ['Pendapatan lunas', 'Rp '.number_format($revenue, 0, ',', '.'), 'bi-cash-coin'],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-md-6 col-xl">
            <div class="fl-card fl-stat d-flex justify-content-between align-items-center h-100">
                <div><div class="text-muted small mb-1"><?php echo e($label); ?></div><div class="num" style="font-size:1.6rem"><?php echo e($value); ?></div></div>
                <div class="icon"><i class="bi <?php echo e($icon); ?>"></i></div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="fl-card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0">Pesanan terbaru</h2>
        <a href="<?php echo e(route('tenant.orders.index')); ?>" class="small fw-bold">Lihat semua</a>
    </div>
    <div class="list-group list-group-flush">
        <?php $__empty_1 = true; $__currentLoopData = $latestOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <a href="<?php echo e(route('tenant.orders.show', $order)); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><strong><?php echo e($order->order_code); ?></strong><br><small class="text-muted"><?php echo e($order->user->name); ?> &middot; Rp <?php echo e(number_format($order->total_amount, 0, ',', '.')); ?></small></span>
                <?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['value' => $order->order_status,'kind' => 'order']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($order->order_status),'kind' => 'order']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="fl-empty">Belum ada pesanan masuk.</div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/tenant/dashboard.blade.php ENDPATH**/ ?>