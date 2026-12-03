<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Izin & Cuti</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $canManage ? 'Kelola pengajuan izin dan cuti pegawai beserta persetujuannya.' : 'Riwayat pengajuan izin dan cuti Anda.' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="openReport" class="panel-btn-secondary">
                <x-panel.icon name="printer" class="h-4 w-4" />
                Cetak Laporan
            </button>
            @if ($employee || $canManage)
                <a href="{{ \App\Support\PanelContext::route('permissions.create') }}" class="panel-btn-primary">+ Ajukan Izin</a>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <x-panel.stat-card :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" :icon="$stat['icon']" />
        @endforeach
    </div>

    <x-panel.filter
        :active="(filled($status) ? 1 : 0) + (filled($permissionId) ? 1 : 0) + ($canManage && filled($search) ? 1 : 0) + (filled($dateFrom) ? 1 : 0) + (filled($dateTo) ? 1 : 0) + (filled($trashed) ? 1 : 0)"
        :summary="'Menampilkan '.$permissions->count().' dari '.$permissions->total().' pengajuan'"
    >
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <label class="panel-label">Status</label>
                <x-panel.search-select
                    model="status"
                    :options="['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan']"
                    :selected="$status"
                    placeholder="Semua status"
                    empty-label="Semua status"
                    search-placeholder="Cari status…"
                    allow-empty
                    live
                />
            </div>
            <div>
                <label class="panel-label">Jenis Izin/Cuti</label>
                <x-panel.search-select
                    model="permissionId"
                    :options="$permissionTypes->all()"
                    :selected="$permissionId"
                    placeholder="Semua jenis"
                    empty-label="Semua jenis"
                    search-placeholder="Cari jenis…"
                    allow-empty
                    live
                />
            </div>
            @if ($canManage)
                <div class="xl:col-span-2">
                    <label class="panel-label" for="perm-search">Cari pegawai</label>
                    <input id="perm-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama atau NIPPAM">
                </div>
            @endif
            <div>
                <label class="panel-label">Dari tanggal</label>
                <input type="date" wire:model.live="dateFrom" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Sampai tanggal</label>
                <input type="date" wire:model.live="dateTo" class="panel-input">
            </div>
            <div>
                <label class="panel-label">Data terhapus</label>
                <select wire:model.live="trashed" class="panel-input">
                    <option value="">Tidak termasuk</option>
                    <option value="with">Termasuk terhapus</option>
                    <option value="only">Hanya terhapus</option>
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="resetFilters" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Reset filter</button>
        </div>
    </x-panel.filter>

    @if (count($selected) > 0)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-800">{{ count($selected) }} pengajuan dipilih</span>
            @if ($canDelete)
                @if ($trashed !== 'only')
                    <button type="button" wire:click="bulkDelete" wire:confirm="Hapus pengajuan terpilih?" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Hapus terpilih</button>
                @endif
                @if ($trashed !== '')
                    <button type="button" wire:click="bulkRestore" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan terpilih</button>
                @endif
                @if ($trashed === 'only' || $trashed === 'with')
                    <button type="button" wire:click="bulkForceDelete" wire:confirm="Hapus permanen pengajuan terpilih?" class="rounded-lg bg-slate-700 px-3 py-1.5 text-xs font-semibold text-white">Hapus permanen</button>
                @endif
            @endif
        </div>
    @endif

    <div class="space-y-3">
        @forelse ($permissions as $permission)
            @php
                $days = $permission->start_permission_date && $permission->end_permission_date
                    ? (int) $permission->start_permission_date->diffInDays($permission->end_permission_date) + 1
                    : null;
                $isTrashed = method_exists($permission, 'trashed') && $permission->trashed();
            @endphp
            <div class="panel-card p-4 sm:p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" wire:model.live="selected" value="{{ $permission->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-panel.icon name="calendar" class="h-5 w-5" />
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900">{{ $permission->permission?->name ?? 'Izin' }}</h2>
                            <x-panel.status-badge :status="$permission->approval_status" />
                            @if ($isTrashed)
                                <span class="panel-badge bg-slate-100 text-slate-500 ring-1 ring-slate-200">Terhapus</span>
                            @endif
                        </div>

                        @if ($canManage)
                            <p class="mt-1 text-sm font-medium text-slate-700">{{ $permission->employee?->name ?? '—' }} @if ($permission->employee?->nippam)<span class="text-xs text-slate-400">· {{ $permission->employee->nippam }}</span>@endif</p>
                        @endif

                        <p class="mt-1 text-sm text-slate-500">
                            {{ $permission->start_permission_date?->translatedFormat('d M Y') ?? '—' }} – {{ $permission->end_permission_date?->translatedFormat('d M Y') ?? '—' }}
                            @if ($days) · {{ $days }} hari @endif
                        </p>

                        <p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $permission->permission_desc }}</p>

                        <div class="mt-2 flex flex-wrap items-center gap-1">
                            @if ($permission->scan_doc)
                                <x-panel.action-button icon="document" label="Dokumen pendukung" tone="brand" href="{{ \App\Support\PanelFiles::url($permission->scan_doc) }}" target="_blank" />
                            @endif
                            @if ($permission->signed_form_path)
                                <x-panel.action-button icon="document-text" label="Form TTD" tone="emerald" href="{{ \App\Support\PanelFiles::url($permission->signed_form_path) }}" target="_blank" />
                            @endif
                            <x-panel.action-button icon="download" label="Unduh form cuti" wire:click="downloadForm({{ $permission->id }})" />
                            <x-panel.action-button icon="eye" label="Detail pengajuan" wire:click="openDetail({{ $permission->id }})" />
                            @if ($canUpdate && ! $isTrashed)
                                <x-panel.action-button icon="pencil" label="Ubah pengajuan" tone="brand" wire:click="openEdit({{ $permission->id }})" />
                            @endif
                            @if ($canDelete)
                                @if ($isTrashed)
                                    <x-panel.action-button icon="arrow-path" label="Pulihkan" tone="emerald" wire:click="restoreRecord({{ $permission->id }})" />
                                    <x-panel.action-button icon="trash" label="Hapus permanen" tone="rose" wire:click="forceDeleteRecord({{ $permission->id }})" wire:confirm="Hapus permanen pengajuan ini?" />
                                @else
                                    <x-panel.action-button icon="trash" label="Hapus pengajuan" tone="rose" wire:click="deleteRecord({{ $permission->id }})" wire:confirm="Hapus pengajuan ini?" />
                                @endif
                            @endif
                        </div>

                        @if ($permission->approval_notes)
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                                Catatan: {{ $permission->approval_notes }}
                                @if ($permission->approver) · {{ $permission->approver->name }} @endif
                            </p>
                        @endif
                    </div>

                    @if ($canApprove && $permission->approval_status === 'pending' && ! $isTrashed)
                        <div class="flex shrink-0 flex-wrap items-center gap-1">
                            <x-panel.action-button icon="check" label="Setujui" tone="emerald" wire:click="openAction({{ $permission->id }}, 'approved')" />
                            <x-panel.action-button icon="x" label="Tolak" tone="rose" wire:click="openAction({{ $permission->id }}, 'rejected')" />
                        </div>
                    @elseif ($employee && (int) $permission->employee_id === (int) $employee->id && $permission->approval_status === 'pending' && ! $isTrashed)
                        <x-panel.action-button icon="x" label="Batalkan pengajuan" tone="rose" wire:click="cancelRequest({{ $permission->id }})" wire:confirm="Batalkan pengajuan ini?" />
                    @endif
                </div>
            </div>
        @empty
            <div class="panel-card px-6 py-12 text-center text-sm text-slate-400">Belum ada pengajuan izin.</div>
        @endforelse
    </div>

    @if ($permissions->hasPages())
        <div>{{ $permissions->links() }}</div>
    @endif

    @if ($showReport)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Cetak Laporan Izin & Cuti</h3>
                <p class="mt-1 text-sm text-slate-500">Filter laporan berdasarkan periode, jenis izin/cuti, dan status persetujuan.</p>

                <form method="get" action="{{ route('permissions.report') }}" target="_blank" class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="panel-label">Dari tanggal</label>
                        <input type="date" name="date_from" wire:model="reportForm.date_from" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label">Sampai tanggal</label>
                        <input type="date" name="date_to" wire:model="reportForm.date_to" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label">Jenis Izin/Cuti</label>
                        <select name="permission_id" wire:model="reportForm.permission_id" class="panel-input">
                            <option value="">Semua jenis</option>
                            @foreach ($reportPermissionTypes as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Status Persetujuan</label>
                        <select name="approval_status" wire:model="reportForm.approval_status" class="panel-input">
                            <option value="">Semua status</option>
                            <option value="pending">Menunggu</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Pegawai <span class="font-normal text-slate-400">(opsional)</span></label>
                        <x-panel.search-select
                            model="reportForm.employee_id"
                            :options="$employees->all()"
                            :selected="$reportForm['employee_id'] ?? ''"
                            placeholder="Semua pegawai"
                            empty-label="Semua pegawai"
                            search-placeholder="Cari nama pegawai…"
                            name="employee_id"
                            allow-empty
                            live
                        />
                    </div>
                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 mt-2 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:col-span-2">
                        <button type="button" wire:click="closeReport" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">Cetak Laporan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($selectedId)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">{{ $action === 'approved' ? 'Setujui pengajuan' : 'Tolak pengajuan' }}</h3>
                <p class="mt-1 text-sm text-slate-500">Tambahkan catatan persetujuan (opsional untuk disetujui, wajib untuk ditolak).</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label" for="approval-file">Form TTD {{ $action === 'approved' ? '(wajib)' : '(opsional)' }}</label>
                        <input id="approval-file" type="file" wire:model="approvalFile" accept=".pdf,.jpg,.jpeg,.png" class="panel-input">
                        <p class="mt-1 text-xs text-slate-400">Unggah form cuti yang sudah ditandatangani basah. PDF/JPG/PNG, maks. 10 MB.</p>
                        @error('approvalFile') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="approval-notes">Catatan</label>
                        <textarea id="approval-notes" wire:model="notes" rows="3" class="panel-input" placeholder="Tulis catatan…"></textarea>
                        @error('notes') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="closeAction" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="confirmAction" class="panel-btn-primary" wire:loading.attr="disabled">
                        {{ $action === 'approved' ? 'Setujui' : 'Tolak' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showDetail && $detail)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Izin & Cuti</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $detail->employee?->name ?? '—' }} · {{ $detail->permission?->name ?? 'Izin' }}</p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Status</dt><dd class="mt-1"><x-panel.status-badge :status="$detail->approval_status" /></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->start_permission_date?->translatedFormat('d F Y') }} – {{ $detail->end_permission_date?->translatedFormat('d F Y') }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Lama</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->start_permission_date && $detail->end_permission_date ? ((int) $detail->start_permission_date->diffInDays($detail->end_permission_date) + 1).' hari' : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Sisa Cuti</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->employee?->remaining_leave_balance !== null ? $detail->employee->remaining_leave_balance.' hari' : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Diproses Oleh</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->approver?->name ?? 'Belum ada' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal Keputusan</dt><dd class="mt-1 text-sm text-slate-900">{{ $detail->approved_at?->translatedFormat('d M Y H:i') ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Alasan / Deskripsi</dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $detail->permission_desc }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Catatan Persetujuan</dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $detail->approval_notes ?: '—' }}</dd></div>
                </dl>

                <div class="mt-4 flex flex-wrap gap-3 text-sm font-semibold">
                    @if ($detail->scan_doc)
                        <a href="{{ \App\Support\PanelFiles::url($detail->scan_doc) }}" target="_blank" class="text-brand-700 hover:text-brand-800">Dokumen pendukung</a>
                    @endif
                    @if ($detail->signed_form_path)
                        <a href="{{ \App\Support\PanelFiles::url($detail->signed_form_path) }}" target="_blank" class="text-emerald-700 hover:text-emerald-800">Form TTD</a>
                    @endif
                    <button type="button" wire:click="downloadForm({{ $detail->id }})" class="text-slate-600 hover:text-slate-900">Unduh form cuti</button>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeDetail" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showEdit)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">Ubah Pengajuan Izin/Cuti</h3>
                <form wire:submit="saveEdit" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="panel-label">Pegawai</label>
                        <x-panel.search-select
                            model="editForm.employee_id"
                            :options="$employees->all()"
                            :selected="$editForm['employee_id'] ?? ''"
                            placeholder="Pilih pegawai…"
                            empty-label="Pilih pegawai…"
                            search-placeholder="Cari nama pegawai…"
                            allow-empty
                            live
                        />
                        @error('editForm.employee_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Jenis Izin/Cuti</label>
                        <select wire:model="editForm.permission_id" class="panel-input">
                            @foreach ($permissionTypes as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('editForm.permission_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Status</label>
                        <select wire:model="editForm.approval_status" class="panel-input">
                            <option value="pending">Menunggu</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    <div>
                        <label class="panel-label">Tanggal Mulai</label>
                        <input type="date" wire:model="editForm.start_permission_date" class="panel-input">
                        @error('editForm.start_permission_date') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label">Tanggal Selesai</label>
                        <input type="date" wire:model="editForm.end_permission_date" class="panel-input">
                        @error('editForm.end_permission_date') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Alasan / Deskripsi</label>
                        <textarea wire:model="editForm.permission_desc" rows="3" class="panel-input"></textarea>
                        @error('editForm.permission_desc') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Catatan Persetujuan</label>
                        <textarea wire:model="editForm.approval_notes" rows="2" class="panel-input"></textarea>
                    </div>
                    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 mt-2 flex justify-end gap-2 border-t border-slate-100 bg-white px-6 py-4 sm:col-span-2">
                        <button type="button" wire:click="closeEdit" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
