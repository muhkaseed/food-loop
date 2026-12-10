<?php $__currentLoopData = ['success' => 'success', 'warning' => 'warning', 'error' => 'danger']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if(session($key)): ?>
        <div class="alert alert-<?php echo e($type); ?> alert-dismissible fade show d-flex align-items-start gap-2" role="alert" <?php if($key === 'success'): ?> data-autohide <?php endif; ?>>
            <i class="bi <?php echo e($key === 'success' ? 'bi-check-circle-fill' : ($key === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-x-octagon-fill')); ?>"></i>
            <div class="flex-grow-1"><?php echo e(session($key)); ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php /**PATH C:\laragon\www\food-loop\resources\views/components/flash.blade.php ENDPATH**/ ?>