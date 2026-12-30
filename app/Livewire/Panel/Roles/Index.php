<?php

namespace App\Livewire\Panel\Roles;

use App\Support\PanelContext;
use App\Support\PermissionLabels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('layouts.panel')]
#[Title('Manajemen Peran')]
class Index extends Component
{
    use HasPerPage;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    /** @var array<int, string> */
    public array $selectedRoleIds = [];

    public string $selectionMessage = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Role::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectAllVisible(): void
    {
        $this->selectedRoleIds = $this->roleQuery()
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selectedRoleIds = [];
        $this->selectionMessage = '';
    }

    public function deleteSelected(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'delete_role'), 403);

        $roles = Role::query()->whereIn('id', array_map('intval', $this->selectedRoleIds))->get();
        $deleted = 0;
        $skipped = 0;

        foreach ($roles as $role) {
            if (in_array($role->name, ['superadmin', 'admin', 'user'], true) || $role->users()->exists() || ! Gate::allows('delete', $role)) {
                $skipped++;

                continue;
            }

            $role->delete();
            $deleted++;
        }

        $this->selectedRoleIds = [];
        \App\Support\AppCache::forgetNotificationRecipients();
        $this->selectionMessage = "{$deleted} peran dihapus".($skipped > 0 ? ", {$skipped} dilewati karena peran bawaan atau masih dipakai pengguna." : '.');
    }

    public function openCreate(): void
    {
        Gate::authorize('create', Role::class);

        $this->editingId = null;
        $this->form = [
            'name' => '',
            'panel_permissions' => [],
            'permissions' => [],
        ];

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $role = $this->findRole($id);
        Gate::authorize('update', $role);

        $this->editingId = $id;
        $this->form = [
            'name' => $role->name,
            'panel_permissions' => $role->permissions->where('name', 'like', 'access_%')->pluck('name')->values()->all(),
            'permissions' => $role->permissions->where('name', 'not like', 'access_%')->pluck('name')->values()->all(),
        ];

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->editingId !== null
            ? Gate::authorize('update', $this->findRole($this->editingId))
            : Gate::authorize('create', Role::class);

        $this->validate([
            'form.name' => array_merge(
                ['required', 'string', 'max:255'],
                [$this->editingId === null
                    ? 'unique:roles,name'
                    : 'unique:roles,name,'.$this->editingId.',id'],
            ),
            'form.panel_permissions' => ['array'],
            'form.panel_permissions.*' => ['string', 'exists:permissions,name'],
            'form.permissions' => ['array'],
            'form.permissions.*' => ['string', 'exists:permissions,name'],
        ], [], [
            'form.name' => 'nama peran',
        ]);

        $permissions = array_values(array_unique(array_merge(
            $this->form['panel_permissions'] ?? [],
            $this->form['permissions'] ?? [],
        )));

        if (in_array('access_admin_panel', $permissions, true) && ! Auth::user()->hasRole('superadmin')) {
            abort(403, 'Hanya superadmin yang boleh memberikan akses panel admin.');
        }

        if ($this->editingId !== null) {
            $role = $this->findRole($this->editingId);

            if (in_array($role->name, ['superadmin', 'admin', 'user'], true) && $this->form['name'] !== $role->name) {
                $this->addError('form.name', 'Nama role bawaan sistem tidak dapat diubah.');

                return;
            }

            if ($role->users()->exists() && ! collect($permissions)->contains(fn (string $permission) => str_starts_with($permission, 'access_'))) {
                $this->addError('form.panel_permissions', 'Role yang dipakai pengguna harus memiliki minimal satu akses panel.');

                return;
            }

            $role->update(['name' => $this->form['name']]);
            $message = 'Peran berhasil diperbarui.';
        } else {
            $role = Role::create(['name' => $this->form['name'], 'guard_name' => 'web']);
            $message = 'Peran berhasil ditambahkan.';
        }

        $role->syncPermissions($permissions);

        $this->closeForm();
        $this->resetPage();
        \App\Support\AppCache::forgetNotificationRecipients();
        session()->flash('success', $message);
    }

    public function closeForm(): void
    {
        $this->reset(['showForm', 'editingId', 'form']);
        $this->resetValidation();
    }

    public function confirmDelete(int $id): void
    {
        $role = $this->findRole($id);
        Gate::authorize('delete', $role);

        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        abort_unless($this->deletingId !== null, 404);

        $role = $this->findRole($this->deletingId);
        Gate::authorize('delete', $role);

        if ($role->name === 'superadmin') {
            session()->flash('error', 'Peran superadmin tidak bisa dihapus.');
        } elseif ($role->users()->count() > 0) {
            session()->flash('error', 'Peran masih dipakai pengguna. Pindahkan pengguna ke role lain terlebih dahulu.');
        } else {
            $role->delete();
            \App\Support\AppCache::forgetNotificationRecipients();
            session()->flash('success', 'Peran berhasil dihapus.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function render(): View
    {
        $featurePermissions = Permission::query()
            ->where('name', 'not like', 'access_%')
            ->orderBy('name')
            ->pluck('name');

        $grouped = [];

        foreach ($featurePermissions as $name) {
            $grouped[PermissionLabels::group($name)][] = [
                'name' => $name,
                'label' => PermissionLabels::label($name),
            ];
        }

        $groupOrder = ['Pegawai', 'Absensi', 'Payroll & Gaji', 'Rekrutmen', 'Penilaian Kinerja', 'Master Data', 'Keamanan & Pengguna', 'Log & Audit', 'Lainnya'];

        uksort($grouped, function (string $a, string $b) use ($groupOrder): int {
            $positionA = array_search($a, $groupOrder, true);
            $positionB = array_search($b, $groupOrder, true);

            return ($positionA === false ? 999 : $positionA) <=> ($positionB === false ? 999 : $positionB);
        });

        foreach ($grouped as &$items) {
            usort($items, fn (array $a, array $b): int => strcmp($a['label'], $b['label']));
        }
        unset($items);

        return view('livewire.panel.roles.index', [
            'roles' => $this->roleQuery()->orderBy('name')->paginate($this->perPageCount()),
            'panelPermissions' => Permission::query()
                ->where('name', 'like', 'access_%')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (Permission $permission): array => [$permission->name => PermissionLabels::panel($permission->name)]),
            'groupedPermissions' => $grouped,
            'deleting' => $this->deletingId !== null ? $this->findRole($this->deletingId) : null,
            'canCreate' => Gate::allows('create', Role::class),
            'canUpdate' => PanelContext::allows(Auth::user(), 'update_role'),
            'canDelete' => PanelContext::allows(Auth::user(), 'delete_role'),
        ]);
    }

    private function roleQuery()
    {
        return Role::query()
            ->withCount(['permissions', 'users'])
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'));
    }

    private function findRole(int $id): Role
    {
        $role = Role::query()->with('permissions')->find($id);

        abort_unless($role, 404);

        return $role;
    }
}
