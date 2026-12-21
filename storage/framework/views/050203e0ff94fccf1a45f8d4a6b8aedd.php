<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['options' => [], 'placeholder' => 'Select option...', 'url' => null, 'method' => 'GET']));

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

foreach (array_filter((['options' => [], 'placeholder' => 'Select option...', 'url' => null, 'method' => 'GET']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div wire:ignore class="w-full">
    <select
        x-data="{
            tom: null,
            <?php if($attributes->has('wire:model')): ?>
                value: <?php if ((object) ($attributes->wire('model')) instanceof \Livewire\WireDirective) : ?>window.Livewire.find('<?php echo e($__livewire->getId()); ?>').entangle('<?php echo e($attributes->wire('model')->value()); ?>')<?php echo e($attributes->wire('model')->hasModifier('live') ? '.live' : ''); ?><?php else : ?>window.Livewire.find('<?php echo e($__livewire->getId()); ?>').entangle('<?php echo e($attributes->wire('model')); ?>')<?php endif; ?>,
            <?php elseif($attributes->has('x-model')): ?>
                value: <?php echo e($attributes->get('x-model')); ?>,
            <?php else: ?>
                value: null,
            <?php endif; ?>

            init() {
                if (this.tom || this.$el.tomselect) return;

                this.$nextTick(() => {
                    if (this.tom || this.$el.tomselect) return;

                    // Handle Initial Search (Unresolved Items) - Prepare Data
                    const initialSearch = this.$el.getAttribute('data-initial-search');

                    let config = {
                        items: this.value ? [this.value] : [],
                        placeholder: (initialSearch && !this.value) ? initialSearch : '<?php echo e($placeholder); ?>',
                        valueField: 'value',
                        labelField: 'text',
                        searchField: ['text'],
                        preload: 'focus',
                        plugins: ['clear_button'],
                        create: false,
                        sortField: {
                            field: 'text',
                            direction: 'asc'
                        },
                        onItemAdd: (value, item) => {
                            this.value = value;
                            if (this.tom.options[value]) {
                                this.$dispatch('option-selected', { name: '<?php echo e($attributes->get("name")); ?>', value: value, item: this.tom.options[value] });
                            }
                        },
                        onItemRemove: (value) => {
                            this.value = null;
                            /* If removed, revert placeholder to the initial product name */
                        },
                        onClear: () => {
                            this.value = null;
                        }
                    };

                    /* Pre-load initial option if label is provided */
                    let initialLabel = this.$el.getAttribute('data-initial-label');
                    if (this.value && initialLabel) {
                        config.options = [{value: this.value, text: initialLabel, type: 'unknown'}];
                        config.items = [this.value];
                    }

                    if ('<?php echo e($url); ?>') {
                        config.load = (query, callback) => {
                            let url = '<?php echo e($url); ?>';
                            const method = '<?php echo e(strtoupper($method)); ?>';
                            let body = null;

                            if (method === 'GET') {
                                url += (url.includes('?') ? '&' : '?') + 'q=' + encodeURIComponent(query);
                            } else {
                                body = JSON.stringify({ q: query });
                            }

                            /* Check for dynamic params */
                            const dataParams = this.$el.getAttribute('data-params');
                            if (dataParams) {
                                try {
                                    const params = JSON.parse(dataParams);
                                    if (method === 'GET') {
                                        const queryString = new URLSearchParams(params).toString();
                                        url += '&' + queryString;
                                    } else {
                                        body = JSON.stringify({ ...JSON.parse(body || '{}'), ...params });
                                    }
                                } catch (e) {
                                    console.error('Invalid data-params JSON', e);
                                }
                            }

                            /* Get CSRF Token from Meta Tag */
                            const csrfToken = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content');

                            fetch(url, {
                                method: method,
                                body: body,
                                credentials: 'include',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': csrfToken || ''
                                }
                            })
                                .then(response => {
                                    if (!response.ok) throw new Error('Network response was not ok');
                                    return response.json();
                                })
                                .then(json => {
                                    if (Array.isArray(json)) {
                                        callback(json);
                                    } else {
                                        console.warn('TomSelect load: Expected array, got', json);
                                        callback();
                                    }
                                })
                                .catch((error) => {
                                    console.error('TomSelect load error:', error);
                                    callback();
                                });
                        };
                    }

                    this.tom = new TomSelect(this.$el, config);

                    /* Handle Initial Search - Search on Focus */
                    this.tom.on('focus', () => {
                        /* Only trigger if no value selected and search box is empty */
                        if (initialSearch && !this.value && this.tom.getValue() === '') {
                             /* Use setTimeout to ensure focus is fully handled */
                            setTimeout(() => {
                                if (!this.tom) return;
                                this.tom.setTextboxValue(initialSearch);
                                this.tom.search(initialSearch);
                            }, 50);
                        }
                    });

                    this.$watch('value', (newValue) => {
                        if (!this.tom) return;
                        const current = this.tom.getValue();
                        if (newValue !== current) {
                            if (!newValue) {
                                this.tom.clear(true);
                            } else {
                                this.tom.setValue(newValue, true);
                            }
                        }
                    });
                });
            }
        }"
        x-init="init"
        <?php echo e($attributes->whereDoesntStartWith('wire:model')); ?>

        autocomplete="off"
    >
        <option value=""><?php echo e($placeholder); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($option['value']); ?>"><?php echo e($option['text'] ?? $option['label']); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </select>
</div>
<?php /**PATH /Users/chanceanderson/Documents/inventory/resources/views/components/tom-select.blade.php ENDPATH**/ ?>