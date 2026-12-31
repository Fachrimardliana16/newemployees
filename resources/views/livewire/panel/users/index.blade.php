<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengguna</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola akun, role, dan status verifikasi pengguna.</p>
        </div>
        @if ($canCreate)
            <button type="button" wire:click="openCreate" class="panel-btn-primary">+ Tambah Pengguna</button>
        @endif
    </div>

    @php
        $activeUserFilters = (filled($search) ? 1 : 0)
            + (filled($roleFilter) ? 1 : 0)
            + (filled($verifiedFilter) ? 1 : 0)
            + (filled($activeFilter) ? 1 : 0);
        $roleOptions = $roles->toArray();
    @endphp

    <x-panel.filter
        :active="$activeUserFilters"
        :summary="'Menampilkan '.$users->count().' dari '.$users->total().' pengguna'"
    >
        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-1">
                <label class="panel-label" for="user-search">Cari</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-panel.icon name="search" class="h-5 w-5" />
                    </span>
                    <input id="user-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input pl-10" placeholder="Nama, email, atau username…">
                </div>
            </div>
            <div>
                <label class="panel-label">Role</label>
                <x-panel.search-select model="roleFilter" :options="$roleOptions" :selected="$roleFilter" placeholder="Semua role" empty-label="Semua role" allow-empty live />
            </div>
            <div>
                <label class="panel-label">Verifikasi</label>
                <x-panel.search-select model="verifiedFilter" :options="['1' => 'Terverifikasi', '0' => 'Belum verifikasi']" :selected="$verifiedFilter" placeholder="Semua" empty-label="Semua" :searchable="false" allow-empty live />
            </div>
            <div>
                <label class="panel-label">Status Aktif</label>
                <x-panel.search-select model="activeFilter" :options="['1' => 'Aktif', '0' => 'Nonaktif']" :selected="$activeFilter" placeholder="Semua" empty-label="Semua" :searchable="false" allow-empty live />
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="resetFilters" class="panel-action panel-action-primary px-2 py-1">Reset filter</button>
        </div>
    </x-panel.filter>

    @if ($canUpdate || $canDelete)
        <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2 text-slate-600">
                <span class="font-semibold text-slate-900">{{ count($selectedUserIds) }}</span> dipilih
                <button type="button" wire:click="selectAllVisible" class="panel-action panel-action-primary">Pilih semua di halaman ini</button>
                @if (count($selectedUserIds) > 0)
                    <button type="button" wire:click="clearSelection" class="panel-action panel-action-neutral">Bersihkan</button>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($canUpdate)
                    <button type="button" wire:click="verifySelected" wire:loading.attr="disabled" class="panel-btn-secondary panel-btn-sm" @disabled(count($selectedUserIds) === 0)>Verifikasi terpilih</button>
                @endif
                @if ($canDelete)
                    <button type="button" wire:click="deleteSelected" wire:confirm="Hapus pengguna terpilih? Akun yang dilindungi akan dilewati." wire:loading.attr="disabled" class="panel-btn-danger-soft panel-btn-sm" @disabled(count($selectedUserIds) === 0)>Hapus terpilih</button>
                @endif
            </div>
        </div>
    @endif

    @if ($selectionMessage !== '')
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">{{ $selectionMessage }}</div>
    @endif

    <x-panel.table-skeleton
        rows="7"
        cols="5"
        targets="perPage,search,role,status,verified,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    />

    <div
        wire:loading.delay.short.class="hidden"
        wire:target="perPage,search,role,status,verified,resetFilters,sortBy,gotoPage,nextPage,previousPage"
    >
    <div class="space-y-3 lg:hidden">
        @forelse ($users as $user)
            <div wire:key="user-card-{{ $user->id }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start gap-3">
                    @if ($canUpdate || $canDelete)
                        <input type="checkbox" wire:model.live="selectedUserIds" value="{{ $user->id }}" class="mt-3 h-4 w-4 shrink-0 rounded border-slate-300 text-brand-700 focus:ring-brand-500" aria-label="Pilih {{ $user->name }}">
                    @endif
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">
                        {{ \App\Support\PanelFormat::initial($user->name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-slate-900">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                        <p class="mt-1 text-xs text-slate-500">Username: {{ $user->username ?: '—' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1">
                        <span class="panel-badge bg-slate-100 text-slate-600 ring-1 ring-slate-200">{{ $user->roles->pluck('name')->implode(', ') ?: '—' }}</span>
                        <span @class([
                            'panel-badge',
                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $user->is_active,
                            'bg-rose-50 text-rose-700 ring-1 ring-rose-200' => ! (bool) $user->is_active,
                        ])>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                </div>

                @if (! $user->is_verified)
                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">Akun belum terverifikasi.</p>
                @endif

                <div class="mt-4 grid grid-cols-3 gap-2 border-t border-slate-100 pt-3">
                    <button type="button" wire:click="openView({{ $user->id }})" class="panel-btn-secondary w-full text-xs">Lihat</button>
                    @if ($canUpdate)
                        <button type="button" wire:click="openEdit({{ $user->id }})" class="panel-btn-secondary w-full text-xs">Edit</button>
                    @endif
                    @if ($canDelete)
                        <button type="button" wire:click="confirmDelete({{ $user->id }})" class="panel-btn-secondary w-full border-rose-200 text-xs text-rose-700 hover:bg-rose-50">Hapus</button>
                    @endif
                </div>
            </div>
        @empty
            <div class="panel-card px-6 py-10 text-center text-sm text-slate-400">Tidak ada pengguna yang cocok.</div>
        @endforelse

        @if ($users->hasPages())
            <div>{{ $users->links() }}</div>
        @endif
    </div>

    <div class="panel-card hidden overflow-hidden lg:block">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if ($canUpdate || $canDelete)
                            <th class="w-10 px-3 py-3">
                                <input type="checkbox" wire:click="selectAllVisible" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500" aria-label="Pilih semua pengguna di halaman ini">
                            </th>
                        @endif
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="name" label="Pengguna" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="username" label="Username" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 font-semibold">Role</th>
                        <th class="px-5 py-3">
                            <x-panel.sort-header field="is_active" label="Status" :sort-field="$sortField" :sort-direction="$sortDirection" />
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}" class="hover:bg-slate-50/70">
                            @if ($canUpdate || $canDelete)
                                <td class="px-3 py-3">
                                    <input type="checkbox" wire:model.live="selectedUserIds" value="{{ $user->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500" aria-label="Pilih {{ $user->name }}">
                                </td>
                            @endif
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                <p class="text-xs text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $user->username ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $user->roles->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span @class([
                                        'panel-badge',
                                        'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => (bool) $user->is_active,
                                        'bg-rose-50 text-rose-700 ring-1 ring-rose-200' => ! (bool) $user->is_active,
                                    ])>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    @if (! $user->is_verified)
                                        <span class="panel-badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">Belum verifikasi</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="inline-flex gap-1">
                                    <button type="button" wire:click="openView({{ $user->id }})" class="panel-action panel-action-neutral">Lihat</button>
                                    @if ($canUpdate)
                                        <button type="button" wire:click="openEdit({{ $user->id }})" class="panel-action panel-action-primary">Edit</button>
                                    @endif
                                    @if ($canDelete)
                                        <button type="button" wire:click="confirmDelete({{ $user->id }})" class="panel-action panel-action-danger">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($canUpdate || $canDelete) ? 6 : 5 }}" class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada pengguna yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $users->links() }}</div>
        @endif
    </div>
    </div>

    @if ($showForm)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-lg">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} Pengguna</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Atur identitas akun, peran, dan status akses.</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="rounded-xl p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form wire:submit="save" class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="panel-label">Nama</label>
                        <input type="text" wire:model="form.name" class="panel-input">
                        @error('form.name') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Email</label>
                        <input type="email" wire:model="form.email" class="panel-input">
                        @error('form.email') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Username</label>
                        <input type="text" wire:model="form.username" class="panel-input">
                        @error('form.username') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="panel-label">Kata Sandi {{ $editingId ? '(opsional)' : '' }}</label>
                        <input type="password" wire:model="form.password" class="panel-input" autocomplete="new-password">
                        @error('form.password') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="panel-label">Role</label>
                        <div class="grid gap-2 rounded-2xl border border-slate-200/80 bg-slate-50/40 p-3 sm:grid-cols-2">
                            @foreach ($roles as $roleName)
                                <label class="panel-check-tile bg-white">
                                    <input type="checkbox" wire:model="form.roles" value="{{ $roleName }}" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                    {{ $roleName }}
                                </label>
                            @endforeach
                        </div>
                        @error('form.roles') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <div class="flex flex-wrap gap-3">
                            <label class="panel-check-tile">
                                <input type="checkbox" wire:model="form.is_verified" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                Terverifikasi
                            </label>
                            <label class="panel-check-tile">
                                <input type="checkbox" wire:model="form.is_active" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                Aktif
                            </label>
                        </div>
                    </div>

                    <div class="panel-modal-footer sm:col-span-2">
                        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($viewing)
        <div class="panel-modal-backdrop" wire:click.self="closeView">
            <div class="panel-modal-sheet max-w-lg">
                <div class="panel-modal-header">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Detail Pengguna</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $viewing->email }}</p>
                    </div>
                    <button type="button" wire:click="closeView" class="panel-btn-icon h-9 w-9" aria-label="Tutup">
                        <x-panel.icon name="x" class="h-4 w-4" />
                    </button>
                </div>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Nama</dt><dd class="font-semibold text-slate-800">{{ $viewing->name }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Username</dt><dd class="font-medium text-slate-800">{{ $viewing->username ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Role</dt><dd class="font-medium text-slate-800">{{ $viewing->roles->pluck('name')->implode(', ') ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Status</dt><dd class="font-medium text-slate-800">{{ $viewing->is_active ? 'Aktif' : 'Nonaktif' }} · {{ $viewing->is_verified ? 'Terverifikasi' : 'Belum verifikasi' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Pegawai Terhubung</dt><dd class="font-medium text-slate-800">{{ $viewingEmployee ? $viewingEmployee->name.' ('.$viewingEmployee->nippam.')' : 'Tidak terhubung' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-400">Dibuat</dt><dd class="font-medium text-slate-800">{{ $viewing->created_at?->translatedFormat('d M Y H:i') ?? '—' }}</dd></div>
                </dl>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="closeView" class="panel-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($deletingId && $deleting)
        <div class="panel-modal-backdrop">
            <div class="panel-modal-sheet max-w-md">
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>
                <h3 class="text-lg font-bold text-slate-900">Hapus pengguna?</h3>
                <p class="mt-1.5 text-sm text-slate-500">Akun <span class="font-semibold text-slate-700">{{ $deleting->name }}</span> akan dihapus.</p>
                <div class="panel-modal-footer">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-danger" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
