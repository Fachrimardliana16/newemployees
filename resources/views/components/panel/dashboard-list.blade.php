@props(['title', 'subtitle' => null, 'icon' => 'chart', 'items' => [], 'empty' => 'Belum ada data.'])

<section class="panel-card overflow-hidden">
    <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
            <x-panel.icon :name="$icon" class="h-4 w-4" />
        </span>
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-slate-900">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse ($items as $item)
            <div class="flex items-start gap-3 px-5 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $item['title'] }}</p>
                    @if (! empty($item['meta']))
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $item['meta'] }}</p>
                    @endif
                </div>
                @if (! empty($item['value']))
                    <span class="shrink-0 text-right text-xs font-semibold text-slate-700">{{ $item['value'] }}</span>
                @endif
            </div>
        @empty
            <p class="px-5 py-8 text-center text-sm text-slate-400">{{ $empty }}</p>
        @endforelse
    </div>
</section>
