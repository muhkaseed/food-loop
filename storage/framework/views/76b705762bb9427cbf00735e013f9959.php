<ul class="nav fl-subnav mb-4">
    <?php $__currentLoopData = [
        ['customer.dashboard', 'customer.dashboard', 'bi-grid', 'Ringkasan'],
        ['customer.orders.index', 'customer.orders.*', 'bi-receipt', 'Pesanan'],
        ['customer.notifications.index', 'customer.notifications.*', 'bi-bell', 'Notifikasi'],
        ['customer.profile.edit', 'customer.profile.*', 'bi-person', 'Profil'],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $pattern, $icon, $label]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <li class="nav-item"><a class="nav-link <?php echo e(request()->routeIs($pattern) ? 'active' : ''); ?>" href="<?php echo e(route($route)); ?>"><i class="bi <?php echo e($icon); ?>"></i> <?php echo e($label); ?></a></li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</ul>
<?php /**PATH C:\laragon\www\food-loop\resources\views/partials/customer-nav.blade.php ENDPATH**/ ?>