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
    'name' => null,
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
    x-data="{
        open: false,
        query: '',
        activeIndex: -1,
        selected: @js($selectedValue),
        label: @js($selectedLabel),
        options: @js($normalized),
        searchable: @js((bool) $searchable),
        panelStyle: '',
        get filtered() {
            const search = this.query.toLowerCase().trim();
            if (! search) { return this.options; }
            return this.options.filter((option) => option.label.toLowerCase().includes(search));
        },
        toggle() {
            this.open = ! this.open;
            if (this.open) {
                const rect = this.$refs.button.getBoundingClientRect();
                const panelHeight = 280;
                const spaceBelow = window.innerHeight - rect.bottom;
                const spaceAbove = rect.top;
                const top = spaceBelow < panelHeight && spaceAbove > spaceBelow
                    ? Math.max(8, rect.top - panelHeight - 4)
                    : Math.min(rect.bottom + 4, window.innerHeight - panelHeight - 8);
                const width = Math.min(rect.width, window.innerWidth - 16);
                const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
                this.panelStyle = 'top:' + Math.max(8, top) + 'px; left:' + left + 'px; width:' + width + 'px;';
                this.query = '';
                this.activeIndex = -1;
                if (this.searchable) {
                    this.$nextTick(() => this.$refs.search?.focus());
                }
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
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    x-on:scroll.window="open = false"
    x-on:resize.window="open = false"
    wire:key="{{ $componentKey }}"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    @if ($live)
        <select x-ref="select" wire:model.live="{{ $model }}" @if ($name) name="{{ $name }}" @endif class="sr-only" tabindex="-1" aria-hidden="true">
    @else
        <select x-ref="select" wire:model="{{ $model }}" @if ($name) name="{{ $name }}" @endif class="sr-only" tabindex="-1" aria-hidden="true">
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
        class="panel-input relative flex w-full items-center text-left"
        style="padding-right: 2.75rem;"
        aria-haspopup="listbox"
        x-bind:aria-expanded="open"
    >
        <span class="truncate" x-text="label || @js($placeholder)"></span>
        <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center">
            <x-panel.icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-bind:style="panelStyle"
        class="fixed z-[100] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
    >
        @if ($searchable)
            <div class="border-b border-slate-100 p-2">
                <input
                    x-ref="search"
                    type="search"
                    x-model="query"
                    x-on:input="activeIndex = -1"
                    x-on:keydown.down.prevent="move(1)"
                    x-on:keydown.up.prevent="move(-1)"
                    x-on:keydown.enter.prevent="chooseActive()"
                    placeholder="{{ $searchPlaceholder }}"
                    class="panel-input h-9 text-sm"
                >
            </div>
        @endif

        <ul class="max-h-56 overflow-y-auto p-1" role="listbox">
            @if ($allowEmpty)
                <li>
                    <button
                        type="button"
                        x-on:click="chooseEmpty()"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm text-slate-600 hover:bg-slate-50"
                    >
                        <span class="truncate">{{ $emptyText }}</span>
                        <x-panel.icon name="check" class="h-4 w-4 shrink-0 text-brand-600" x-show="selected === ''" />
                    </button>
                </li>
            @endif

            <template x-for="(option, index) in filtered" :key="option.value">
                <li>
                    <button
                        type="button"
                        x-on:click="choose(option.value, option.label)"
                        x-bind:class="activeIndex === index ? 'bg-brand-50 text-brand-800' : 'text-slate-700 hover:bg-slate-50'"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm"
                        role="option"
                        x-bind:aria-selected="selected === option.value"
                    >
                        <span class="truncate" x-text="option.label"></span>
                        <x-panel.icon name="check" class="h-4 w-4 shrink-0 text-brand-600" x-show="selected === option.value" />
                    </button>
                </li>
            </template>

            <li x-show="filtered.length === 0" class="px-3 py-4 text-center text-sm text-slate-400">
                Tidak ada hasil.
            </li>
        </ul>
    </div>
</div>
