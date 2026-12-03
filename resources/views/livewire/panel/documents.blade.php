<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dokumen Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Dokumen kepegawaian yang tersimpan atas nama Anda.</p>
        </div>
        @if ($employee)
            <button type="button" wire:click="openUpload" class="panel-btn-primary">+ Unggah Dokumen</button>
        @endif
    </div>

    @if (! $employee)
        <div class="panel-card px-6 py-12 text-center text-sm text-slate-500">
            Data pegawai belum terhubung ke akun ini.
        </div>
    @else
        <x-panel.filter
            :active="filled($search) ? 1 : 0"
            :summary="'Menampilkan '.$documents->count().' dari '.$documents->total().' dokumen'"
        >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
            <input type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Cari nama dokumen…">
        </x-panel.filter>

        <div class="space-y-3">
            @forelse ($documents as $document)
                <div class="panel-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-panel.icon name="document" class="h-5 w-5" />
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $document->document_name ?: 'Dokumen' }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $document->document_type ?: '—' }}
                                @if ($document->archiveType) · {{ $document->archiveType->name }} @endif
                                @if ($document->issue_date) · {{ $document->issue_date->translatedFormat('d M Y') }} @endif
                                · diunggah {{ $document->created_at?->translatedFormat('d M Y') }}
                            </p>
                            @if ($document->expiry_date)
                                <p @class([
                                    'mt-1 text-xs font-semibold',
                                    'text-rose-600' => $document->isExpired(),
                                    'text-slate-500' => ! $document->isExpired(),
                                ])>
                                    {{ $document->isExpired() ? 'Kedaluwarsa' : 'Berlaku s.d.' }} {{ $document->expiry_date->translatedFormat('d M Y') }}
                                </p>
                            @endif
                            @if ($document->notes)
                                <p class="mt-1 line-clamp-1 text-xs text-slate-400">{{ $document->notes }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center justify-end gap-1">
                        <x-panel.action-button icon="download" label="Unduh dokumen" tone="brand" href="{{ \App\Support\PanelContext::route('documents.download', $document->id) }}" />
                        @if ($document->uploaded_by === 'employee' && (int) $document->users_id === (int) auth()->id())
                            <x-panel.action-button icon="pencil" label="Edit dokumen" tone="brand" wire:click="openEdit({{ $document->id }})" />
                            <x-panel.action-button icon="trash" label="Hapus dokumen" tone="rose" wire:click="confirmDelete({{ $document->id }})" />
                        @endif
                    </div>
                </div>
            @empty
                <div class="panel-card px-6 py-12 text-center text-sm text-slate-400">Belum ada dokumen.</div>
            @endforelse
        </div>

        @if ($documents->hasPages())
            <div>{{ $documents->links() }}</div>
        @endif
    @endif

    @if ($showUpload)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Unggah' }} Dokumen</h3>
                <p class="mt-1 text-sm text-slate-500">PDF/JPG/PNG, maksimal 10 MB.</p>

                <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="panel-label">Jenis Dokumen (Sistem)</label>
                        <x-panel.search-select
                            model="archive_type_id"
                            :options="$archiveTypes"
                            :selected="$archive_type_id"
                            placeholder="Pilih jenis dokumen…"
                            empty-label="Pilih jenis dokumen…"
                            search-placeholder="Cari jenis dokumen…"
                        />
                        @error('archive_type_id') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="panel-label">Kategori Dokumen</label>
                        <x-panel.search-select
                            model="document_type"
                            :options="$documentTypes"
                            :selected="$document_type"
                            placeholder="Pilih kategori…"
                            empty-label="Pilih kategori…"
                            search-placeholder="Cari kategori…"
                        />
                        @error('document_type') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label" for="doc-name">Nama dokumen</label>
                        <input id="doc-name" type="text" wire:model="document_name" class="panel-input" placeholder="Contoh: KTP - Nama">
                        @error('document_name') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label" for="doc-number">Nomor dokumen</label>
                        <input id="doc-number" type="text" wire:model="document_number" class="panel-input" placeholder="Opsional">
                        @error('document_number') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label" for="doc-issue">Tanggal terbit</label>
                        <input id="doc-issue" type="date" wire:model="issue_date" class="panel-input">
                        @error('issue_date') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label" for="doc-expiry">Tanggal kedaluwarsa</label>
                        <input id="doc-expiry" type="date" wire:model="expiry_date" class="panel-input">
                        @error('expiry_date') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="panel-label" for="doc-file">File {{ $editingId ? '(kosongkan jika tidak diganti)' : '' }}</label>
                        <input id="doc-file" type="file" wire:model="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
                        <div wire:loading wire:target="file" class="mt-1 text-xs text-brand-700">Mengunggah…</div>
                        @error('file') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="panel-label" for="doc-notes">Catatan (opsional)</label>
                        <textarea id="doc-notes" wire:model="notes" rows="2" class="panel-input"></textarea>
                        @error('notes') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 mt-2 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:col-span-2">
                        <button type="button" wire:click="closeUpload" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled" wire:target="save,file">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($deleting)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus dokumen?</h3>
                <p class="mt-1 text-sm text-slate-500">Dokumen <span class="font-semibold text-slate-700">{{ $deleting->document_name }}</span> akan dihapus permanen.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-primary bg-rose-600 hover:bg-rose-700" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
