<?php $__env->startSection('title', 'Dashboard Admin'); ?>
<?php $__env->startSection('heading', 'Dashboard Admin'); ?>

<?php $__env->startSection('content'); ?>
<div class="row g-3 mb-4">
    <?php $__currentLoopData = [
        ['Menunggu verifikasi', $pendingTenants, 'bi-hourglass-split'],
        ['Tenant disetujui', $approvedTenants, 'bi-shop'],
        ['Customer', $customers, 'bi-people'],
        ['Produk aktif', $activeProducts, 'bi-basket'],
        ['Pesanan hari ini', $ordersToday, 'bi-receipt'],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-md-6 col-xl">
            <div class="fl-card fl-stat d-flex justify-content-between align-items-center h-100">
                <div><div class="text-muted small mb-1"><?php echo e($label); ?></div><div class="num"><?php echo e($value); ?></div></div>
                <div class="icon"><i class="bi <?php echo e($icon); ?>"></i></div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="fl-card h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Pendaftaran tenant terbaru</h2>
                <a href="<?php echo e(route('admin.tenants.index')); ?>" class="small fw-bold">Lihat semua</a>
            </div>
            <div class="list-group list-group-flush">
                <?php $__empty_1 = true; $__currentLoopData = $latestPending; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tenant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <a href="<?php echo e(route('admin.tenants.show', $tenant)); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><strong><?php echo e($tenant->store_name); ?></strong><br><small class="text-muted"><?php echo e($tenant->user->name); ?> &middot; <?php echo e($tenant->created_at->diffForHumans()); ?></small></span>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="fl-empty">Tidak ada pendaftaran yang menunggu.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="fl-card h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Pesanan terbaru</h2>
                <a href="<?php echo e(route('admin.orders.index')); ?>" class="small fw-bold">Lihat semua</a>
            </div>
            <div class="list-group list-group-flush">
                <?php $__empty_1 = true; $__currentLoopData = $latestOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <a href="<?php echo e(route('admin.orders.show', $order)); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><strong><?php echo e($order->order_code); ?></strong><br><small class="text-muted"><?php echo e($order->user->name); ?> &middot; <?php echo e($order->tenant->store_name); ?></small></span>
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
                    <div class="fl-empty">Belum ada pesanan.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>