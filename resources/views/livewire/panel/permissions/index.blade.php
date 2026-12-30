<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Izin & Cuti</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $canManage ? 'Kelola pengajuan izin dan cuti pegawai.' : 'Riwayat pengajuan izin dan cuti Anda.' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($canManage)
                <button type="button" wire:click="openReport" class="panel-btn-secondary">
                    <x-panel.icon name="printer" class="h-4 w-4" />
                    Cetak Laporan
                </button>
            @endif
            @if ($employee || $canManage)
                <a href="{{ \App\Support\PanelContext::route('permissions.create') }}" class="panel-btn-primary">+ Ajukan Izin</a>
            @endif
        </div>
    </div>

    <x-panel.filter
        :active="(filled($status) ? 1 : 0) + ($canManage && filled($search) ? 1 : 0)"
        :summary="'Menampilkan '.$permissions->count().' dari '.$permissions->total().' pengajuan'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="panel-label">Status</label>
                <x-panel.search-select
                    model="status"
                    :options="['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']"
                    :selected="$status"
                    placeholder="Semua status"
                    empty-label="Semua status"
                    search-placeholder="Cari status…"
                    allow-empty
                    live
                />
            </div>
            @if ($canManage)
                <div>
                    <label class="panel-label" for="perm-search">Cari pegawai</label>
                    <input id="perm-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama atau NIPPAM">
                </div>
            @endif
        </div>
    </x-panel.filter>

    <div class="space-y-3">
        @forelse ($permissions as $permission)
            @php
                $days = $permission->start_permission_date && $permission->end_permission_date
                    ? (int) $permission->start_permission_date->diffInDays($permission->end_permission_date) + 1
                    : null;
            @endphp
            <div class="panel-card p-4 sm:p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-panel.icon name="calendar" class="h-5 w-5" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900">{{ $permission->permission?->name ?? 'Izin' }}</h2>
                            <x-panel.status-badge :status="$permission->approval_status" />
                        </div>

                        @if ($canManage)
                            <p class="mt-1 text-sm font-medium text-slate-700">{{ $permission->employee?->name ?? '—' }}</p>
                        @endif

                        <p class="mt-1 text-sm text-slate-500">
                            {{ $permission->start_permission_date?->translatedFormat('d M Y') ?? '—' }} – {{ $permission->end_permission_date?->translatedFormat('d M Y') ?? '—' }}
                            @if ($days) · {{ $days }} hari @endif
                        </p>

                        <p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $permission->permission_desc }}</p>

                        <div class="mt-2 flex flex-wrap gap-3 text-xs font-semibold">
                            @if ($permission->scan_doc)
                                <a href="{{ \App\Support\PanelFiles::url($permission->scan_doc) }}" target="_blank" class="text-brand-700 hover:text-brand-800">Dokumen pendukung</a>
                            @endif
                            @if ($permission->signed_form_path)
                                <a href="{{ \App\Support\PanelFiles::url($permission->signed_form_path) }}" target="_blank" class="text-emerald-700 hover:text-emerald-800">Form TTD</a>
                            @endif
                            <button type="button" wire:click="downloadForm({{ $permission->id }})" class="text-slate-600 hover:text-slate-900">Unduh form cuti</button>
                        </div>

                        @if ($permission->approval_notes)
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                                Catatan: {{ $permission->approval_notes }}
                                @if ($permission->approver) · {{ $permission->approver->name }} @endif
                            </p>
                        @endif
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <button type="button" wire:click="openView({{ $permission->id }})" class="panel-btn-secondary px-3 py-2 text-xs">Detail</button>
                        @if ($permission->approval_status === 'pending' && ($canApprove || ($employee && (int) $permission->employee_id === (int) $employee->id)))
                            <button type="button" wire:click="openEdit({{ $permission->id }})" class="panel-btn-secondary px-3 py-2 text-xs text-brand-700 hover:bg-brand-50">Edit</button>
                        @endif
                        @if ($canApprove && $permission->approval_status === 'pending')
                            <button type="button" wire:click="openAction({{ $permission->id }}, 'approved')" class="panel-btn-secondary px-3 py-2 text-xs text-emerald-700 hover:bg-emerald-50">
                                <x-panel.icon name="check" class="h-4 w-4" /> Setujui
                            </button>
                            <button type="button" wire:click="openAction({{ $permission->id }}, 'rejected')" class="panel-btn-secondary px-3 py-2 text-xs text-rose-700 hover:bg-rose-50">
                                <x-panel.icon name="x" class="h-4 w-4" /> Tolak
                            </button>
                        @elseif ($employee && (int) $permission->employee_id === (int) $employee->id && $permission->approval_status === 'pending')
                            <button type="button" wire:click="cancelRequest({{ $permission->id }})" wire:confirm="Batalkan pengajuan ini?" class="panel-btn-secondary px-3 py-2 text-xs text-rose-700 hover:bg-rose-50">Batalkan</button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="panel-card px-6 py-12 text-center text-sm text-slate-400">Belum ada pengajuan izin.</div>
        @endforelse
    </div>

    @if ($permissions->hasPages())
        <div>{{ $permissions->links() }}</div>
    @endif

    @if ($viewing)
        @php
            $viewDays = $viewing->start_permission_date && $viewing->end_permission_date
                ? (int) $viewing->start_permission_date->diffInDays($viewing->end_permission_date) + 1
                : null;
        @endphp
        <div class="panel-modal-backdrop" wire:click.self="closeView">
            <div class="panel-modal-sheet max-w-lg">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Izin & Cuti</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $viewing->employee?->name ?? '—' }}</p>
                    </div>
                    <button type="button" wire:click="closeView" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Jenis</dt><dd class="font-semibold text-slate-800">{{ $viewing->permission?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Status</dt><dd><x-panel.status-badge :status="$viewing->approval_status" /></dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Periode</dt><dd class="font-medium text-slate-800">{{ $viewing->start_permission_date?->translatedFormat('d M Y') }} – {{ $viewing->end_permission_date?->translatedFormat('d M Y') }} @if ($viewDays) ({{ $viewDays }} hari) @endif</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Alasan</dt><dd class="max-w-[65%] text-right font-medium text-slate-800">{{ $viewing->permission_desc }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Diproses Oleh</dt><dd class="font-medium text-slate-800">{{ $viewing->approver?->name ?? 'Belum diproses' }}</dd></div>
                    @if ($viewing->approval_notes)
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Catatan</dt><dd class="max-w-[65%] text-right font-medium text-slate-800">{{ $viewing->approval_notes }}</dd></div>
                    @endif
                </dl>
                <div class="mt-4 flex flex-wrap gap-3 text-xs font-semibold">
                    @if ($viewing->scan_doc)
                        <a href="{{ \App\Support\PanelFiles::url($viewing->scan_doc) }}" target="_blank" class="text-brand-700 hover:text-brand-800">Dokumen pendukung</a>
                    @endif
                    @if ($viewing->signed_form_path)
                        <a href="{{ \App\Support\PanelFiles::url($viewing->signed_form_path) }}" target="_blank" class="text-emerald-700 hover:text-emerald-800">Form TTD</a>
                    @endif
                </div>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($editingId)
        <div class="panel-modal-backdrop" wire:click.self="closeEdit">
            <div class="panel-modal-sheet max-w-lg">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Edit Pengajuan Izin & Cuti</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Hanya pengajuan berstatus Menunggu yang dapat diubah.</p>
                    </div>
                    <button type="button" wire:click="closeEdit" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <form wire:submit="saveEdit" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Jenis Izin/Cuti</label>
                        <x-panel.search-select model="editForm.permission_id" :options="$permissionTypes" :selected="$editForm['permission_id'] ?? ''" placeholder="Pilih jenis" empty-label="Pilih jenis" allow-empty />
                        @error('editForm.permission_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="panel-label" for="ep-start">Tanggal Mulai</label>
                            <input id="ep-start" type="date" wire:model="editForm.start_permission_date" class="panel-input">
                            @error('editForm.start_permission_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="panel-label" for="ep-end">Tanggal Selesai</label>
                            <input id="ep-end" type="date" wire:model="editForm.end_permission_date" class="panel-input">
                            @error('editForm.end_permission_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="panel-label" for="ep-desc">Alasan / Deskripsi</label>
                        <textarea id="ep-desc" rows="3" wire:model="editForm.permission_desc" class="panel-input"></textarea>
                        @error('editForm.permission_desc') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="ep-doc">Dokumen Pendukung (Opsional)</label>
                        <input id="ep-doc" type="file" wire:model="editScanDoc" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        @error('editScanDoc') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="panel-modal-footer">
                        <button type="button" wire:click="closeEdit" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($selectedId)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $action === 'approved' ? 'Setujui pengajuan' : 'Tolak pengajuan' }}</h3>
                        <p class="mt-0.5 text-sm text-slate-500">Tambahkan catatan persetujuan (opsional untuk disetujui, wajib untuk ditolak).</p>
                    </div>
                    <button type="button" wire:click="closeAction" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <label class="panel-label" for="approval-file">Form TTD {{ $action === 'approved' ? '(wajib)' : '(opsional)' }}</label>
                        <input id="approval-file" type="file" wire:model="approvalFile" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-dashed border-brand-200 bg-brand-50/40 px-3 py-3 text-sm text-slate-600 transition hover:bg-brand-50/70 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-700">
                        <p class="mt-1.5 text-xs text-slate-400">Unggah form cuti yang sudah ditandatangani basah. PDF/JPG/PNG, maks. 10 MB.</p>
                        @error('approvalFile') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="panel-label" for="approval-notes">Catatan</label>
                        <textarea id="approval-notes" wire:model="notes" rows="3" class="panel-input" placeholder="Tulis catatan…"></textarea>
                        @error('notes') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeAction" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="confirmAction" class="{{ $action === 'approved' ? 'panel-btn-primary' : 'panel-btn-danger' }}" wire:loading.attr="disabled">
                        {{ $action === 'approved' ? 'Setujui' : 'Tolak' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showReport)
        <div class="panel-modal-backdrop" wire:click.self="closeReport">
            <div class="panel-modal-sheet max-w-2xl">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-[var(--color-text-primary)]">Cetak Laporan Izin &amp; Cuti</h3>
                        <p class="mt-0.5 text-sm text-[var(--color-text-secondary)]">Filter laporan berdasarkan periode, jenis izin/cuti, status persetujuan, dan pegawai.</p>
                    </div>
                    <button type="button" wire:click="closeReport" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="get" action="{{ route('permissions.report') }}" target="_blank" class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="panel-label" for="perm-report-from">Dari tanggal</label>
                        <input id="perm-report-from" type="date" name="date_from" wire:model="reportForm.date_from" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label" for="perm-report-to">Sampai tanggal</label>
                        <input id="perm-report-to" type="date" name="date_to" wire:model="reportForm.date_to" class="panel-input">
                    </div>
                    <div>
                        <label class="panel-label" for="perm-report-type">Jenis Izin/Cuti</label>
                        <select id="perm-report-type" name="permission_id" wire:model="reportForm.permission_id" class="panel-input">
                            <option value="">Semua jenis</option>
                            @foreach ($reportPermissionTypes as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="panel-label" for="perm-report-status">Status Persetujuan</label>
                        <select id="perm-report-status" name="approval_status" wire:model="reportForm.approval_status" class="panel-input">
                            <option value="">Semua status</option>
                            <option value="pending">Menunggu</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="panel-label">Pegawai <span class="font-normal text-[var(--color-text-muted)]">(opsional)</span></label>
                        <x-panel.search-select
                            model="reportForm.employee_id"
                            :options="$employees"
                            :selected="$reportForm['employee_id'] ?? ''"
                            placeholder="Semua pegawai"
                            empty-label="Semua pegawai"
                            search-placeholder="Cari nama pegawai…"
                            name="employee_id"
                            allow-empty
                            live
                        />
                    </div>
                    <div class="panel-modal-footer sm:col-span-2">
                        <button type="button" wire:click="closeReport" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary">
                            <x-panel.icon name="printer" class="h-4 w-4" />
                            Cetak Laporan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
