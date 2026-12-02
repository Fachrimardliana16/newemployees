@props(['groups' => [], 'panel' => [], 'mobileHidden' => false])

<aside
    id="panel-sidebar"
    x-cloak
    :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
    @class([
        'panel-sidebar fixed left-0 top-0 z-50 flex h-dvh w-72 transform flex-col overflow-hidden bg-brand-800 text-blue-50 lg:translate-x-0',
        'max-lg:hidden' => $mobileHidden,
    ])
>
    <div class="flex shrink-0 items-center gap-3 px-6 py-6" :class="collapsed && 'lg:justify-center lg:gap-0 lg:px-0'">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-lg font-extrabold tracking-tight text-white ring-1 ring-white/20">
            SP
        </div>
        <div class="min-w-0" :class="collapsed && 'lg:hidden'">
            <p class="text-base font-bold leading-tight text-white">SIMPEG</p>
            <p class="truncate text-xs text-blue-200">{{ $panel['label'] ?? 'Panel' }}</p>
        </div>
        <button type="button" class="ml-auto rounded-lg p-1.5 text-blue-200 hover:bg-white/10 lg:hidden" @click="sidebar = false" aria-label="Tutup menu">
            <x-panel.icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <nav class="min-h-0 flex-1 space-y-6 overflow-y-auto overscroll-contain px-3 pb-6" :class="collapsed && 'lg:space-y-3'">
        @foreach ($groups as $group)
            <div>
                @if (! $loop->first)
                    <div aria-hidden="true" class="mx-2 mb-2 hidden border-t border-white/25" :class="collapsed && 'lg:block'"></div>
                @endif
                @if (! empty($group['label']))
                    <p class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-blue-300" :class="collapsed && 'lg:hidden'">{{ $group['label'] }}</p>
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

                            if ($active && ! empty($item['active_query'])) {
                                foreach ($item['active_query'] as $param => $expected) {
                                    if ((string) request()->query($param, '') !== (string) $expected) {
                                        $active = false;
                                        break;
                                    }
                                }
                            }
                        @endphp
                        <li>
                            <a
                                href="{{ isset($item['url']) ? $item['url'] : route($item['route'], $item['params'] ?? []) }}"
                                title="{{ $item['label'] }}"
                                aria-label="{{ $item['label'] }}"
                                @class([
                                    'group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                                    'bg-white text-brand-800 shadow-sm' => $active,
                                    'text-blue-100 hover:bg-white/10 hover:text-white' => ! $active,
                                ])
                                :class="collapsed && 'lg:justify-center lg:gap-0 lg:px-0'"
                            >
                                <x-panel.icon :name="$item['icon'] ?? 'dashboard'" class="h-5 w-5 shrink-0" />
                                <span class="truncate" :class="collapsed && 'lg:hidden'">{{ $item['label'] }}</span>

                                @if (! empty($item['badge']))
                                    <span @class([
                                        'ml-auto rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                                        'bg-amber-400 text-brand-900' => ! $active,
                                        'bg-amber-500 text-white' => $active,
                                    ]) :class="collapsed && 'lg:hidden'">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>

                                    <span x-show="collapsed" class="absolute right-2 top-2 hidden h-1.5 w-1.5 rounded-full bg-amber-400 lg:block"></span>
                                @endif

                                @if (! empty($item['external']))
                                    <x-panel.icon name="external" class="ml-auto h-3.5 w-3.5 shrink-0 opacity-60" x-bind:class="collapsed && 'lg:hidden'" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/10 px-3 py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
        <p class="px-3 text-[11px] font-semibold tracking-wide text-blue-300" :class="collapsed && 'lg:hidden'">Tirta Periwra 2026</p>
        <p class="hidden text-center text-[10px] font-bold tracking-[0.16em] text-blue-300" :class="collapsed && 'lg:block'">TP</p>
    </div>
</aside>
