<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $meta['description'] }}</p>
        </div>
    </div>

    @if (! $employee)
        <div class="panel-card px-6 py-12 text-center text-sm text-slate-500">
            Akun Anda belum terhubung ke data pegawai. Hubungi bagian kepegawaian.
        </div>
    @else
        <x-panel.filter
            :active="filled($search) ? 1 : 0"
            :summary="'Menampilkan '.$items->count().' dari '.$items->total().' surat'"
        >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
            <label class="panel-label" for="letter-search">Cari</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <x-panel.icon name="search" class="h-5 w-5" />
                </span>
                <input id="letter-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nomor surat atau keterangan…">
            </div>
        </x-panel.filter>

        <div class="panel-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="panel-table w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            @foreach ($meta['columns'] as $column)
                                <th class="px-5 py-3 font-semibold">{{ $column['label'] }}</th>
                            @endforeach
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $row)
                            @php($recordId = $row->getKey())
                            <tr wire:key="{{ $meta['label'] }}-{{ $recordId }}" class="hover:bg-slate-50/70">
                                @foreach ($meta['columns'] as $column)
                                    @php($value = data_get($row, $column['field']))
                                    <td class="px-5 py-3">
                                        @if (($column['type'] ?? 'text') === 'date')
                                            <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                                {{ $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y') : '—' }}
                                            </span>
                                        @elseif (($column['type'] ?? 'text') === 'money')
                                            <span class="font-semibold text-slate-900">{{ $value !== null ? 'Rp '.number_format((float) $value, 0, ',', '.') : '—' }}</span>
                                        @elseif (($column['type'] ?? 'text') === 'map')
                                            @php($class = match ((string) $value) {
                                                'selesai' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                                'cancelled' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                                'on progress' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                                default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
                                            })
                                            <span class="panel-badge {{ $class }}">{{ $column['map'][$value] ?? ($value ?: '—') }}</span>
                                        @elseif (! empty($column['muted']))
                                            <span class="text-slate-500" @if ($value) title="{{ $value }}" @endif>
                                                {{ $value !== null && $value !== '' ? \Illuminate\Support\Str::limit((string) $value, 60) : '—' }}
                                            </span>
                                        @else
                                            <span class="{{ ! empty($column['primary']) ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                                                {{ $value !== null && $value !== '' ? $value : '—' }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap justify-end gap-1">
                                        @if ($row->pdf_file_path)
                                            <a href="{{ \App\Support\PanelFiles::url($row->pdf_file_path) }}" target="_blank" class="panel-action panel-action-primary">PDF</a>
                                        @endif

                                        @if ($row->signed_file_path)
                                            <a href="{{ \App\Support\PanelFiles::url($row->signed_file_path) }}" target="_blank" class="panel-action panel-action-neutral">Arsip TTD</a>
                                        @endif

                                        @if ($row->visit_file_path)
                                            <a href="{{ \App\Support\PanelFiles::url($row->visit_file_path) }}" target="_blank" class="panel-action panel-action-neutral">Kunjungan</a>
                                        @endif

                                        @if ($row->status !== 'selesai')
                                            <button type="button" wire:click="openUpload({{ $recordId }})" class="panel-action panel-action-success">
                                                Selesaikan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($meta['columns']) + 1 }}" class="px-5 py-12 text-center text-sm text-slate-400">
                                    Belum ada {{ $meta['label'] }} yang ditandatangani.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $items->links() }}</div>
            @endif
        </div>

        @if ($uploadingId && $uploading)
            <div class="panel-modal-backdrop">
                <div class="panel-modal-sheet max-w-md">
                    <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                    <div class="panel-modal-header">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Selesaikan {{ $meta['label'] }}</h3>
                            <p class="mt-0.5 text-sm text-slate-500">
                                Unggah scan cap kunjungan untuk <span class="font-semibold text-slate-700">{{ $uploading->registration_number }}</span>.
                            </p>
                        </div>
                        <button type="button" wire:click="cancelUpload" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
                            <x-panel.icon name="x" class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="mt-5">
                        <label class="panel-label" for="visit-file">File Scan (PDF)</label>
                        <input
                            id="visit-file"
                            type="file"
                            wire:model="visitFile"
                            accept=".pdf"
                            class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-3 text-sm text-slate-600 transition hover:bg-brand-50/70 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-700"
                        >
                        @error('visitFile') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-slate-400">PDF, maks. 10 MB.</p>
                    </div>

                    <div class="panel-modal-footer">
                        <button type="button" wire:click="cancelUpload" class="panel-btn-secondary">Batal</button>
                        <button type="button" wire:click="saveUpload" class="panel-btn-primary" wire:loading.attr="disabled">Unggah & selesaikan</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
