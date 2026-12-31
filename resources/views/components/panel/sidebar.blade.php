@props(['groups' => [], 'panel' => [], 'mobileHidden' => false])

<aside
    id="panel-sidebar"
    :class="{ 'translate-x-0': sidebar, '-translate-x-full': ! sidebar }"
    @class([
        'panel-sidebar fixed left-0 top-0 z-50 flex h-dvh w-72 -translate-x-full transform flex-col overflow-hidden border-r border-brand-700/40 bg-gradient-to-b from-brand-900 via-brand-800 to-brand-900 text-blue-50 lg:translate-x-0',
        'max-lg:hidden' => $mobileHidden,
    ])
>
    <div class="panel-sidebar-brand flex shrink-0 items-center gap-3 px-6 py-6">
        <div class="preserve-light flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm ring-1 ring-white/30">
            <img src="{{ asset('assets/images/logo-pdam.webp') }}" alt="Logo Perumda Air Minum Tirta Perwira" class="h-full w-full object-contain">
        </div>
        <div class="panel-sidebar-label min-w-0">
            <p class="text-base font-bold leading-tight text-white">SIMPEG</p>
            <p class="truncate text-xs text-blue-200">{{ $panel['label'] ?? 'Panel' }}</p>
        </div>
        <button type="button" class="ml-auto rounded-lg p-1.5 text-blue-200 hover:bg-white/10 lg:hidden" @click="sidebar = false" aria-label="Tutup menu">
            <x-panel.icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <nav class="panel-sidebar-nav min-h-0 flex-1 space-y-6 overflow-y-auto overscroll-contain px-3 pb-6">
        @foreach ($groups as $group)
            <div>
                @if (! $loop->first)
                    <div aria-hidden="true" class="panel-sidebar-collapsed-only mx-2 mb-2 hidden border-t border-white/25"></div>
                @endif
                @if (! empty($group['label']))
                    <p class="panel-sidebar-label px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-blue-300">{{ $group['label'] }}</p>
                @endif
                <ul class="space-y-1">
                    @foreach ($group['items'] as $item)
                        @php
                            $active = isset($item['route']) && request()->routeIs($item['active'] ?? $item['route']);

                            if ($active && ! empty($item['match_params'])) {
                                foreach ($item['match_params'] as $param) {
                                    if ((string) request()->route($param) !== (string) ($item['params'][$param] ?? '')) {
                                        $active = false;
                                        break;
                                    }
                                }
                            }
                        @endphp
                        <li>
                            <a
                                href="{{ isset($item['url']) ? $item['url'] : route($item['route'], $item['params'] ?? []) }}"
                                @if (empty($item['external']) && empty($item['url'])) wire:navigate @endif
                                title="{{ $item['label'] }}"
                                aria-label="{{ $item['label'] }}"
                                @if ($active) aria-current="page" @endif
                                @class([
                                    'panel-sidebar-link group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                                    'bg-white text-brand-800 shadow-sm' => $active,
                                    'text-blue-100 hover:bg-white/10 hover:text-white' => ! $active,
                                ])
                            >
                                <x-panel.icon :name="$item['icon'] ?? 'dashboard'" class="h-5 w-5 shrink-0" />
                                <span class="panel-sidebar-label truncate">{{ $item['label'] }}</span>

                                @if (! empty($item['badge']))
                                    <span @class([
                                        'panel-sidebar-label ml-auto rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                                        'bg-amber-400 text-brand-900' => ! $active,
                                        'bg-amber-500 text-white' => $active,
                                    ])>{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>

                                    <span class="panel-sidebar-collapsed-only absolute right-2 top-2 hidden h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                @endif

                                @if (! empty($item['external']))
                                    <x-panel.icon name="external" class="panel-sidebar-label ml-auto h-3.5 w-3.5 shrink-0 opacity-60" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/10 px-3 py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
        <p class="panel-sidebar-label px-3 text-[11px] font-semibold tracking-wide text-blue-300">Perumda Air Minum Tirta Perwira · 2026</p>
        <p class="panel-sidebar-collapsed-only hidden text-center text-[10px] font-bold tracking-[0.16em] text-blue-300">TP</p>
    </div>
</aside>
