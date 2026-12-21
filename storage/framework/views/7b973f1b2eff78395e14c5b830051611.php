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
    $color = method_exists($status, 'color') ? $status->color() : 'bg-gray-100 text-gray-800 border-gray-200';
    $label = method_exists($status, 'label') ? $status->label() : $status;
?>

<span class="px-2.5 py-0.5 rounded-full text-xs font-medium border <?php echo e($color); ?>">
    <?php echo e($label); ?>

</span>
<?php /**PATH /Users/chanceanderson/Documents/inventory/resources/views/components/status-badge.blade.php ENDPATH**/ ?>