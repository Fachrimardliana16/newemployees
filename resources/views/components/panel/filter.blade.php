@props([
    'active' => 0,
    'summary' => null,
    'label' => 'Filter',
])

<div x-data="{ open: {{ (int) $active > 0 ? 'true' : 'false' }} }" class="space-y-3">
    <div class="flex flex-wrap items-center gap-3 text-sm">
        @if (filled($summary))
            <span class="text-slate-500">{{ $summary }}</span>
        @endif

        <div class="ml-auto flex flex-wrap items-center gap-2">
            {{ $actions ?? '' }}

            <button
                type="button"
                x-on:click="open = ! open"
                x-bind:aria-expanded="open"
                class="panel-btn-secondary px-3 py-2 text-xs"
            >
                <x-panel.icon name="search" class="h-4 w-4" />
                {{ $label }}
                @if ((int) $active > 0)
                    <span class="rounded-full bg-brand-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $active }}</span>
                @endif
            </button>
        </div>
    </div>

    <div x-show="open" x-cloak x-transition class="panel-card p-4 sm:p-5">
        {{ $slot }}
    </div>
</div>
