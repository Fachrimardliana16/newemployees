@props([
    'model',
    'options' => [],
    'selected' => [],
    'placeholder' => 'Pilih…',
    'searchPlaceholder' => 'Cari…',
    'name' => null,
])

@php
    $selectedValues = collect(is_array($selected) ? $selected : [])
        ->map(fn ($value) => (string) $value)
        ->all();

    $selectedLabels = collect($options)
        ->filter(fn ($label, $value) => in_array((string) $value, $selectedValues, true));

    $selectedCount = $selectedLabels->count();
    $optionValues = array_map('strval', array_keys($options));
    $summary = $selectedCount === 0
        ? $placeholder
        : ($selectedCount === 1 ? $selectedLabels->first() : $selectedCount.' pegawai dipilih');
@endphp

<div
    x-data="{
        open: false,
        query: '',
        matches(label) {
            if (! this.query.trim()) return true;
            return String(label).toLowerCase().includes(this.query.toLowerCase());
        }
    }"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    {{ $attributes->merge(['class' => 'relative']) }}
>
    <button
        type="button"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open"
        class="panel-input relative flex w-full items-center text-left"
        style="padding-right: 2.75rem;"
        aria-haspopup="listbox"
    >
        <span class="truncate {{ $selectedCount === 0 ? 'text-slate-400' : 'text-slate-900' }}">{{ $summary }}</span>
        <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center">
            <x-panel.icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
        </span>
    </button>

    @if ($selectedLabels->isNotEmpty())
        <div class="mt-2 flex flex-wrap gap-1">
            @foreach ($selectedLabels->take(4) as $label)
                <span class="panel-badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ \Illuminate\Support\Str::limit($label, 24) }}</span>
            @endforeach
            @if ($selectedCount > 4)
                <span class="panel-badge bg-slate-100 text-slate-600">+{{ $selectedCount - 4 }}</span>
            @endif
        </div>
    @endif

    <div
        x-show="open"
        x-cloak
        class="absolute z-[100] mt-1 w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
    >
        <div class="border-b border-slate-100 p-2">
            <input
                type="search"
                x-model="query"
                placeholder="{{ $searchPlaceholder }}"
                class="panel-input h-9 text-sm"
            >
        </div>

        <div class="max-h-64 overflow-y-auto p-1" role="listbox" aria-multiselectable="true">
            @foreach ($options as $value => $label)
                <label
                    x-show="matches(@js($label))"
                    class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    <input
                        type="checkbox"
                        wire:model.live="{{ $model }}"
                        value="{{ $value }}"
                        @if ($name) name="{{ $name }}" @endif
                        @checked(in_array((string) $value, $selectedValues, true))
                        class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500"
                    >
                    <span class="truncate">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-3 py-2 text-xs">
            <span class="font-semibold text-slate-500">{{ $selectedCount }} dipilih</span>
            <div class="flex items-center gap-2">
                <button type="button" x-on:click="$wire.set('{{ $model }}', @js($optionValues), true)" class="font-semibold text-brand-700 hover:text-brand-800">Pilih semua</button>
                <span class="text-slate-300">|</span>
                <button type="button" x-on:click="$wire.set('{{ $model }}', [], true)" class="font-semibold text-slate-500 hover:text-slate-700">Kosongkan</button>
                <span class="text-slate-300">|</span>
                <button type="button" x-on:click="open = false" class="font-semibold text-slate-500 hover:text-slate-700">Tutup</button>
            </div>
        </div>
    </div>
</div>
