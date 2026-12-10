<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['value', 'kind' => 'order']));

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

foreach (array_filter((['value', 'kind' => 'order']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $maps = [
        'order' => ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Disiapkan', 'ready_for_pickup' => 'Siap diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa'],
        'payment' => ['unpaid' => 'Belum dibayar', 'waiting_verification' => 'Menunggu verifikasi', 'paid' => 'Lunas', 'rejected' => 'Ditolak', 'refunded' => 'Dikembalikan'],
        'product' => ['active' => 'Aktif', 'sold_out' => 'Habis', 'expired' => 'Kedaluwarsa', 'inactive' => 'Nonaktif'],
        'account' => ['active' => 'Aktif', 'suspended' => 'Ditangguhkan'],
    ];
    $classes = [
        'pending' => 'pending', 'confirmed' => 'info', 'preparing' => 'info', 'ready_for_pickup' => 'info', 'waiting_verification' => 'info',
        'completed' => 'good', 'paid' => 'good', 'active' => 'good',
        'cancelled' => 'bad', 'expired' => 'bad', 'rejected' => 'bad',
        'unpaid' => 'muted', 'sold_out' => 'muted', 'inactive' => 'muted', 'refunded' => 'muted', 'suspended' => 'muted',
    ];
?>
<span class="fl-badge <?php echo e($classes[$value] ?? 'muted'); ?>"><?php echo e($maps[$kind][$value] ?? $value); ?></span>
<?php /**PATH C:\laragon\www\food-loop\resources\views/components/badge.blade.php ENDPATH**/ ?>