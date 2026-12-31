<!DOCTYPE html>
<html lang="id" class="h-full bg-[var(--color-surface-canvas)]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('color-scheme');
                var valid = saved === 'light' || saved === 'dark' ? saved : 'light dark';
                document.querySelector('meta[name="color-scheme"]').content = valid;
                var sysDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var resolved = valid === 'dark' || (valid === 'light dark' && sysDark) ? 'dark' : 'light';
                document.documentElement.dataset.theme = valid === 'light dark' ? 'system' : valid;
                document.documentElement.dataset.resolvedTheme = resolved;
            } catch (e) {}
        })();
    </script>
    <meta name="theme-color" content="#1D4ED8">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SIMPEG PDAM">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="/images/icons/icon-192x192.png">
    <link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
    <title>{{ $title ?? 'SIMPEG' }} — {{ \App\Support\PanelContext::current()['label'] }} — Perumda Air Minum Tirta Perwira</title>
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
    @livewireStyles
</head>
<body class="panel-app min-h-full bg-[var(--color-surface-canvas)] text-[var(--color-text-primary)] antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-xl focus:bg-brand-700 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
        Lewati ke konten utama
    </a>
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
        x-on:livewire:navigated.window="sidebar = false"
    >
        <div x-cloak x-show="sidebar" class="fixed inset-0 z-[45] bg-slate-900/50 backdrop-blur-sm lg:hidden" @click="sidebar = false"></div>

        <x-panel.sidebar
            :groups="\App\Support\PanelMenu::groups($panel['key'], $user)"
            :panel="$panel"
        />

        <div class="panel-shell min-h-screen">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div class="flex h-14 items-center gap-2.5 px-4 sm:h-16 sm:gap-3 sm:px-6 lg:px-8">
                    <button type="button" class="panel-btn-icon hidden lg:inline-flex" x-on:click="toggleSidebar()" x-bind:aria-label="collapsed ? 'Bentangkan menu samping' : 'Ciutkan menu samping'" x-bind:aria-expanded="(! collapsed).toString()" aria-controls="panel-sidebar">
                        <x-panel.icon name="menu" class="h-5 w-5" />
                    </button>

                    <button type="button" class="panel-btn-icon lg:hidden" @click="sidebar = true" aria-label="Buka menu">
                        <x-panel.icon name="menu" class="h-5 w-5" />
                    </button>

                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $heading ?? $panel['label'] }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $panel['description'] }}</p>
                    </div>

                    <div class="ml-auto flex items-center gap-2 sm:gap-2.5">
                        <span class="hidden rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 md:inline-flex">
                            {{ $user?->getRoleNames()->first() ?? 'user' }}
                        </span>

                        <button
                            type="button"
                            x-data
                            x-on:click="$store.theme && $store.theme.toggle()"
                            x-bind:aria-label="$store.theme && $store.theme.resolved === 'dark' ? 'Beralih ke tema terang' : 'Beralih ke tema gelap'"
                            x-bind:title="$store.theme && $store.theme.resolved === 'dark' ? 'Mode Terang' : 'Mode Gelap'"
                            class="panel-btn-icon"
                            aria-label="Ganti tema tampilan"
                        >
                            <x-panel.icon name="sun" class="h-5 w-5" x-show="$store.theme && $store.theme.resolved === 'dark'" x-cloak />
                            <x-panel.icon name="moon" class="h-5 w-5" x-show="! $store.theme || $store.theme.resolved !== 'dark'" />
                        </button>

                        <livewire:panel.notification-bell />

                        <div class="relative" x-data="{ profile: false }" @click.outside="profile = false">
                            <button
                                type="button"
                                class="flex items-center gap-2 rounded-xl border border-[var(--color-border-default)] bg-[var(--color-surface-card)] py-1.5 pl-1.5 pr-2 text-left transition-all duration-150 hover:border-[var(--color-border-brand)] hover:bg-[var(--color-brand-soft-bg)] active:scale-[0.98]"
                                @click="profile = !profile"
                                aria-label="Menu profil"
                                x-bind:aria-expanded="profile.toString()"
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

                            <div
                                x-show="profile"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                class="panel-dropdown absolute right-0 z-50 mt-2 w-64 max-w-[calc(100vw-2rem)] origin-top-right"
                            >
                                <div class="panel-dropdown-header">
                                    <p class="truncate text-sm font-bold text-[var(--color-text-primary)]">{{ $user?->name ?? 'User' }}</p>
                                    <p class="truncate text-xs text-[var(--color-text-muted)]">{{ $user?->email }}</p>
                                    <p class="mt-1.5 inline-flex rounded-full bg-brand-600 px-2.5 py-0.5 text-[10px] font-semibold capitalize text-white shadow-sm">
                                        {{ $user?->getRoleNames()->first() ?? 'user' }}
                                    </p>
                                </div>

                                <div class="p-2">
                                    <a href="{{ \App\Support\PanelContext::route('profile') }}" wire:navigate class="panel-dropdown-item">
                                        <x-panel.icon name="user-circle" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                        Profil Saya
                                    </a>
                                    <a href="{{ \App\Support\PanelContext::route('notification-settings') }}" wire:navigate class="panel-dropdown-item">
                                        <x-panel.icon name="bell" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                        Pengaturan Notifikasi
                                    </a>
                                    <a href="{{ \App\Support\PanelContext::route('manual-book') }}" wire:navigate class="panel-dropdown-item">
                                        <x-panel.icon name="book" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                        Manual Book
                                    </a>
                                    @if ($panel['key'] === 'employee')
                                        <a href="{{ \App\Support\PanelContext::route('my-activity.index') }}" wire:navigate class="panel-dropdown-item">
                                            <x-panel.icon name="clipboard" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                            Log Aktivitas Saya
                                        </a>
                                    @endif

                                    @if ($isUserPanel)
                                        <a href="{{ \App\Support\PanelContext::route('permissions.index') }}" wire:navigate class="panel-dropdown-item">
                                            <x-panel.icon name="calendar" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                            Izin & Cuti
                                        </a>
                                        <a href="{{ \App\Support\PanelContext::route('my-attendance') }}" wire:navigate class="panel-dropdown-item">
                                            <x-panel.icon name="clock" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                            Absensi Saya
                                        </a>
                                    @endif
                                </div>

                                @if ($switchPanels->isNotEmpty())
                                    <div class="border-t border-[var(--color-border-subtle)] p-2">
                                        <p class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]">Pindah panel</p>
                                        @foreach ($switchPanels as $key => $item)
                                            <a href="{{ route("panel.$key.dashboard") }}" class="panel-dropdown-item">
                                                <x-panel.icon :name="$key === 'admin' ? 'cog' : ($key === 'employee' ? 'user-group' : 'user')" class="h-4 w-4 text-[var(--color-brand-soft-text)]" />
                                                {{ $item['label'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="border-t border-[var(--color-border-subtle)] p-2.5" x-data>
                                    <div class="mb-1.5 flex items-center justify-between px-0.5">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]">Tema Tampilan</p>
                                        <span class="text-[10px] font-medium text-[var(--color-text-muted)]" x-text="$store.theme ? ($store.theme.preference === 'system' ? 'Auto (' + ($store.theme.systemDark ? 'Gelap' : 'Terang') + ')' : ($store.theme.preference === 'dark' ? 'Gelap' : 'Terang')) : 'Auto'"></span>
                                    </div>
                                    <div class="grid grid-cols-3 gap-1 rounded-xl bg-[var(--color-surface-subtle)] p-1" role="group" aria-label="Pilih tema tampilan">
                                        <button
                                            type="button"
                                            x-on:click="$store.theme && $store.theme.set('system')"
                                            x-bind:aria-pressed="$store.theme && $store.theme.preference === 'system' ? 'true' : 'false'"
                                            x-bind:class="$store.theme && $store.theme.preference === 'system' ? 'bg-brand-600 text-white shadow-sm' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-card)] hover:text-[var(--color-text-primary)]'"
                                            class="flex items-center justify-center gap-1 rounded-lg px-2 py-1.5 text-[11px] font-semibold transition-all duration-150"
                                        >
                                            <x-panel.icon name="computer-desktop" class="h-3.5 w-3.5" />
                                            <span>Sistem</span>
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="$store.theme && $store.theme.set('light')"
                                            x-bind:aria-pressed="$store.theme && $store.theme.preference === 'light' ? 'true' : 'false'"
                                            x-bind:class="$store.theme && $store.theme.preference === 'light' ? 'bg-brand-600 text-white shadow-sm' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-card)] hover:text-[var(--color-text-primary)]'"
                                            class="flex items-center justify-center gap-1 rounded-lg px-2 py-1.5 text-[11px] font-semibold transition-all duration-150"
                                        >
                                            <x-panel.icon name="sun" class="h-3.5 w-3.5" />
                                            <span>Terang</span>
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="$store.theme && $store.theme.set('dark')"
                                            x-bind:aria-pressed="$store.theme && $store.theme.preference === 'dark' ? 'true' : 'false'"
                                            x-bind:class="$store.theme && $store.theme.preference === 'dark' ? 'bg-brand-600 text-white shadow-sm' : 'text-[var(--color-text-secondary)] hover:bg-[var(--color-surface-card)] hover:text-[var(--color-text-primary)]'"
                                            class="flex items-center justify-center gap-1 rounded-lg px-2 py-1.5 text-[11px] font-semibold transition-all duration-150"
                                        >
                                            <x-panel.icon name="moon" class="h-3.5 w-3.5" />
                                            <span>Gelap</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="border-t border-[var(--color-border-subtle)] p-2">
                                    <button
                                        type="button"
                                        x-cloak
                                        x-show="$store.pwa && ($store.pwa.canInstall || $store.pwa.isIosPromptable)"
                                        x-on:click="profile = false; $store.pwa.promptInstall()"
                                        class="panel-dropdown-item mb-1 text-[var(--color-brand-soft-text)]"
                                    >
                                        <x-panel.icon name="sparkles" class="h-4 w-4" />
                                        Instal Aplikasi
                                    </button>
                                    <form method="POST" action="{{ route('panel.logout') }}">
                                        @csrf
                                        <button type="submit" class="panel-dropdown-item panel-dropdown-item-danger">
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

            <div
                x-cloak
                x-show="$store.pwa && $store.pwa.offline"
                role="status"
                class="border-b border-amber-200 bg-amber-50 px-4 py-2 text-center text-xs font-semibold text-amber-800 sm:px-6"
            >
                Anda sedang offline — menampilkan status koneksi terbatas.
            </div>

            <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-7xl overflow-x-hidden px-4 py-6 outline-none sm:px-6 lg:px-8 {{ $bottomNav !== [] ? 'pb-32 lg:pb-6' : '' }}">
                @if (session('success'))
                    <div role="status" class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <x-panel.icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('success') }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <x-panel.icon name="x" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('error') }}</p>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="mx-auto w-full max-w-7xl px-4 pb-8 text-xs text-slate-400 sm:px-6 lg:px-8 {{ $bottomNav !== [] ? 'max-lg:hidden' : '' }}">
                Perumda Air Minum Tirta Perwira · {{ now()->year }}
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
                            wire:navigate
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

    {{-- Toast Pembaruan Service Worker --}}
    <div
        x-data
        x-cloak
        x-show="$store.pwa && $store.pwa.updateReady"
        role="status"
        class="fixed bottom-20 right-4 z-[70] flex max-w-sm items-center gap-3 rounded-2xl border border-brand-500/40 bg-brand-900 px-4 py-3 text-sm text-white shadow-2xl lg:bottom-6"
    >
        <p class="flex-1 text-xs font-medium leading-snug">Versi baru SIMPEG tersedia.</p>
        <button
            type="button"
            x-on:click="$store.pwa.applyUpdate()"
            class="panel-btn-on-dark panel-btn-sm shrink-0"
        >
            Muat ulang
        </button>
    </div>

    {{-- Panduan Instalasi iOS Safari --}}
    <div
        x-data
        x-cloak
        x-show="$store.pwa && $store.pwa.showIosGuide"
        class="panel-modal-backdrop"
        x-on:click.self="$store.pwa.closeIosGuide()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ios-install-title"
    >
        <div class="panel-modal-sheet max-w-sm">
            <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
            <div class="panel-modal-header">
                <h2 id="ios-install-title" class="text-base font-bold text-slate-900">Instal di iPhone / iPad</h2>
                <button type="button" x-on:click="$store.pwa.closeIosGuide()" class="rounded-xl p-1.5 text-slate-400 hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
                    <x-panel.icon name="x" class="h-5 w-5" />
                </button>
            </div>
            <ol class="mt-4 space-y-2.5 text-sm text-slate-600">
                <li>1. Ketuk ikon <strong>Bagikan (Share)</strong> di bilah Safari.</li>
                <li>2. Pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>.</li>
                <li>3. Ketuk <strong>Tambah</strong> untuk menampilkan ikon SIMPEG PDAM.</li>
            </ol>
            <div class="panel-modal-footer">
                <button type="button" x-on:click="$store.pwa.closeIosGuide()" class="panel-btn-primary w-full">Mengerti</button>
            </div>
        </div>
    </div>
</body>
</html>
