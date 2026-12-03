    <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach ($meta['fields'] as $field)
            @continue($field['name'] === 'signatory_employee_id' && ($form['is_manual_signatory'] ?? false))
            @continue(in_array($field['name'], ['signatory_name', 'signatory_position'], true) && ! ($form['is_manual_signatory'] ?? false))
            @php($fieldType = $field['type'])
            <div class="{{ in_array($fieldType, ['textarea'], true) ? 'sm:col-span-2' : '' }}">
                @if ($fieldType === 'toggle')
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" wire:model.live="form.{{ $field['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-700">
                        {{ $field['label'] }}
                    </label>
                @else
                    <label class="panel-label">{{ $field['label'] }}</label>

                    @if ($fieldType === 'textarea')
                        <textarea wire:model="form.{{ $field['name'] }}" rows="3" class="panel-input"></textarea>
                    @elseif ($fieldType === 'employee')
                        <x-panel.search-select
                            :model="'form.'.$field['name']"
                            :options="$employees"
                            :selected="$form[$field['name']] ?? ''"
                            placeholder="Pilih pegawai…"
                            empty-label="Pilih pegawai…"
                            search-placeholder="Cari nama pegawai…"
                            allow-empty
                        />
                    @elseif ($fieldType === 'position')
                        <x-panel.search-select
                            :model="'form.'.$field['name']"
                            :options="$positions"
                            :selected="$form[$field['name']] ?? ''"
                            placeholder="Pilih jabatan…"
                            empty-label="Pilih jabatan…"
                            search-placeholder="Cari jabatan…"
                            allow-empty
                        />
                    @elseif ($fieldType === 'select')
                        @php($options = is_callable($field['options'] ?? null) ? ($field['options'])() : ($field['options'] ?? []))
                        @if ($field['name'] === 'signatory_employee_id')
                            <x-panel.search-select
                                :model="'form.'.$field['name']"
                                :options="$signatories"
                                :selected="$form[$field['name']] ?? ''"
                                placeholder="Pilih penandatangan…"
                                empty-label="Pilih penandatangan…"
                                search-placeholder="Cari penandatangan…"
                                allow-empty
                            />
                        @else
                            <x-panel.search-select
                                :model="'form.'.$field['name']"
                                :options="$options"
                                :selected="$form[$field['name']] ?? ''"
                                :placeholder="'Pilih '.$field['label'].'…'"
                                :empty-label="'Pilih '.$field['label'].'…'"
                                :search-placeholder="'Cari '.$field['label'].'…'"
                                allow-empty
                                live
                            />
                        @endif
                    @elseif ($fieldType === 'date')
                        <input type="date" wire:model.live="form.{{ $field['name'] }}" class="panel-input">
                    @elseif ($fieldType === 'number')
                        <input type="number" min="0" step="1000" wire:model.live="form.{{ $field['name'] }}" class="panel-input">
                    @else
                        <input type="text" wire:model="form.{{ $field['name'] }}" class="panel-input">
                    @endif
                @endif

                @error('form.'.$field['name']) <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endforeach

        <div class="sm:col-span-2">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Pegawai Tambahan</h4>
                    <p class="text-xs text-slate-500">Tambahkan pegawai lain yang ikut dalam {{ $type === 'tugas' ? 'penugasan' : 'perjalanan' }}.</p>
                </div>
                <button type="button" wire:click="addAdditional" class="panel-btn-secondary px-3 py-1.5 text-xs">+ Tambah</button>
            </div>
            <div class="mt-2 space-y-2">
                @forelse ($additionalEmployees as $index => $row)
                    <div wire:key="additional-{{ $index }}" class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-{{ $type === 'dinas' ? 4 : 3 }}">
                        <div class="sm:col-span-2">
                            <label class="panel-label">Pegawai</label>
                            <x-panel.search-select
                                :model="'additionalEmployees.'.$index.'.employee_id'"
                                :options="$employees->all()"
                                :selected="$row['employee_id'] ?? ''"
                                placeholder="Pilih pegawai…"
                                empty-label="Pilih pegawai…"
                                search-placeholder="Cari nama pegawai…"
                                allow-empty
                                live
                            />
                            @error('additionalEmployees.'.$index.'.employee_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="panel-label">Jabatan</label>
                            <input type="text" wire:model="additionalEmployees.{{ $index }}.position" class="panel-input bg-slate-50" readonly>
                        </div>
                        @if ($type === 'dinas')
                            <div>
                                <label class="panel-label">Uang Saku/Hari</label>
                                <input type="number" wire:model="additionalEmployees.{{ $index }}.pocket_money_cost" class="panel-input bg-slate-50" readonly>
                            </div>
                        @endif
                        <div class="flex items-end {{ $type === 'dinas' ? 'sm:col-span-4' : 'sm:col-span-3' }}">
                            <button type="button" wire:click="removeAdditional({{ $index }})" class="text-xs font-semibold text-rose-700 hover:text-rose-800">Hapus baris</button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400">Belum ada pegawai tambahan.</p>
                @endforelse
            </div>
        </div>

        @if ($type === 'dinas')
            <div class="rounded-xl border border-brand-200 bg-brand-50/60 p-4 sm:col-span-2">
                <h4 class="text-sm font-bold text-brand-900">Ringkasan Biaya Perjalanan</h4>
                <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                    <div class="flex justify-between gap-3"><span class="text-slate-600">Lama perjalanan</span><span class="font-semibold text-slate-900">{{ (int) ($form['trip_duration_days'] ?? 0) }} hari</span></div>
                    <div class="flex justify-between gap-3"><span class="text-slate-600">Total pegawai</span><span class="font-semibold text-slate-900">{{ (int) ($form['total_employees'] ?? 0) }} orang</span></div>
                    <div class="flex justify-between gap-3"><span class="text-slate-600">Uang saku utama / hari</span><span class="font-semibold text-slate-900">Rp {{ number_format((float) ($form['pocket_money_cost'] ?? 0), 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-slate-600">Akomodasi & cadangan</span><span class="font-semibold text-slate-900">Rp {{ number_format((float) ($form['accommodation_reserve_cost'] ?? 0), 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3 border-t border-brand-200 pt-2 sm:col-span-2"><span class="font-bold text-brand-900">Estimasi Total Biaya</span><span class="text-lg font-bold text-brand-900">Rp {{ number_format((float) ($form['total_cost'] ?? 0), 0, ',', '.') }}</span></div>
                </div>
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-bold text-slate-900">Bukti Realisasi</h4>
                        <p class="text-xs text-slate-500">Tambahkan bukti realisasi perjalanan dinas dalam bentuk item per dokumen.</p>
                    </div>
                    <button type="button" wire:click="addBukti" class="panel-btn-secondary px-3 py-1.5 text-xs">+ Tambah Bukti</button>
                </div>
                <div class="mt-2 space-y-3">
                    @forelse ($buktiRealisasi as $index => $row)
                        <div wire:key="bukti-{{ $index }}" class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
                            <div>
                                <label class="panel-label">Nama Dokumen</label>
                                <input type="text" wire:model="buktiRealisasi.{{ $index }}.nama_dokumen" class="panel-input">
                                @error('buktiRealisasi.'.$index.'.nama_dokumen') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="panel-label">Nominal</label>
                                <input type="number" min="0" step="1000" wire:model="buktiRealisasi.{{ $index }}.nominal" class="panel-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="panel-label">Keterangan</label>
                                <textarea wire:model="buktiRealisasi.{{ $index }}.keterangan" rows="2" class="panel-input"></textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="panel-label">Foto Bukti</label>
                                <input type="file" wire:model="buktiUploads.{{ $index }}" accept=".jpg,.jpeg,.png,.webp" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
                                <p class="mt-1 text-xs text-slate-400">JPG/PNG/WebP, maks. 10 MB.</p>
                                @error('buktiUploads.'.$index) <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                @if (! empty($row['foto_bukti']))
                                    <a href="{{ \App\Support\PanelFiles::url($row['foto_bukti']) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-700">Lihat foto tersimpan</a>
                                @endif
                            </div>
                            <div class="sm:col-span-2">
                                <button type="button" wire:click="removeBukti({{ $index }})" class="text-xs font-semibold text-rose-700 hover:text-rose-800">Hapus bukti ini</button>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-200 px-3 py-4 text-center text-xs text-slate-400">Belum ada bukti realisasi.</p>
                    @endforelse
                </div>
            </div>
        @endif

        <div class="sm:col-span-2">
            <label class="panel-label">Arsip Surat Bertanda Tangan (opsional)</label>
            <input type="file" wire:model="signedFile" accept=".pdf,.jpg,.jpeg,.png" class="panel-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
            <p class="mt-1 text-xs text-slate-400">PDF/JPG/PNG, maks. 10 MB.</p>
            @error('signedFile') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            @if ($editingRecord?->signed_file_path)
                <a href="{{ \App\Support\PanelFiles::url($editingRecord->signed_file_path) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-700">Arsip sudah ada — lihat</a>
            @endif
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 sm:col-span-2">
            <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
            <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">{{ $editingId ? 'Simpan perubahan' : 'Simpan' }}</button>
        </div>
    </form>
