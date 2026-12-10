<?php $__env->startSection('title', 'Pengaturan QRIS'); ?>
<?php $__env->startSection('heading', 'Pengaturan QRIS'); ?>

<?php $__env->startSection('content'); ?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="fl-card p-4">
            <h2 class="h6 mb-1">QRIS toko</h2>
            <p class="text-muted small">Unggah gambar QRIS toko Anda. Customer akan melihat gambar ini saat membayar, lalu mengunggah bukti pembayaran yang Anda periksa lewat aplikasi merchant atau rekening.</p>
            <form method="POST" action="<?php echo e(route('tenant.qris.update')); ?>" enctype="multipart/form-data" novalidate>
                <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                <div class="mb-3">
                    <label for="qris_image" class="form-label">Gambar QRIS <?php echo e($qris ? '(kosongkan jika tidak diganti)' : ''); ?></label>
                    <input type="file" id="qris_image" name="qris_image" accept=".jpg,.jpeg,.png,.webp" data-preview="#prev_qris" class="form-control <?php $__errorArgs = ['qris_image'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <?php $__errorArgs = ['qris_image'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <div class="form-text">JPG, PNG, atau WEBP, maks. 2 MB.</div>
                </div>
                <div class="mb-3">
                    <label for="account_name" class="form-label">Nama pemilik QRIS <span class="text-muted fw-normal">(opsional)</span></label>
                    <input id="account_name" name="account_name" maxlength="150" value="<?php echo e(old('account_name', $qris?->account_name)); ?>" class="form-control <?php $__errorArgs = ['account_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                    <?php $__errorArgs = ['account_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="form-check form-switch mb-4">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?php if(old('is_active', $qris?->is_active ?? true)): echo 'checked'; endif; ?>>
                    <label class="form-check-label" for="is_active">QRIS aktif (customer bisa memilih pembayaran QRIS)</label>
                </div>
                <button class="btn btn-fl">Simpan QRIS</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="fl-card p-4 text-center">
            <h2 class="h6 mb-3 text-start">Pratinjau</h2>
            <?php if($qris): ?>
                <img id="prev_qris" src="<?php echo e(asset('storage/'.$qris->qris_image)); ?>" class="img-fluid rounded border" style="max-height:380px" alt="QRIS toko">
                <div class="mt-2"><?php if($qris->is_active): ?><span class="fl-badge good">Aktif</span><?php else: ?><span class="fl-badge muted">Nonaktif</span><?php endif; ?></div>
            <?php else: ?>
                <img id="prev_qris" class="img-fluid rounded border d-none" style="max-height:380px" alt="Pratinjau QRIS">
                <div class="fl-empty"><i class="bi bi-qr-code fs-1 d-block mb-2"></i>Belum ada QRIS.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\food-loop\resources\views/tenant/qris.blade.php ENDPATH**/ ?>