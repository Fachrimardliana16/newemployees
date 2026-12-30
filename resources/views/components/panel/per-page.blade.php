@props(['model' => 'perPage'])

<span class="inline-flex items-center gap-2 text-xs font-semibold text-[var(--color-text-secondary)]">
    Baris
    <span class="relative inline-block">
        <select
            wire:model.live="{{ $model }}"
            aria-label="Jumlah data per halaman"
            class="cursor-pointer appearance-none rounded-lg border border-[var(--color-border-default)] bg-[var(--color-surface-card)] py-1.5 pl-2.5 pr-8 text-xs font-semibold text-[var(--color-text-primary)] transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
        >
            @foreach (['5', '10', '20', '50', '100', 'all'] as $option)
                <option value="{{ $option }}">{{ $option === 'all' ? 'Semua' : $option }}</option>
            @endforeach
        </select>
        <x-panel.icon name="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-text-muted)]" />
    </span>
</span>
