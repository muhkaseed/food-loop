<?php $__env->startSection('title', 'Laporan'); ?>
<?php $__env->startSection('heading', 'Laporan'); ?>

<?php $__env->startSection('content'); ?>
<form method="GET" class="fl-filter row g-2 align-items-end mb-4">
    <div class="col-md-4">
        <label for="from" class="form-label small">Dari tanggal</label>
        <input type="date" id="from" name="from" value="<?php echo e($from->toDateString()); ?>" class="form-control">
    </div>
    <div class="col-md-4">
        <label for="to" class="form-label small">Sampai tanggal</label>
        <input type="date" id="to" name="to" value="<?php echo e($to->toDateString()); ?>" class="form-control <?php $__errorArgs = ['to'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
        <?php $__errorArgs = ['to'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="col-md-4 d-grid"><button class="btn btn-fl">Tampilkan</button></div>
</form>

<div class="row g-3 mb-4">
    <?php $__currentLoopData = [
        ['Total pesanan', $totalOrders, 'bi-receipt'],
        ['Pendapatan terkonfirmasi', 'Rp '.number_format($revenue, 0, ',', '.'), 'bi-cash-coin'],
        ['Produk terjual (pesanan selesai)', $itemsSold, 'bi-bag-check'],
        ['Tenant baru', $newTenants, 'bi-shop'],
        ['Customer baru', $newCustomers, 'bi-people'],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-md-6 col-xl">
            <div class="fl-card fl-stat d-flex justify-content-between align-items-center h-100">
                <div><div class="text-muted small mb-1"><?php echo e($label); ?></div><div class="num" style="font-size:1.5rem"><?php echo e($value); ?></div></div>
                <div class="icon"><i class="bi <?php echo e($icon); ?>"></i></div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<p class="text-muted small">Periode <?php echo e($from->format('d M Y')); ?> – <?php echo e($to->format('d M Y')); ?>. Pendapatan dihitung dari pembayaran yang sudah berstatus lunas (paid).</p>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="fl-card">
            <div class="p-3 border-bottom"><h2 class="h6 mb-0">Pesanan per status</h2></div>
            <ul class="list-group list-group-flush">
                <?php $__currentLoopData = ['pending', 'confirmed', 'preparing', 'ready_for_pickup', 'completed', 'cancelled', 'expired']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['value' => $st,'kind' => 'order']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($st),'kind' => 'order']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?> <strong><?php echo e($byStatus[$st] ?? 0); ?></strong>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="fl-card mb-4">
            <div class="p-3 border-bottom"><h2 class="h6 mb-0">Per tenant</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Toko</th><th class="text-center">Pesanan</th><th class="text-end">Pendapatan</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $tenantRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr><td><?php echo e($row->store_name); ?></td><td class="text-center"><?php echo e($row->orders_in_range); ?></td><td class="text-end">Rp <?php echo e(number_format($row->revenue, 0, ',', '.')); ?></td></tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="3" class="fl-empty">Tidak ada transaksi pada periode ini.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="fl-card">
            <div class="p-3 border-bottom"><h2 class="h6 mb-0">Produk terlaris (pesanan selesai)</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Produk</th><th class="text-center">Terjual</th><th class="text-end">Nilai</th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $topProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr><td><?php echo e($row->product_name); ?></td><td class="text-center"><?php echo e($row->qty); ?></td><td class="text-end">Rp <?php echo e(number_format($row->total, 0, ',', '.')); ?></td></tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="3" class="fl-empty">Belum ada pesanan selesai pada periode ini.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/admin/reports/index.blade.php ENDPATH**/ ?>