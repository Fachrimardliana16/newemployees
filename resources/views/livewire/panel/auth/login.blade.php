<div class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10">
    <div class="grid w-full max-w-5xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-200/60 lg:grid-cols-2">
        <div class="relative hidden flex-col justify-between bg-brand-800 p-10 text-blue-50 lg:flex">
            <div>
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-lg font-extrabold text-white ring-1 ring-white/20">
                        SIP
                    </div>
                    <div>
                        <p class="text-lg font-bold text-white">SIP</p>
                        <p class="text-sm text-blue-200">Perumdam Purbalingga</p>
                    </div>
                </div>

                <h1 class="mt-12 text-3xl font-bold leading-tight text-white">
                    Tiga panel,<br>satu sistem kepegawaian.
                </h1>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-blue-200">
                    Admin, kepegawaian, dan pegawai masuk ke panel sesuai perannya. Data, absensi, izin, payroll, dan dokumen tetap terhubung.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                    <p class="text-2xl font-bold text-white">3</p>
                    <p class="mt-1 text-blue-200">Panel sesuai peran</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/10">
                    <p class="text-2xl font-bold text-white">24/7</p>
                    <p class="mt-1 text-blue-200">Akses mandiri</p>
                </div>
            </div>
        </div>

        <div class="p-8 sm:p-12">
            <div class="mb-8">
                <p class="text-sm font-semibold text-brand-700">Selamat datang</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Masuk ke akun Anda</h2>
                <p class="mt-2 text-sm text-slate-500">Gunakan email atau username yang terdaftar.</p>
            </div>

            <form wire:submit="authenticate" class="space-y-5">
                <div>
                    <label for="email" class="panel-label">Email / Username</label>
                    <input
                        id="email"
                        type="text"
                        wire:model="email"
                        autocomplete="username"
                        autofocus
                        class="panel-input"
                        placeholder="nama@pdampurbalingga.co.id"
                    >
                    @error('email') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="panel-label">Password</label>
                    <input
                        id="password"
                        type="password"
                        wire:model="password"
                        autocomplete="current-password"
                        class="panel-input"
                        placeholder="••••••••"
                    >
                    @error('password') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Ingat saya
                </label>

                <button type="submit" class="panel-btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="authenticate">Masuk</span>
                    <span wire:loading wire:target="authenticate">Memproses…</span>
                </button>
            </form>

            <p class="mt-8 text-center text-xs text-slate-400">
                Butuh bantuan? Hubungi administrator HRD.
            </p>
        </div>
    </div>
</div>
