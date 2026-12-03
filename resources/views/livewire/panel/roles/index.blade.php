<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Peran</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola role dan hak akses menu untuk setiap panel.</p>
        </div>
        @if ($canCreate)
            <button type="button" wire:click="openCreate" class="panel-btn-primary">+ Tambah Peran</button>
        @endif
    </div>

    <x-panel.filter
        :active="filled($search) ? 1 : 0"
        :summary="'Menampilkan '.$roles->count().' dari '.$roles->total().' peran'"
    >

        <x-slot:actions>
            <x-panel.per-page />
        </x-slot:actions>
        <label class="panel-label" for="role-search">Cari</label>
        <input id="role-search" type="search" wire:model.live.debounce.400ms="search" class="panel-input" placeholder="Nama peran…">
    </x-panel.filter>

    @if ($canDelete)
        <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2 text-slate-600">
                <span class="font-semibold text-slate-900">{{ count($selectedRoleIds) }}</span> dipilih
                <button type="button" wire:click="selectAllVisible" class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-50">Pilih semua di halaman ini</button>
                @if (count($selectedRoleIds) > 0)
                    <button type="button" wire:click="clearSelection" class="rounded-lg px-2 py-1 text-xs font-semibold text-slate-500 hover:bg-slate-100">Bersihkan</button>
                @endif
            </div>
            <button type="button" wire:click="deleteSelected" wire:confirm="Hapus peran terpilih? Peran bawaan dan peran yang masih dipakai akan dilewati." wire:loading.attr="disabled" class="panel-btn-secondary border-rose-200 text-xs text-rose-700 hover:bg-rose-50" @disabled(count($selectedRoleIds) === 0)>Hapus terpilih</button>
        </div>
    @endif

    @if ($selectionMessage !== '')
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">{{ $selectionMessage }}</div>
    @endif

    <div class="panel-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="panel-table w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        @if ($canDelete)
                            <th class="w-10 px-3 py-3">
                                <input type="checkbox" wire:click="selectAllVisible" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500" aria-label="Pilih semua peran di halaman ini">
                            </th>
                        @endif
                        <th class="px-5 py-3 font-semibold">Nama Peran</th>
                        <th class="px-5 py-3 font-semibold">Hak Akses</th>
                        <th class="px-5 py-3 font-semibold">Pengguna</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        <tr wire:key="role-{{ $role->id }}" class="hover:bg-slate-50/70">
                            @if ($canDelete)
                                <td class="px-3 py-3">
                                    <input type="checkbox" wire:model.live="selectedRoleIds" value="{{ $role->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-500" aria-label="Pilih {{ $role->name }}" @disabled(in_array($role->name, ['superadmin', 'admin', 'user'], true) || $role->users_count > 0)>
                                </td>
                            @endif
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $role->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ number_format($role->permissions_count, 0, ',', '.') }} permission</td>
                            <td class="px-5 py-3 text-slate-600">{{ number_format($role->users_count, 0, ',', '.') }} pengguna</td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($canUpdate && $role->name !== 'superadmin')
                                        <x-panel.action-button icon="pencil" label="Edit peran" tone="brand" wire:click="openEdit({{ $role->id }})" />
                                    @endif
                                    @if ($canDelete && ! in_array($role->name, ['superadmin', 'admin', 'user'], true))
                                        <x-panel.action-button icon="trash" label="Hapus peran" tone="rose" wire:click="confirmDelete({{ $role->id }})" />
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canDelete ? 5 : 4 }}" class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada peran yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $roles->links() }}</div>
        @endif
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="max-h-[calc(100dvh-2rem)] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" style="max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto;">
                <h3 class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} Peran</h3>

                <form wire:submit="save" class="mt-4 space-y-4">
                    <div>
                        <label class="panel-label">Nama Peran</label>
                        <input type="text" wire:model="form.name" class="panel-input">
                        @error('form.name') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <p class="text-sm font-bold text-slate-800">Akses Panel</p>
                        <div class="mt-2 grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-3">
                            @foreach ($panelPermissions as $value => $label)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" wire:model="form.panel_permissions" value="{{ $value }}" class="h-4 w-4 rounded border-slate-300 text-brand-700">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="text-sm font-bold text-slate-800">Akses Fitur & Menu</p>
                        <div class="mt-2 max-h-80 space-y-3 overflow-y-auto rounded-xl border border-slate-200 p-3">
                            @foreach ($groupedPermissions as $group => $permissions)
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $group }}</p>
                                    <div class="mt-1 grid gap-1.5 sm:grid-cols-2">
                                        @foreach ($permissions as $permission)
                                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                                <input type="checkbox" wire:model="form.permissions" value="{{ $permission['name'] }}" class="h-4 w-4 rounded border-slate-300 text-brand-700">
                                                {{ $permission['label'] }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeForm" class="panel-btn-secondary">Batal</button>
                        <button type="submit" class="panel-btn-primary" wire:loading.attr="disabled">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($deletingId && $deleting)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm sm:items-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-slate-900">Hapus peran?</h3>
                <p class="mt-1 text-sm text-slate-500">Peran <span class="font-semibold text-slate-700">{{ $deleting->name }}</span> akan dihapus.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="panel-btn-secondary">Batal</button>
                    <button type="button" wire:click="delete" class="panel-btn-primary bg-rose-600 hover:bg-rose-700" wire:loading.attr="disabled">Ya, hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
