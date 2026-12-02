<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Izin & Cuti</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $canManage ? 'Kelola pengajuan izin dan cuti pegawai.' : 'Riwayat pengajuan izin dan cuti Anda.' }}
            </p>
        </div>
        @if ($employee)
            <a href="{{ \App\Support\PanelContext::route('permissions.create') }}" class="panel-btn-primary">+ Ajukan Izin</a>
        @endif
    </div>

    <x-panel.filter
        :active="(filled($status) ? 1 : 0) + ($canManage && filled($search) ? 1 : 0)"
        :summary="'Menampilkan '.$permissions->count().' dari '.$permissions->total().' pengajuan'"
    >
        <div class="grid gap-3 sm:grid-cols-2">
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

                    @if ($canApprove && $permission->approval_status === 'pending')
                        <div class="flex shrink-0 flex-wrap gap-2">
                            <button type="button" wire:click="openAction({{ $permission->id }}, 'approved')" class="panel-btn-secondary px-3 py-2 text-xs text-emerald-700 hover:bg-emerald-50">
                                <x-panel.icon name="check" class="h-4 w-4" /> Setujui
                            </button>
                            <button type="button" wire:click="openAction({{ $permission->id }}, 'rejected')" class="panel-btn-secondary px-3 py-2 text-xs text-rose-700 hover:bg-rose-50">
                                <x-panel.icon name="x" class="h-4 w-4" /> Tolak
                            </button>
                        </div>
                    @elseif ($employee && (int) $permission->employee_id === (int) $employee->id && $permission->approval_status === 'pending')
                        <button type="button" wire:click="cancelRequest({{ $permission->id }})" wire:confirm="Batalkan pengajuan ini?" class="panel-btn-secondary px-3 py-2 text-xs text-rose-700 hover:bg-rose-50">Batalkan</button>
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

    @if ($selectedId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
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
</div>
