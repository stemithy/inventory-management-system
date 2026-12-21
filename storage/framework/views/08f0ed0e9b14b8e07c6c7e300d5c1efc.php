<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['name', 'class' => '']));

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

foreach (array_filter((['name', 'class' => '']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $initials = collect(explode(' ', $name))
        ->map(function ($segment) {
            return strtoupper(substr($segment, 0, 1));
        })
        ->take(2)
        ->join('');
?>

<div <?php echo e($attributes->merge(['class' => 'relative flex shrink-0 overflow-hidden rounded-full h-9 w-9 items-center justify-center bg-muted ' . $class])); ?>>
    <span class="flex h-full w-full items-center justify-center rounded-full bg-muted font-medium text-muted-foreground">
        <?php echo e($initials); ?>

    </span>
</div>
<?php /**PATH /Users/chanceanderson/Documents/inventory/resources/views/components/avatar.blade.php ENDPATH**/ ?>