@props([
    'label' => '',
    'value' => '',
    'hint' => null,
    'icon' => 'document',
])

<div class="panel-card p-4 sm:p-5">
    <div class="flex items-center justify-between gap-3">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
            <x-panel.icon :name="$icon" class="h-4 w-4" />
        </span>
    </div>
    <p class="mt-2 truncate text-2xl font-bold tracking-tight text-slate-900">{{ $value }}</p>
    @if (filled($hint))
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
