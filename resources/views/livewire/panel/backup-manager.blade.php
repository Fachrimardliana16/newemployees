<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola Backup</h1>
        <p class="mt-1 text-sm text-slate-500">Buat, unduh, dan hapus arsip backup database atau aplikasi.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Backup database</p>
            <p class="mt-1 text-sm text-slate-500">Dump seluruh database menggunakan library backup terpasang. File disimpan sebagai ZIP.</p>
            <button type="button" wire:click="runDatabase" wire:confirm="Jalankan backup database sekarang?" class="panel-btn-secondary mt-4" wire:loading.attr="disabled">Jalankan</button>
        </div>

        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Backup lengkap</p>
            <p class="mt-1 text-sm text-slate-500">Database + file aplikasi. File sensitif seperti .env, log, dan arsip backup lama dikecualikan.</p>
            <button type="button" wire:click="runFull" wire:confirm="Jalankan backup lengkap sekarang?" class="panel-btn-secondary mt-4" wire:loading.attr="disabled">Jalankan</button>
        </div>
    </div>

    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" wire:loading wire:target="runDatabase,runFull">
        Proses backup berjalan. Jangan tutup halaman sampai selesai.
    </div>

    @if ($consoleOutput !== '')
        <div class="panel-card p-4">
            <p class="text-sm font-bold text-slate-800">Output</p>
            <pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-xl bg-slate-900 p-4 font-mono text-xs text-slate-100">{{ $consoleOutput }}</pre>
        </div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama File</th>
                        <th class="px-5 py-3 font-semibold">Jenis</th>
                        <th class="px-5 py-3 font-semibold">Ukuran</th>
                        <th class="px-5 py-3 font-semibold">Dibuat</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($backups as $backup)
                        <tr wire:key="backup-{{ $backup['name'] }}" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-900">{{ $backup['name'] }}</td>
                            <td class="px-5 py-3">
                                <span class="panel-badge bg-slate-100 text-slate-600 ring-1 ring-slate-200">{{ $backup['type'] }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $backup['size'] }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $backup['created_at'] }}</td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex gap-1">
                                    <button type="button" wire:click="download('{{ $backup['path'] }}')" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">Unduh</button>
                                    <button type="button" wire:click="confirmDelete('{{ $backup['path'] }}')" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada file backup.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($deletingPath)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus file backup?</h3>
                <p class="mt-1 break-all font-mono text-sm text-slate-600">{{ $deletingPath }}</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-primary bg-rose-600 hover:bg-rose-700">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
