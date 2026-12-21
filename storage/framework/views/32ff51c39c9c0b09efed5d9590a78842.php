<?php use PowerComponents\LivewirePowerGrid\Providers\SupportLivewireVersions; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(SupportLivewireVersions::isV4()): ?>
        <?php
        $__scriptKey = '1316960332-0';
        ob_start();
    ?>
        <script>
            this.$js('pgRowTemplates', (rowTemplates) => {
                window['pgRowTemplates_' + $wire.id] = JSON.parse(rowTemplates);
            })
            this.$js('pgResourceIcons', (icons) => {
                window.pgResourceIcons = JSON.parse(icons);
            })
            this.$js('pgActions', (actions) => {
                window['pgActions_' + $wire.id] = JSON.parse(actions);
                window.dispatchEvent(new CustomEvent('pg:actions-updated', { detail: { id: $wire.id } }));
            })
            this.$js('pgActionsHeader', (actions) => {
                window['pgActionsHeader_' + $wire.id] = JSON.parse(actions);
                window.dispatchEvent(new CustomEvent('pg:actions-updated', { detail: { id: $wire.id } }));
            })
        </script>
        <?php
        $__output = ob_get_clean();

        \Livewire\store($this)->push('scripts', $__output, $__scriptKey)
    ?>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /Users/chanceanderson/Documents/inventory/vendor/power-components/livewire-powergrid/src/Providers/../../resources/views/components/support-livewire-v4.blade.php ENDPATH**/ ?>