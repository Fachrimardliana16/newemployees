@props(['model' => 'perPage'])

<span class="flex items-center gap-2 text-xs font-semibold text-slate-500">
    Baris
    <span class="relative inline-block">
        <select
            wire:model.live="{{ $model }}"
            aria-label="Jumlah data per halaman"
            class="cursor-pointer appearance-none rounded-lg border border-slate-200 bg-white py-1.5 text-xs font-semibold text-slate-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200" style="padding-left: 0.625rem; padding-right: 2.25rem;"
        >
            @foreach (['5', '10', '20', '50', '100', 'all'] as $option)
                <option value="{{ $option }}">{{ $option === 'all' ? 'Semua' : $option }}</option>
            @endforeach
        </select>
        <x-panel.icon name="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
    </span>
</span>
