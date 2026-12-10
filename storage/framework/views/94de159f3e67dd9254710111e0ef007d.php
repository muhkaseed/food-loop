<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['status']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['status']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $labels = ['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'];
    $icons = ['pending' => 'bi-hourglass-split', 'approved' => 'bi-patch-check-fill', 'rejected' => 'bi-x-circle-fill', 'suspended' => 'bi-slash-circle-fill'];
?>
<span class="fl-badge <?php echo e($status); ?>"><i class="bi <?php echo e($icons[$status] ?? 'bi-circle'); ?>"></i><?php echo e($labels[$status] ?? $status); ?></span>
<?php /**PATH C:\laragon\www\food-loop\resources\views/components/status-badge.blade.php ENDPATH**/ ?>