<?php $__env->startSection('title', 'Data Produk'); ?>
<?php $__env->startSection('heading', 'Data Produk'); ?>

<?php $__env->startSection('content'); ?>
<form method="GET" class="fl-filter row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Cari produk atau toko"></div>
    <div class="col-md-3">
        <select name="category" class="form-select">
            <option value="">Semua kategori</option>
            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($c->id); ?>" <?php if($categoryId === $c->id): echo 'selected'; endif; ?>><?php echo e($c->name); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <?php $__currentLoopData = ['all' => 'Semua status', 'active' => 'Aktif', 'sold_out' => 'Habis', 'expired' => 'Kedaluwarsa', 'inactive' => 'Nonaktif']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($k); ?>" <?php if($status === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-fl">Terapkan</button></div>
</form>

<div class="fl-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Produk</th><th>Toko</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th>Batas ambil</th><th>Status</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if($product->primaryImage): ?>
                                <img src="<?php echo e(asset('storage/'.$product->primaryImage->image_path)); ?>" class="fl-thumb" alt="">
                            <?php else: ?>
                                <div class="fl-thumb-empty"><i class="bi bi-image"></i></div>
                            <?php endif; ?>
                            <div><strong><?php echo e($product->name); ?></strong><br><small class="text-muted"><?php echo e($product->category->name); ?></small></div>
                        </div>
                    </td>
                    <td><?php echo e($product->tenant->store_name); ?></td>
                    <td class="text-end">
                        <strong>Rp <?php echo e(number_format($product->discount_price, 0, ',', '.')); ?></strong><br>
                        <small class="text-muted text-decoration-line-through">Rp <?php echo e(number_format($product->original_price, 0, ',', '.')); ?></small>
                    </td>
                    <td class="text-center"><?php echo e($product->stock); ?></td>
                    <td><?php echo e($product->pickup_end->format('d M Y H:i')); ?></td>
                    <td><?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['value' => $product->status,'kind' => 'product']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($product->status),'kind' => 'product']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="6" class="fl-empty">Belum ada produk. Produk akan muncul setelah Tenant menambahkannya.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?php echo e($products->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/admin/products/index.blade.php ENDPATH**/ ?>