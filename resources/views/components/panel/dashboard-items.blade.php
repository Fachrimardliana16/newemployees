@props(['title' => null, 'items' => [], 'empty' => 'Belum ada data.', 'icon' => null, 'numbered' => false])

<div>
    @if ($title)
        <div class="flex items-center gap-2">
            @if ($icon)
                <x-panel.icon :name="$icon" class="h-4 w-4 text-slate-400" />
            @endif
            <h3 class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ $title }}</h3>
        </div>
    @endif

    <div class="mt-2 divide-y divide-slate-100">
        @forelse ($items as $item)
            <div class="flex items-start gap-3 py-2.5">
                @if ($numbered)
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-slate-100 text-[10px] font-bold tabular-nums text-slate-500">{{ $loop->iteration }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $item['title'] }}</p>
                    @if (! empty($item['meta']))
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $item['meta'] }}</p>
                    @endif
                </div>
                @if (! empty($item['value']))
                    <span class="shrink-0 text-right text-xs font-semibold tabular-nums text-slate-600">{{ $item['value'] }}</span>
                @endif
            </div>
        @empty
            <p class="py-5 text-center text-xs text-slate-400">{{ $empty }}</p>
        @endforelse
    </div>
</div>
