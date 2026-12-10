<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['size' => 36, 'tagline' => true]));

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

foreach (array_filter((['size' => 36, 'tagline' => true]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<span class="fl-brand">
    <svg viewBox="0 0 48 48" width="<?php echo e($size); ?>" height="<?php echo e($size); ?>" role="img" aria-label="Logo FOOD LOOP">
        <rect width="48" height="48" rx="12" fill="#174D35"/>
        <path d="M16 37V13h17M16 25h11" fill="none" stroke="#A3D65C" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M34 23c0 7-4.5 11.5-11 11.5 0-7 4.5-11.5 11-11.5z" fill="#ffffff"/>
    </svg>
    <span>FOOD LOOP <?php if($tagline): ?><small>Save Food. Save Money.</small><?php endif; ?></span>
</span>
<?php /**PATH C:\laragon\www\food-loop\resources\views/components/logo.blade.php ENDPATH**/ ?>