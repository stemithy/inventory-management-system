
<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Inventory Dashboard']); ?>

     <?php $__env->slot('header', null, []); ?> 
        <h2 class="font-semibold text-xl text-foreground leading-tight">
            Inventory Dashboard
        </h2>
     <?php $__env->endSlot(); ?>

    <div class="py-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Inventory Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                <!-- Active Products -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Active Products</h3>
                        <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-cube'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-4 w-4 text-gray-500']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold">
                            <?php echo e(number_format($overview['active_products'])); ?>

                        </div>

                        <div class="flex justify-between items-center mt-1">
                            <p class="text-xs text-muted-foreground">
                                Active inventory products
                            </p>

                            <a href="<?php echo e(route('products.index')); ?>"
                               class="text-xs font-medium hover:underline">
                                View
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Low Stock Alert</h3>
                        <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-exclamation-triangle'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-4 w-4 text-orange-500']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold text-orange-600">
                            <?php echo e(number_format($overview['low_stock_count'])); ?>

                        </div>

                        <div class="flex justify-between items-center mt-1">
                            <p class="text-xs text-muted-foreground">
                                At or below minimum stock
                            </p>

                            <a href="<?php echo e(route('low-stock.index')); ?>"
                               class="text-xs font-medium hover:underline">
                                View
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Out of Stock -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Out of Stock</h3>
                        <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-exclamation-circle'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-4 w-4 text-red-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold text-red-600">
                            <?php echo e(number_format($overview['out_of_stock_count'])); ?>

                        </div>

                        <p class="text-xs text-muted-foreground mt-1">
                            Products without available stock
                        </p>
                    </div>
                </div>

                <!-- Outstanding Orders -->
                <div class="rounded-xl border bg-card text-card-foreground shadow-sm">
                    <div class="p-4 flex justify-between items-center pb-2">
                        <h3 class="text-sm font-medium">Outstanding Orders</h3>
                        <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-shopping-cart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-4 w-4 text-blue-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
                    </div>

                    <div class="p-4 pt-0">
                        <div class="text-2xl font-bold text-blue-600">
                            <?php echo e(number_format($overview['outstanding_orders'])); ?>

                        </div>

                        <div class="flex justify-between items-center mt-1">
                            <p class="text-xs text-muted-foreground">
                                Orders awaiting delivery
                            </p>

                            <a href="<?php echo e(route('orders.index')); ?>"
                               class="text-xs font-medium hover:underline">
                                View
                            </a>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Quick Actions -->
            <div class="rounded-xl border bg-card text-card-foreground shadow-sm p-4">

                <h3 class="text-lg font-semibold mb-4">
                    Quick Actions
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                    <a href="<?php echo e(route('purchases.create', ['mode' => 'order'])); ?>"
                       class="flex items-center gap-3 p-4 rounded-lg border hover:bg-gray-50 transition-colors">
                        <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-shopping-cart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-6 w-6 text-blue-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>

                        <div>
                            <div class="font-medium">New Order</div>
                            <div class="text-xs text-muted-foreground">
                                Record materials ordered
                            </div>
                        </div>
                    </a>

                    <a href="<?php echo e(route('purchases.create')); ?>"
                       class="flex items-center gap-3 p-4 rounded-lg border hover:bg-gray-50 transition-colors">
                        <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-inbox-arrow-down'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-6 w-6 text-green-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>

                        <div>
                            <div class="font-medium">Receive Inventory</div>
                            <div class="text-xs text-muted-foreground">
                                Add incoming materials
                            </div>
                        </div>
                    </a>

                    <a href="<?php echo e(route('usage.create')); ?>"
                       class="flex items-center gap-3 p-4 rounded-lg border hover:bg-gray-50 transition-colors">
                        <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('heroicon-o-clipboard-document-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\BladeUI\Icons\Components\Svg::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-6 w-6 text-orange-600']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>

                        <div>
                            <div class="font-medium">Record Usage</div>
                            <div class="text-xs text-muted-foreground">
                                Record consumed materials
                            </div>
                        </div>
                    </a>

                </div>
            </div>

            <!-- Low Stock Products -->
            <div class="rounded-xl border bg-card text-card-foreground shadow-sm overflow-hidden">

                <div class="p-4 flex justify-between items-center border-b">
                    <h3 class="text-lg font-semibold">
                        Inventory Requiring Attention
                    </h3>

                    <a href="<?php echo e(route('low-stock.index')); ?>"
                       class="text-sm font-medium hover:underline">
                        View All
                    </a>
                </div>

                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">
                                Product
                            </th>

                            <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                Current Stock
                            </th>

                            <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                Minimum Stock
                            </th>

                            <th class="px-6 py-3 text-center text-xs text-gray-500 uppercase">
                                Status
                            </th>
                        </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $lowStockProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                            <tr class="hover:bg-gray-50">

                                <td class="px-6 py-4 text-sm">
                                    <div class="font-medium">
                                        <?php echo e($product['name']); ?>

                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php echo e($product['sku'] ?? ''); ?>

                                    </div>
                                </td>

                                <td class="px-6 py-4 text-sm text-center font-semibold">
                                    <?php echo e(number_format($product['quantity'])); ?>

                                </td>

                                <td class="px-6 py-4 text-sm text-center">
                                    <?php echo e(number_format($product['min_stock'])); ?>

                                </td>

                                <td class="px-6 py-4 text-center">

                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($product['quantity'] <= 0): ?>
                                        <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-medium">
                                                Out of Stock
                                            </span>
                                    <?php else: ?>
                                        <span class="bg-orange-100 text-orange-700 px-3 py-1 rounded-full text-xs font-medium">
                                                Low Stock
                                            </span>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                            <tr>
                                <td colspan="4"
                                    class="px-6 py-10 text-center text-green-700">
                                    All active products are above their minimum stock levels.
                                </td>
                            </tr>

                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <!-- Usage Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <div class="rounded-xl border bg-card text-card-foreground shadow-sm p-4">
                    <h3 class="text-sm font-medium">Usage Today</h3>

                    <div class="text-2xl font-bold mt-2">
                        <?php echo e(number_format($overview['usage_today'])); ?>

                    </div>

                    <p class="text-xs text-muted-foreground mt-1">
                        Usage submissions recorded for today
                    </p>
                </div>

                <div class="rounded-xl border bg-card text-card-foreground shadow-sm p-4">
                    <h3 class="text-sm font-medium">Usage This Week</h3>

                    <div class="text-2xl font-bold mt-2">
                        <?php echo e(number_format($overview['usage_this_week'])); ?>

                    </div>

                    <p class="text-xs text-muted-foreground mt-1">
                        Usage submissions Monday through Sunday
                    </p>
                </div>

            </div>

            <!-- Recent Usage -->
            <div class="rounded-xl border bg-card text-card-foreground shadow-sm overflow-hidden">

                <div class="p-4 flex justify-between items-center border-b">
                    <h3 class="text-lg font-semibold">Recent Usage</h3>

                    <a href="<?php echo e(route('usage.index')); ?>"
                       class="text-sm font-medium hover:underline">
                        Usage History
                    </a>
                </div>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $recentUsages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $usage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>

                    <div class="p-4 border-b last:border-b-0">

                        <div class="flex justify-between items-center mb-2">
                            <div class="font-medium">
                                <?php echo e($usage->creator?->name ?? 'Unknown'); ?>

                            </div>

                            <div class="text-xs text-muted-foreground">
                                <?php echo e($usage->usage_date->format('m/d/Y')); ?>

                            </div>
                        </div>

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $usage->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                            <div class="flex justify-between text-sm py-1">
                                <span>
                                    <?php echo e($item->product?->name ?? 'Unknown Product'); ?>

                                </span>

                                <span class="text-orange-600 font-medium">
                                    -<?php echo e(number_format($item->quantity)); ?>

                                    <?php echo e($item->product?->unit?->symbol ?? ''); ?>

                                </span>
                            </div>

                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                    </div>

                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>

                    <div class="p-8 text-center text-muted-foreground">
                        No usage records found.
                    </div>

                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            </div>

        </div>
    </div>

 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php /**PATH /Users/chanceanderson/Documents/inventory/resources/views/dashboard.blade.php ENDPATH**/ ?>