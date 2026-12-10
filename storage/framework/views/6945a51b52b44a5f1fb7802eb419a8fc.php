<?php $__env->startSection('title', 'Periksa Tenant'); ?>
<?php $__env->startSection('heading', 'Periksa Pendaftaran Tenant'); ?>

<?php $__env->startSection('content'); ?>
<a href="<?php echo e($tenant->verification_status === 'pending' ? route('admin.tenants.index') : route('admin.tenants.all')); ?>" class="small fw-bold d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Kembali</a>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="fl-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h2 class="h4 mb-0"><?php echo e($tenant->store_name); ?></h2>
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
            <dl class="row mb-0">
                <dt class="col-sm-4 text-muted fw-semibold">Pemilik</dt><dd class="col-sm-8"><?php echo e($tenant->user->name); ?></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Email</dt><dd class="col-sm-8"><?php echo e($tenant->user->email); ?></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Telepon</dt><dd class="col-sm-8"><?php echo e($tenant->user->phone); ?></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Alamat</dt><dd class="col-sm-8"><?php echo e($tenant->address); ?><br><?php echo e($tenant->district); ?>, <?php echo e($tenant->city); ?>, <?php echo e($tenant->province); ?></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Deskripsi</dt><dd class="col-sm-8"><?php echo e($tenant->description ?: '-'); ?></dd>
                <dt class="col-sm-4 text-muted fw-semibold">Terdaftar</dt><dd class="col-sm-8"><?php echo e($tenant->created_at->format('d M Y H:i')); ?></dd>
                <?php if($tenant->rejection_reason): ?>
                    <dt class="col-sm-4 text-muted fw-semibold">Alasan ditolak</dt><dd class="col-sm-8"><?php echo e($tenant->rejection_reason); ?></dd>
                <?php endif; ?>
            </dl>
        </div>

        <div class="fl-card p-4">
            <h3 class="h6 mb-3">Foto toko</h3>
            <div class="row g-3">
                <?php $__empty_1 = true; $__currentLoopData = $tenant->documents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $doc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="col-sm-6">
                        <a href="<?php echo e(asset('storage/'.$doc->file_path)); ?>" target="_blank" rel="noopener"><img src="<?php echo e(asset('storage/'.$doc->file_path)); ?>" class="fl-photo" alt="Foto <?php echo e($doc->document_type); ?>"></a>
                        <div class="small text-muted mt-1"><?php echo e($doc->document_type === 'storefront' ? 'Bagian depan' : ($doc->document_type === 'interior' ? 'Bagian dalam' : 'Lainnya')); ?></div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-muted mb-0">Tidak ada foto.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="fl-card p-4">
            <h3 class="h6 mb-3">Keputusan verifikasi</h3>
            <?php if($tenant->verification_status === 'pending'): ?>
                <form method="POST" action="<?php echo e(route('admin.tenants.approve', $tenant)); ?>" data-confirm="Setujui toko <?php echo e($tenant->store_name); ?>?" class="mb-4">
                    <?php echo csrf_field(); ?>
                    <button class="btn btn-fl w-100"><i class="bi bi-check-lg me-1"></i> Setujui Toko</button>
                </form>
                <form method="POST" action="<?php echo e(route('admin.tenants.reject', $tenant)); ?>" data-confirm="Tolak pendaftaran <?php echo e($tenant->store_name); ?>?" novalidate>
                    <?php echo csrf_field(); ?>
                    <label for="rejection_reason" class="form-label">Alasan penolakan</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" class="form-control <?php $__errorArgs = ['rejection_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Contoh: foto bagian dalam toko tidak jelas." required><?php echo e(old('rejection_reason')); ?></textarea>
                    <?php $__errorArgs = ['rejection_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <button class="btn btn-outline-danger w-100 mt-2"><i class="bi bi-x-lg me-1"></i> Tolak Pendaftaran</button>
                </form>
            <?php elseif($tenant->verification_status === 'approved'): ?>
                <p class="text-muted">Toko aktif dan dapat berjualan. Menangguhkan toko akan menghentikan akses fitur berjualan.</p>
                <form method="POST" action="<?php echo e(route('admin.tenants.suspend', $tenant)); ?>" data-confirm="Tangguhkan toko <?php echo e($tenant->store_name); ?>?">
                    <?php echo csrf_field(); ?>
                    <button class="btn btn-outline-danger w-100"><i class="bi bi-slash-circle me-1"></i> Tangguhkan Toko</button>
                </form>
            <?php elseif($tenant->verification_status === 'suspended'): ?>
                <p class="text-muted">Toko sedang ditangguhkan.</p>
                <form method="POST" action="<?php echo e(route('admin.tenants.reactivate', $tenant)); ?>" data-confirm="Aktifkan kembali toko <?php echo e($tenant->store_name); ?>?">
                    <?php echo csrf_field(); ?>
                    <button class="btn btn-fl w-100"><i class="bi bi-arrow-counterclockwise me-1"></i> Aktifkan Kembali</button>
                </form>
            <?php else: ?>
                <p class="text-muted mb-0">Pendaftaran ditolak. Menunggu Tenant memperbaiki data dan mengajukan ulang.</p>
            <?php endif; ?>
            <hr class="my-4">
            <div class="d-flex justify-content-between small"><span class="text-muted">Jumlah produk</span><strong><?php echo e($tenant->products()->count()); ?></strong></div>
            <div class="d-flex justify-content-between small mt-1"><span class="text-muted">Jumlah pesanan</span><strong><?php echo e($tenant->orders()->count()); ?></strong></div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/admin/tenants/show.blade.php ENDPATH**/ ?>