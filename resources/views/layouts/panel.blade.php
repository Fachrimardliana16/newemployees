<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SIP' }} — {{ \App\Support\PanelContext::current()['label'] }} — Perumdam Purbalingga</title>
    <script>
        try {
            if (window.localStorage.getItem('panelSidebarCollapsed') === '1') {
                document.documentElement.dataset.panelSidebar = 'collapsed';
            }
        } catch (error) {
            // Storage can be unavailable (private mode); keep the sidebar expanded.
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        select.panel-input:not([multiple]) {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke-width='1.8' stroke='%2394a3b8'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='m19.5 8.25-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem 1rem;
            padding-right: 2.75rem;
        }

        select.panel-input[multiple] {
            padding-right: 0.875rem;
        }

        .panel-table th {
            text-align: center;
            position: relative;
        }

        .panel-table th:not(:last-child)::after {
            content: "|";
            position: absolute;
            right: 0.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: #cbd5e1;
            font-weight: 400;
            line-height: 1;
        }

        .panel-table td[data-label="Aksi"] {
            white-space: nowrap;
        }

        .panel-table td[data-label="Aksi"] > div {
            flex-wrap: nowrap;
        }
    </style>
    @livewireStyles
</head>
<body class="min-h-full bg-slate-100 text-slate-900 antialiased">
    @php
        $panel = \App\Support\PanelContext::current();
        $user = auth()->user();
        $isUserPanel = $panel['key'] === 'user';

        $switchPanels = collect(\App\Support\PanelContext::PANELS)
            ->filter(fn (array $item, string $key): bool => $user !== null
                && $key !== $panel['key']
                && \App\Support\PanelContext::canAccess($key, $user));

        $hasEmployee = $panel['key'] !== 'user' || \App\Support\EmployeeResolver::for($user) !== null;

        $bottomNav = match ($panel['key']) {
            'user' => array_values(array_filter([
                ['label' => 'Dashboard', 'icon' => 'dashboard', 'url' => \App\Support\PanelContext::route('dashboard'), 'active' => request()->routeIs('panel.user.dashboard')],
                $hasEmployee ? ['label' => 'Dokumen', 'icon' => 'folder-open', 'url' => \App\Support\PanelContext::route('documents.index'), 'active' => request()->routeIs('panel.user.documents.*')] : null,
                $hasEmployee ? ['label' => 'Absensi', 'icon' => 'camera', 'url' => \App\Support\PanelContext::route('attendance.record'), 'active' => request()->routeIs('panel.user.attendance.record'), 'highlight' => true] : null,
                $hasEmployee ? ['label' => 'Surat', 'icon' => 'document-text', 'url' => \App\Support\PanelContext::route('letters.index', ['type' => 'tugas']), 'active' => request()->routeIs('panel.user.letters.*')] : null,
                ['label' => 'Profil', 'icon' => 'user-circle', 'url' => \App\Support\PanelContext::route('profile'), 'active' => request()->routeIs('panel.user.profile')],
            ])),
            default => [],
        };
    @endphp

    <div
        x-data="{
            sidebar: false,
            collapsed: false,
            init() {
                try {
                    this.collapsed = localStorage.getItem('panelSidebarCollapsed') === '1';
                } catch (error) {
                    this.collapsed = false;
                }

                this.applySidebarState();
                this.$watch('collapsed', () => this.applySidebarState());
            },
            applySidebarState() {
                document.documentElement.dataset.panelSidebar = this.collapsed ? 'collapsed' : 'expanded';

                try {
                    localStorage.setItem('panelSidebarCollapsed', this.collapsed ? '1' : '0');
                } catch (error) {
                    // Ignore storage failures; the state still works for this session.
                }
            },
            toggleSidebar() {
                this.collapsed = ! this.collapsed;
            },
        }"
        @keydown.escape.window="sidebar = false"
    >
        <div x-cloak x-show="sidebar" class="fixed inset-0 z-[45] bg-slate-900/50 backdrop-blur-sm lg:hidden" @click="sidebar = false"></div>

        <x-panel.sidebar
            :groups="\App\Support\PanelMenu::groups($panel['key'], $user)"
            :panel="$panel"
        />

        <div class="panel-shell min-h-screen">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button type="button" class="hidden rounded-xl border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-50 lg:inline-flex" x-on:click="toggleSidebar()" x-bind:aria-label="collapsed ? 'Bentangkan menu samping' : 'Ciutkan menu samping'" x-bind:aria-expanded="(! collapsed).toString()" aria-controls="panel-sidebar">
                        <x-panel.icon name="menu" class="h-5 w-5" />
                    </button>

                    <button type="button" class="rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                        <x-panel.icon name="menu" class="h-5 w-5" />
                    </button>

                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $heading ?? $panel['label'] }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $panel['description'] }}</p>
                    </div>

                    <div class="ml-auto flex items-center gap-2 sm:gap-3">
                        <span class="hidden rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 md:inline-flex">
                            {{ $user?->getRoleNames()->first() ?? 'user' }}
                        </span>

                        <livewire:panel.notification-bell />

                        <div class="relative" x-data="{ profile: false }" @click.outside="profile = false">
                            <button
                                type="button"
                                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-2 text-left transition hover:bg-slate-50"
                                @click="profile = !profile"
                            >
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-700 text-xs font-bold text-white">
                                    {{ mb_strtoupper(mb_substr($user?->name ?? 'U', 0, 1)) }}
                                </span>
                                <span class="hidden min-w-0 sm:block">
                                    <span class="block max-w-32 truncate text-xs font-semibold text-slate-900">{{ $user?->name ?? 'User' }}</span>
                                    <span class="block text-[10px] capitalize text-slate-500">{{ $user?->getRoleNames()->first() ?? 'user' }}</span>
                                </span>
                                <x-panel.icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                            </button>

                            <div x-show="profile" x-cloak class="absolute right-0 z-50 mt-2 w-64 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                                <div class="border-b border-slate-100 px-4 py-3">
                                    <p class="truncate text-sm font-bold text-slate-900">{{ $user?->name ?? 'User' }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $user?->email }}</p>
                                    <p class="mt-1 inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold capitalize text-brand-700">
                                        {{ $user?->getRoleNames()->first() ?? 'user' }}
                                    </p>
                                </div>

                                <div class="p-2">
                                    <a href="{{ \App\Support\PanelContext::route('profile') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        <x-panel.icon name="user-circle" class="h-4 w-4" />
                                        Profil Saya
                                    </a>
                                    <a href="{{ \App\Support\PanelContext::route('notification-settings') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        <x-panel.icon name="bell" class="h-4 w-4" />
                                        Pengaturan Notifikasi
                                    </a>
                                    <a href="{{ \App\Support\PanelContext::route('manual-book') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                        <x-panel.icon name="book" class="h-4 w-4" />
                                        Manual Book
                                    </a>
                                    @if ($panel['key'] === 'employee')
                                        <a href="{{ \App\Support\PanelContext::route('my-activity.index') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                            <x-panel.icon name="clipboard" class="h-4 w-4" />
                                            Log Aktivitas Saya
                                        </a>
                                    @endif

                                    @if ($isUserPanel)
                                        <a href="{{ \App\Support\PanelContext::route('permissions.index') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                            <x-panel.icon name="calendar" class="h-4 w-4" />
                                            Izin & Cuti
                                        </a>
                                        <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                            <x-panel.icon name="clock" class="h-4 w-4" />
                                            Absensi Saya
                                        </a>
                                    @endif
                                </div>

                                @if ($switchPanels->isNotEmpty())
                                    <div class="border-t border-slate-100 p-2">
                                        <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pindah panel</p>
                                        @foreach ($switchPanels as $key => $item)
                                            <a href="{{ route("panel.$key.dashboard") }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                                <x-panel.icon :name="$key === 'admin' ? 'cog' : ($key === 'employee' ? 'user-group' : 'user')" class="h-4 w-4" />
                                                {{ $item['label'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="border-t border-slate-100 p-2">
                                    <form method="POST" action="{{ route('panel.logout') }}">
                                        @csrf
                                        <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                            <x-panel.icon name="logout" class="h-4 w-4" />
                                            Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl overflow-x-hidden px-4 py-6 sm:px-6 lg:px-8 {{ $bottomNav !== [] ? 'pb-32 lg:pb-6' : '' }}">
                @if (session('success'))
                    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <x-panel.icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('success') }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <x-panel.icon name="x" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('error') }}</p>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="mx-auto w-full max-w-7xl px-4 pb-8 text-xs text-slate-400 sm:px-6 lg:px-8 {{ $bottomNav !== [] ? 'max-lg:hidden' : '' }}">
                SIP Perumdam Purbalingga · {{ now()->year }}
            </footer>
        </div>

        @if ($bottomNav !== [])
            <nav
                data-bottom-nav
                aria-label="Navigasi utama"
                class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[max(0.35rem,env(safe-area-inset-bottom))] pl-[env(safe-area-inset-left)] pr-[env(safe-area-inset-right)] shadow-[0_-6px_24px_rgba(15,23,42,0.08)] backdrop-blur lg:hidden"
            >
                <div class="mx-auto grid h-16 max-w-lg" style="grid-template-columns: repeat({{ count($bottomNav) }}, minmax(0, 1fr));">
                    @foreach ($bottomNav as $item)
                        <a
                            href="{{ $item['url'] }}"
                            @class([
                                'relative flex flex-col items-center justify-end gap-1 px-1 pb-2 text-[10px] transition',
                                'font-bold text-brand-700' => ! empty($item['highlight']),
                                'font-semibold text-brand-700' => empty($item['highlight']) && $item['active'],
                                'font-semibold text-slate-500 hover:text-slate-700' => empty($item['highlight']) && ! $item['active'],
                            ])
                            @if ($item['active']) aria-current="page" @endif
                        >
                            @if (! empty($item['highlight']))
                                <span
                                    @class([
                                        'absolute -top-5 left-1/2 z-10 flex h-14 w-14 -translate-x-1/2 items-center justify-center rounded-full text-white shadow-lg ring-4 ring-white transition',
                                        'bg-brand-700 shadow-brand-700/30' => $item['active'],
                                        'bg-brand-600 shadow-brand-600/30' => ! $item['active'],
                                    ])
                                >
                                    <x-panel.icon :name="$item['icon']" class="h-6 w-6" />
                                </span>
                                <span class="whitespace-nowrap">{{ $item['label'] }}</span>
                            @else
                                <x-panel.icon :name="$item['icon']" class="h-6 w-6" />
                                <span class="whitespace-nowrap">{{ $item['label'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif
    </div>

    @livewireScripts
</body>
</html>
