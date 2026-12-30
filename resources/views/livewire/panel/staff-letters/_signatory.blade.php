<div class="rounded-2xl border border-[var(--color-border-default)] bg-[var(--color-surface-subtle)]/50 p-4 sm:col-span-2">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h4 class="text-sm font-bold text-[var(--color-text-primary)]">Penandatangan Surat</h4>
            <p class="text-xs text-[var(--color-text-muted)]">Centang input manual bila penandatangan diisi sendiri, bukan dari daftar pegawai.</p>
        </div>

        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[var(--color-border-default)] bg-[var(--color-surface-card)] px-3 py-2 text-xs font-semibold text-[var(--color-text-primary)]">
            <input type="checkbox" wire:model.live="form.is_manual_signatory" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
            Input Manual
        </label>
    </div>

    <div class="mt-3">
        @if (! empty($form['is_manual_signatory']))
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="panel-label">Nama Penandatangan</label>
                    <input type="text" wire:model="form.signatory_name" class="panel-input" placeholder="Nama lengkap penandatangan">
                    @error('form.signatory_name') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="panel-label">Jabatan Penandatangan</label>
                    <input type="text" wire:model="form.signatory_position" class="panel-input" placeholder="Jabatan penandatangan">
                    @error('form.signatory_position') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        @else
            <label class="panel-label">Penandatangan (Pegawai)</label>
            <x-panel.search-select
                model="form.signatory_employee_id"
                :options="$signatories"
                :selected="$form['signatory_employee_id'] ?? ''"
                placeholder="Pilih penandatangan…"
                empty-label="Pilih penandatangan…"
                search-placeholder="Cari penandatangan…"
                allow-empty
                live
            />
            @error('form.signatory_employee_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
        @endif
    </div>
</div>
