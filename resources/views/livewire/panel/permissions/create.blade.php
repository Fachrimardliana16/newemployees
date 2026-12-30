<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ \App\Support\PanelContext::route('permissions.index') }}" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-500 hover:bg-slate-50" title="Kembali">
            <x-panel.icon name="arrow-left" class="h-5 w-5" />
        </a>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ajukan Izin / Cuti</h1>
            <p class="mt-1 text-sm text-slate-500">Lengkapi data pengajuan. Status awal selalu menunggu persetujuan.</p>
        </div>
    </div>

    <form wire:submit="save" class="panel-card space-y-5 p-5 sm:p-6">
        @if ($canManage)
            <div>
                <label class="panel-label">Pegawai</label>
                <x-panel.search-select
                    model="employee_id"
                    :options="$employees->pluck('name', 'id')->all()"
                    :selected="$employee_id"
                    placeholder="Pilih pegawai…"
                    empty-label="Pilih pegawai…"
                    search-placeholder="Cari nama atau NIPPAM…"
                    allow-empty
                />
                @error('employee_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <div>
            <label class="panel-label">Jenis izin / cuti</label>
            <x-panel.search-select
                model="permission_id"
                :options="$permissionTypes->pluck('name', 'id')->all()"
                :selected="$permission_id"
                placeholder="Pilih jenis…"
                empty-label="Pilih jenis…"
                search-placeholder="Cari jenis izin…"
                allow-empty
            />
            @error('permission_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>

        @if ($remainingLeave !== null)
            <p class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">Sisa cuti saat ini: {{ $remainingLeave }} hari.</p>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="panel-label" for="perm-start">Tanggal mulai</label>
                <input id="perm-start" type="date" wire:model="start_permission_date" class="panel-input">
                @error('start_permission_date') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="panel-label" for="perm-end">Tanggal selesai</label>
                <input id="perm-end" type="date" wire:model="end_permission_date" class="panel-input">
                @error('end_permission_date') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="panel-label" for="perm-desc">Alasan / keterangan</label>
            <textarea id="perm-desc" wire:model="permission_desc" rows="4" class="panel-input" placeholder="Jelaskan alasan izin atau cuti…"></textarea>
            @error('permission_desc') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="panel-label" for="perm-doc">Dokumen pendukung (opsional)</label>
            <input id="perm-doc" type="file" wire:model="scan_doc" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-3 text-sm text-slate-600 transition hover:bg-brand-50/70 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-700">
            <p class="mt-1.5 text-xs text-slate-400">PDF/JPG/PNG, maksimal 5 MB.</p>
            @error('scan_doc') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
            <div wire:loading wire:target="scan_doc" class="mt-1 text-xs text-brand-700">Mengunggah…</div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ \App\Support\PanelContext::route('permissions.index') }}" class="panel-btn-secondary">Batal</a>
            <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="save,scan_doc">
                Kirim pengajuan
            </button>
        </div>
    </form>
</div>
