<div class="min-h-screen bg-[var(--color-surface-canvas)] lg:flex lg:items-center lg:justify-center lg:px-4 lg:py-10">
    <div class="w-full lg:grid lg:max-w-5xl lg:grid-cols-2 lg:overflow-hidden lg:rounded-3xl lg:border lg:border-slate-200 lg:bg-white lg:shadow-xl lg:shadow-brand-900/10">
        {{-- Mobile Header Banner --}}
        <div class="rounded-b-3xl bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 px-6 pb-12 pt-8 text-white shadow-lg lg:hidden">
            <div class="flex items-center gap-3.5">
                <div class="preserve-light flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm">
                    <img src="{{ asset('assets/images/logo-pdam.webp') }}" alt="Logo Perumda Air Minum Tirta Perwira" class="h-full w-full object-contain">
                </div>
                <div>
                    <p class="text-lg font-extrabold leading-tight tracking-tight text-white">SIMPEG</p>
                    <p class="text-xs font-medium text-blue-100">Perumda Air Minum Tirta Perwira</p>
                </div>
            </div>
            <p class="mt-4 text-sm text-blue-100/90">Sistem Informasi Manajemen Kepegawaian terpadu untuk seluruh pegawai.</p>
        </div>

        {{-- Desktop Hero Panel --}}
        <div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 p-10 text-blue-50 lg:flex">
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 h-64 w-64 rounded-full bg-sky-300/15 blur-3xl"></div>

            <div class="relative">
                <div class="flex items-center gap-3.5">
                    <div class="preserve-light flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white p-2 shadow-md">
                        <img src="{{ asset('assets/images/logo-pdam.webp') }}" alt="Logo Perumda Air Minum Tirta Perwira" class="h-full w-full object-contain">
                    </div>
                    <div>
                        <p class="text-xl font-extrabold leading-tight tracking-tight text-white">SIMPEG</p>
                        <p class="text-sm font-medium text-blue-100">Perumda Air Minum Tirta Perwira</p>
                    </div>
                </div>

                <h1 class="mt-10 text-3xl font-bold leading-tight tracking-tight text-white">
                    Sistem Informasi<br>Manajemen Kepegawaian
                </h1>
                <p class="mt-3 max-w-sm text-sm leading-relaxed text-blue-100/90">
                    Satu platform terpadu untuk absensi GPS dan mesin, layanan mandiri pegawai, manajemen karier, surat resmi, serta payroll.
                </p>

                <ul class="mt-8 space-y-3 text-sm text-blue-50">
                    <li class="flex items-center gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/15 ring-1 ring-white/20">
                            <x-panel.icon name="map-pin" class="h-4 w-4 text-white" />
                        </span>
                        Absensi GPS &amp; integrasi mesin presensi
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/15 ring-1 ring-white/20">
                            <x-panel.icon name="user-circle" class="h-4 w-4 text-white" />
                        </span>
                        Layanan mandiri pegawai 24/7
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/15 ring-1 ring-white/20">
                            <x-panel.icon name="banknotes" class="h-4 w-4 text-white" />
                        </span>
                        Karier, surat dinas, &amp; payroll terintegrasi
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-blue-200/90">
                &copy; {{ now()->year }} Perumda Air Minum Tirta Perwira · PDAM Purbalingga
            </p>
        </div>

        {{-- Login Form Card --}}
        <div class="mx-4 -mt-6 mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xl lg:mx-0 lg:my-0 lg:rounded-none lg:border-0 lg:p-12 lg:shadow-none">
            <div class="mb-7 flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Portal Pegawai &amp; Admin</p>
                    <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">Masuk ke SIMPEG</h2>
                    <p class="mt-1.5 text-sm text-slate-500">Gunakan email atau username yang terdaftar.</p>
                </div>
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
            </div>

            <form wire:submit="authenticate" class="space-y-5" x-data="{ showPassword: false }">
                <div>
                    <label for="email" class="panel-label">Email / Username</label>
                    <input
                        id="email"
                        type="text"
                        wire:model="email"
                        autocomplete="username"
                        autofocus
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        @class([
                            'panel-input',
                            'border-rose-400 focus:border-rose-500 focus:ring-rose-100' => $errors->has('email'),
                        ])
                        placeholder="nama@pdampurbalingga.co.id"
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="panel-label">Password</label>
                    <div class="relative">
                        <input
                            id="password"
                            x-bind:type="showPassword ? 'text' : 'password'"
                            type="password"
                            wire:model="password"
                            autocomplete="current-password"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            @class([
                                'panel-input pr-11',
                                'border-rose-400 focus:border-rose-500 focus:ring-rose-100' => $errors->has('password'),
                            ])
                            placeholder="••••••••"
                        >
                        <button
                            type="button"
                            x-on:click="showPassword = ! showPassword"
                            x-bind:aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                            aria-label="Tampilkan password"
                            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-600"
                        >
                            <x-panel.icon name="eye" class="h-5 w-5" x-show="! showPassword" />
                            <x-panel.icon name="eye-slash" class="h-5 w-5" x-show="showPassword" x-cloak />
                        </button>
                    </div>
                    @error('password')
                        <p id="password-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                    <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit" class="panel-btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="authenticate">Masuk ke Sistem</span>
                    <span wire:loading.inline-flex wire:target="authenticate" class="items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                        </svg>
                        Memproses…
                    </span>
                </button>
            </form>

            <div class="mt-7 rounded-xl border border-brand-100 bg-brand-50/70 px-4 py-3 text-xs text-brand-800">
                Butuh bantuan akses atau lupa password? Silakan hubungi administrator HRD.
            </div>

            <div x-data x-cloak x-show="$store.pwa && ($store.pwa.canInstall || $store.pwa.isIosPromptable)" class="mt-3">
                <button
                    type="button"
                    x-on:click="$store.pwa.promptInstall()"
                    class="panel-btn-soft w-full text-xs"
                >
                    <x-panel.icon name="sparkles" class="h-4 w-4" />
                    Instal Aplikasi SIMPEG di Perangkat Ini
                </button>
            </div>
        </div>
    </div>

    <div
        x-data
        x-cloak
        x-show="$store.pwa && $store.pwa.showIosGuide"
        class="panel-modal-backdrop"
        x-on:click.self="$store.pwa.closeIosGuide()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="login-ios-install-title"
    >
        <div class="panel-modal-sheet max-w-sm">
            <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
            <div class="panel-modal-header">
                <h2 id="login-ios-install-title" class="text-base font-bold text-slate-900">Instal di iPhone / iPad</h2>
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
</div>
