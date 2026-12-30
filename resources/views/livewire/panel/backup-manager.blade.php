<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola Backup</h1>
        <p class="mt-1 text-sm text-slate-500">Buat, unduh, dan hapus arsip backup database atau aplikasi.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Backup database</p>
            <p class="mt-1 text-sm text-slate-500">Dump seluruh database menggunakan library backup terpasang. File disimpan sebagai ZIP.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" wire:click="runDatabase" wire:confirm="Jalankan backup database sekarang?" class="panel-btn-primary" wire:loading.attr="disabled">Jalankan</button>
                <button type="button" wire:click="queueDatabase" wire:confirm="Antrekan backup database di background?" class="panel-btn-secondary" wire:loading.attr="disabled">Antrekan (Background)</button>
            </div>
        </div>

        <div class="panel-card p-5">
            <p class="font-bold text-slate-900">Backup lengkap</p>
            <p class="mt-1 text-sm text-slate-500">Database + file aplikasi. File sensitif seperti .env, log, dan arsip backup lama dikecualikan.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" wire:click="runFull" wire:confirm="Jalankan backup lengkap sekarang?" class="panel-btn-primary" wire:loading.attr="disabled">Jalankan</button>
                <button type="button" wire:click="queueFull" wire:confirm="Antrekan backup lengkap di background?" class="panel-btn-secondary" wire:loading.attr="disabled">Antrekan (Background)</button>
            </div>
        </div>
    </div>

    @if (! empty($jobStatus))
        @php($isBusy = in_array($jobStatus['status'] ?? '', ['queued', 'processing'], true))
        @php($isOk = ($jobStatus['status'] ?? '') === 'completed')
        <div @class([
            'rounded-2xl border px-4 py-3 text-sm',
            'border-brand-200 bg-brand-50 text-brand-800' => $isBusy,
            'border-emerald-200 bg-emerald-50 text-emerald-800' => $isOk,
            'border-rose-200 bg-rose-50 text-rose-800' => ! $isBusy && ! $isOk,
        ]) @if ($isBusy) wire:poll.5s @endif>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold">
                    Status Job Backup ({{ ($jobStatus['type'] ?? 'database') === 'full' ? 'Lengkap' : 'Database' }}):
                    {{ match ($jobStatus['status'] ?? '') {
                        'queued' => 'Dalam Antrean',
                        'processing' => 'Sedang Berjalan…',
                        'completed' => 'Selesai',
                        'failed' => 'Gagal',
                        default => $jobStatus['status'] ?? '—',
                    } }}
                </p>
                @if (! empty($jobStatus['finished_at']))
                    <span class="text-xs opacity-80">{{ \Illuminate\Support\Carbon::parse($jobStatus['finished_at'])->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</span>
                @endif
            </div>
            @if (! empty($jobStatus['log']))
                <pre class="mt-2 max-h-40 overflow-auto whitespace-pre-wrap rounded-xl bg-slate-900 p-3 font-mono text-xs text-slate-100">{{ $jobStatus['log'] }}</pre>
            @endif
        </div>
    @endif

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
                                    <button type="button" wire:click="download('{{ $backup['path'] }}')" class="panel-action panel-action-primary">Unduh</button>
                                    <button type="button" wire:click="confirmDelete('{{ $backup['path'] }}')" class="panel-action panel-action-danger">Hapus</button>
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
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <h3 class="text-lg font-bold text-slate-900">Hapus file backup?</h3>
                <p class="mt-1 break-all font-mono text-sm text-slate-600">{{ $deletingPath }}</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-danger">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
