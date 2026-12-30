@props([
    'model',
    'options' => [],
    'selected' => '',
    'placeholder' => 'Pilih…',
    'emptyLabel' => null,
    'searchPlaceholder' => 'Ketik untuk mencari…',
    'live' => false,
    'allowEmpty' => false,
    'searchable' => true,
])

@php
    $normalized = collect($options)
        ->map(fn ($label, $value) => ['value' => (string) $value, 'label' => (string) $label])
        ->values()
        ->all();

    $selectedValue = (string) ($selected ?? '');
    $selectedLabel = '';
    $emptyText = $emptyLabel ?? $placeholder;

    foreach ($normalized as $option) {
        if ($option['value'] === $selectedValue) {
            $selectedLabel = $option['label'];
            break;
        }
    }

    if ($selectedLabel === '' && $allowEmpty) {
        $selectedLabel = $emptyText;
    }

    $componentKey = 'search-select-'.md5($model.'|'.$selectedValue.'|'.json_encode($normalized));
@endphp

<div
    x-ref="triggerWrap"
    x-data="{
        open: false,
        query: '',
        activeIndex: -1,
        selected: @js($selectedValue),
        label: @js($selectedLabel),
        options: @js($normalized),
        searchable: @js((bool) $searchable),
        panelStyle: '',
        openAbove: false,
        get filtered() {
            const search = this.query.toLowerCase().trim();
            if (! search) { return this.options; }
            return this.options.filter((option) => option.label.toLowerCase().includes(search));
        },
        positionPanel() {
            if (! this.$refs.button) { return; }
            const rect = this.$refs.button.getBoundingClientRect();
            const vh = window.innerHeight;
            const vw = window.innerWidth;
            const maxPanelHeight = Math.min(310, vh - 24);
            const spaceBelow = vh - rect.bottom - 10;
            const spaceAbove = rect.top - 10;
            const showAbove = spaceBelow < Math.min(240, maxPanelHeight) && spaceAbove > spaceBelow;
            this.openAbove = showAbove;

            const width = Math.min(Math.max(rect.width, 220), vw - 16);
            const left = Math.max(8, Math.min(rect.left, vw - width - 8));

            if (showAbove) {
                const maxH = Math.max(140, Math.min(maxPanelHeight, spaceAbove));
                this.panelStyle = `bottom:${Math.round(vh - rect.top + 6)}px; left:${Math.round(left)}px; width:${Math.round(width)}px; max-height:${Math.round(maxH)}px;`;
            } else {
                const maxH = Math.max(140, Math.min(maxPanelHeight, spaceBelow));
                this.panelStyle = `top:${Math.round(rect.bottom + 6)}px; left:${Math.round(left)}px; width:${Math.round(width)}px; max-height:${Math.round(maxH)}px;`;
            }
        },
        handleOutsideClick(event) {
            if (! this.open) { return; }
            const target = event.target;
            if (this.$refs.triggerWrap?.contains(target)) { return; }
            if (this.$refs.panel?.contains(target)) { return; }
            this.open = false;
        },
        handleScroll(event) {
            if (! this.open) { return; }
            if (this.$refs.panel && this.$refs.panel.contains(event.target)) { return; }
            if (! this.$refs.button) { this.open = false; return; }
            const rect = this.$refs.button.getBoundingClientRect();
            if (rect.bottom < 0 || rect.top > window.innerHeight) {
                this.open = false;
                return;
            }
            this.positionPanel();
        },
        toggle() {
            this.open = ! this.open;
            if (this.open) {
                this.query = '';
                this.activeIndex = -1;
                this.positionPanel();
                this.$nextTick(() => {
                    this.positionPanel();
                    if (this.searchable) {
                        this.$refs.search?.focus({ preventScroll: true });
                    }
                });
            }
        },
        move(delta) {
            if (! this.open) {
                this.toggle();
                return;
            }

            const count = this.filtered.length;
            if (count === 0) { this.activeIndex = -1; return; }
            this.activeIndex = (this.activeIndex + delta + count) % count;
            this.$nextTick(() => {
                const item = this.$refs.list?.querySelector(`[data-option-index='${this.activeIndex}']`);
                item?.scrollIntoView({ block: 'nearest' });
            });
        },
        chooseActive() {
            if (! this.open) { this.toggle(); return; }
            const option = this.filtered[this.activeIndex] ?? this.filtered[0];
            if (option) { this.choose(option.value, option.label); }
        },
        choose(value, label) {
            this.selected = value;
            this.label = label;
            this.open = false;
            this.query = '';
            this.$refs.select.value = value;
            this.$refs.select.dispatchEvent(new Event('change', { bubbles: true }));
        },
        chooseEmpty() {
            this.choose('', @js($emptyText));
        }
    }"
    x-on:click.window="handleOutsideClick($event)"
    x-on:keydown.escape.window="open = false"
    x-on:scroll.window.capture="handleScroll($event)"
    x-on:resize.window="if (open) positionPanel()"
    wire:key="{{ $componentKey }}"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    @if ($live)
        <select x-ref="select" wire:model.live="{{ $model }}" class="sr-only" tabindex="-1" aria-hidden="true">
    @else
        <select x-ref="select" wire:model="{{ $model }}" class="sr-only" tabindex="-1" aria-hidden="true">
    @endif
        @if ($allowEmpty)
            <option value="">{{ $emptyText }}</option>
        @endif
        @foreach ($options as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>

    <button
        type="button"
        x-ref="button"
        x-on:click="toggle()"
        x-on:keydown.down.prevent="move(1)"
        x-on:keydown.up.prevent="move(-1)"
        x-bind:class="open ? 'border-[var(--color-brand-accent)] bg-[var(--color-surface-input-focus)] ring-4 ring-[var(--color-focus-ring)]' : ''"
        class="panel-input flex w-full items-center justify-between gap-2 text-left"
        aria-haspopup="listbox"
        x-bind:aria-expanded="open"
    >
        <span
            class="truncate"
            x-bind:class="selected ? 'font-medium text-[var(--color-text-primary)]' : 'text-[var(--color-text-muted)]'"
            x-text="label || @js($placeholder)"
        ></span>
        <x-panel.icon
            name="chevron-down"
            class="h-4 w-4 shrink-0 transition-transform duration-150"
            x-bind:class="open ? 'rotate-180 text-[var(--color-brand-accent)]' : 'text-[var(--color-text-muted)]'"
        />
    </button>

    <template x-teleport="body">
        <div
            x-ref="panel"
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            x-bind:style="panelStyle"
            x-bind:class="openAbove ? 'origin-bottom' : 'origin-top'"
            class="panel-dropdown fixed z-[100] flex flex-col"
        >
            @if ($searchable)
                <div class="panel-dropdown-search-wrap shrink-0">
                    <input
                        x-ref="search"
                        type="search"
                        x-model="query"
                        x-on:input="activeIndex = -1"
                        x-on:keydown.down.prevent="move(1)"
                        x-on:keydown.up.prevent="move(-1)"
                        x-on:keydown.enter.prevent="chooseActive()"
                        placeholder="{{ $searchPlaceholder }}"
                        class="panel-input py-2"
                    >
                </div>
            @endif

            <ul x-ref="list" class="min-h-0 flex-1 space-y-0.5 overflow-y-auto overscroll-contain p-1.5" role="listbox">
                @if ($allowEmpty)
                    <li>
                        <button
                            type="button"
                            x-on:click="chooseEmpty()"
                            x-bind:class="selected === '' ? 'panel-dropdown-item-selected' : ''"
                            class="panel-dropdown-item justify-between"
                        >
                            <span class="truncate">{{ $emptyText }}</span>
                            <x-panel.icon name="check" class="h-4 w-4 shrink-0 text-white" x-show="selected === ''" />
                        </button>
                    </li>
                @endif

                <template x-for="(option, index) in filtered" :key="option.value">
                    <li>
                        <button
                            type="button"
                            x-bind:data-option-index="index"
                            x-on:click="choose(option.value, option.label)"
                            x-on:mouseenter="activeIndex = index"
                            x-bind:class="{
                                'panel-dropdown-item-selected': selected === option.value,
                                'panel-dropdown-item-active': selected !== option.value && activeIndex === index,
                            }"
                            class="panel-dropdown-item justify-between"
                            role="option"
                            x-bind:aria-selected="selected === option.value"
                        >
                            <span class="truncate" x-text="option.label"></span>
                            <x-panel.icon name="check" class="h-4 w-4 shrink-0 text-white" x-show="selected === option.value" />
                        </button>
                    </li>
                </template>

                <li x-show="filtered.length === 0" class="px-3 py-5 text-center text-sm text-[var(--color-text-muted)]">
                    Tidak ada hasil.
                </li>
            </ul>
        </div>
    </template>
</div>
