<div>
    @if ($showModal)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-3xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Import Data Keluarga</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Unggah CSV/XLS/XLSX, periksa preview, lalu submit.</p>
                    </div>
                    <button type="button" wire:click="closeModal" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
                    <p class="font-bold">Panduan singkat</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                        <li>Anggota <strong>baru</strong>: kosongkan kolom <code>id</code>, isi <code>employee_nippam</code>.</li>
                        <li><strong>Update</strong>: isi kolom <code>id</code> dengan ID data keluarga.</li>
                        <li>Hubungan keluarga diisi nama atau ID (Istri, Suami, Anak, Ayah, Ibu, dll).</li>
                        <li>Jenis kelamin: <code>male</code> atau <code>female</code>. Tanggal: <code>dd-mm-yyyy</code>.</li>
                        <li>Kontak darurat: <code>1</code>/<code>0</code> atau <code>ya</code>/<code>tidak</code>.</li>
                    </ul>
                </div>

                <div class="mt-4">
                    <label class="panel-label" for="family-import-file">File Data Keluarga (CSV / XLS / XLSX)</label>
                    <input
                        id="family-import-file"
                        type="file"
                        wire:model="file"
                        accept=".csv,.txt,.xls,.xlsx"
                        class="block w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white"
                    >
                    <div wire:loading wire:target="file" class="mt-1 text-xs text-brand-700">Mengunggah file…</div>
                    @error('file') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror

                    <div class="mt-2 flex flex-wrap gap-3 text-xs">
                        <a href="{{ \App\Support\PanelContext::route('employees.family-template', ['format' => 'xlsx']) }}" class="font-semibold text-brand-700 hover:text-brand-800">Download template Excel</a>
                        <a href="{{ \App\Support\PanelContext::route('employees.family-template', ['format' => 'csv']) }}" class="font-semibold text-brand-700 hover:text-brand-800">Download template CSV</a>
                    </div>
                </div>

                @if ($message !== '')
                    <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700">{{ $message }}</p>
                @endif

                @if ($importErrors !== [])
                    <div class="mt-3 max-h-40 overflow-y-auto rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                        <p class="font-bold">Kesalahan data:</p>
                        <ul class="mt-1 list-disc space-y-1 pl-4">
                            @foreach (array_slice($importErrors, 0, 15) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        @if (count($importErrors) > 15)
                            <p class="mt-1 font-semibold">…dan {{ count($importErrors) - 15 }} kesalahan lainnya.</p>
                        @endif
                    </div>
                @endif

                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    <button type="button" wire:click="closeModal" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="generatePreview" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="generatePreview">
                        <span wire:loading.remove wire:target="generatePreview">Generate Preview</span>
                        <span wire:loading wire:target="generatePreview">Memproses…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showPreview && $preview)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-6xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Preview Import Data Keluarga</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Periksa data sebelum disimpan ke data keluarga pegawai.</p>
                    </div>
                    <button type="button" wire:click="closePreview" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Total baris</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($summary['total'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-600">Data baru</p>
                        <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['new'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-amber-600">Diperbarui</p>
                        <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['update'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="mt-4 max-h-[50vh] overflow-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[900px] text-left text-xs">
                        <thead class="sticky top-0 bg-slate-50 text-[10px] uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Baris</th>
                                <th class="px-3 py-2 font-semibold">Mode</th>
                                <th class="px-3 py-2 font-semibold">Pegawai</th>
                                <th class="px-3 py-2 font-semibold">Hubungan</th>
                                <th class="px-3 py-2 font-semibold">Nama Anggota</th>
                                <th class="px-3 py-2 font-semibold">Gender</th>
                                <th class="px-3 py-2 font-semibold">Tanggal Lahir</th>
                                <th class="px-3 py-2 font-semibold">Darurat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (array_slice($preview['processed_data'] ?? [], 0, 50) as $item)
                                <tr>
                                    <td class="px-3 py-2 text-slate-500">{{ $item['line_number'] ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        <span @class([
                                            'panel-badge',
                                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) ($item['is_new'] ?? false),
                                            'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => ! (bool) ($item['is_new'] ?? false),
                                        ])>{{ ($item['is_new'] ?? false) ? 'Baru' : 'Update' }}</span>
                                    </td>
                                    <td class="px-3 py-2 font-semibold text-slate-900">{{ $item['employee_name'] ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $item['relationship_name'] ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $item['family_name'] ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $item['family_gender'] === 'male' ? 'Laki-laki' : 'Perempuan' }}</td>
                                    <td class="px-3 py-2 text-slate-600">
                                        {{ $item['family_date_birth'] ? \Illuminate\Support\Carbon::parse($item['family_date_birth'])->format('d-m-Y') : '—' }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-600">{{ $item['is_emergency_contact'] ? 'Ya' : 'Tidak' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (count($preview['processed_data'] ?? []) > 50)
                    <p class="mt-2 text-xs text-slate-500">Menampilkan 50 baris pertama dari {{ number_format(count($preview['processed_data']), 0, ',', '.') }} baris.</p>
                @endif

                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    <button type="button" wire:click="closePreview" class="panel-btn-secondary">Tutup</button>
                    <button type="button" wire:click="submit" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit">Submit Import</span>
                        <span wire:loading wire:target="submit">Memproses…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showProgress)
        <div
            class="panel-modal-backdrop"
            @if (in_array($status, ['queued', 'processing'], true)) wire:poll.1s="pollProgress" @endif
        >
            <div class="panel-modal-sheet max-w-lg">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">
                            @if ($status === 'completed')
                                Import Data Keluarga Selesai
                            @elseif ($status === 'failed')
                                Import Data Keluarga Gagal
                            @else
                                Memproses Import Data Keluarga
                            @endif
                        </h3>
                        <p class="mt-0.5 text-sm text-slate-500">{{ $message !== '' ? $message : 'Data keluarga sedang diproses.' }}</p>
                    </div>
                    <button type="button" wire:click="dismissProgress" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Diproses</p>
                        <p class="mt-0.5 text-sm font-bold text-slate-900">{{ number_format($processed, 0, ',', '.') }} / {{ number_format($total, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-emerald-50 px-3 py-2">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-600">Baru</p>
                        <p class="mt-0.5 text-sm font-bold text-emerald-700">{{ number_format($created, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 px-3 py-2">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-amber-600">Update</p>
                        <p class="mt-0.5 text-sm font-bold text-amber-700">{{ number_format($updated, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $total > 0 ? min(100, round($processed / $total * 100)) : 0 }}%"></div>
                </div>

                @if ($executionMessage !== '')
                    <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ $executionMessage }}</p>
                @endif

                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="dismissProgress" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif
</div>
