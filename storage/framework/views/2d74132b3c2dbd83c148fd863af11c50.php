<?php $__env->startSection('title', 'Data Tenant'); ?>
<?php $__env->startSection('heading', 'Data Tenant'); ?>

<?php $__env->startSection('content'); ?>
<form method="GET" class="fl-filter row g-2 mb-3">
    <div class="col-md-6"><input type="search" name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Cari nama toko, kota, pemilik, atau email"></div>
    <div class="col-md-4">
        <select name="status" class="form-select">
            <?php $__currentLoopData = ['all' => 'Semua status', 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($k); ?>" <?php if($status === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-fl">Terapkan</button></div>
</form>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Toko</th><th>Pemilik</th><th>Kota</th><th class="text-center">Produk</th><th class="text-center">Pesanan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $tenants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tenant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td class="fw-bold"><?php echo e($tenant->store_name); ?></td>
                    <td><?php echo e($tenant->user->name); ?><br><small class="text-muted"><?php echo e($tenant->user->email); ?></small></td>
                    <td><?php echo e($tenant->city); ?></td>
                    <td class="text-center"><?php echo e($tenant->products_count); ?></td>
                    <td class="text-center"><?php echo e($tenant->orders_count); ?></td>
                    <td><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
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
<?php endif; ?></td>
                    <td class="text-end"><a href="<?php echo e(route('admin.tenants.show', $tenant)); ?>" class="btn btn-sm btn-outline-fl">Detail</a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="fl-empty">Tidak ada tenant yang cocok.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?php echo e($tenants->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/admin/tenants/all.blade.php ENDPATH**/ ?>