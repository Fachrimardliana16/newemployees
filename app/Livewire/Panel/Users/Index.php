<?php

namespace App\Livewire\Panel\Users;

use App\Livewire\Concerns\HasPerPage;

use App\Models\User;
use App\Support\UserDeletionGuard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('layouts.panel')]
#[Title('Manajemen Pengguna')]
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
    public array $selectedUserIds = [];

    public string $selectionMessage = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectAllVisible(): void
    {
        $this->selectedUserIds = $this->userQuery()
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selectedUserIds = [];
        $this->selectionMessage = '';
    }

    public function verifySelected(): void
    {
        abort_unless(Auth::user()->hasRole('superadmin') || Auth::user()->hasPermissionTo('update_user'), 403);

        $ids = array_values(array_filter(array_map('intval', $this->selectedUserIds)));

        if ($ids === []) {
            $this->selectionMessage = 'Pilih minimal satu pengguna.';

            return;
        }

        User::query()->whereIn('id', $ids)->update(['is_verified' => true]);
        $this->selectionMessage = count($ids).' pengguna berhasil diverifikasi.';
        $this->selectedUserIds = [];
    }

    public function deleteSelected(): void
    {
        abort_unless(Auth::user()->hasRole('superadmin') || Auth::user()->hasPermissionTo('delete_user'), 403);

        $ids = array_values(array_filter(array_map('intval', $this->selectedUserIds)));
        $deleted = 0;
        $skipped = 0;

        foreach (User::query()->whereIn('id', $ids)->get() as $user) {
            if ($user->id === Auth::id() || $user->hasRole('superadmin') || UserDeletionGuard::deletionBlockedReason($user) !== null || ! Gate::allows('delete', $user)) {
                $skipped++;

                continue;
            }

            try {
                $user->delete();
                $deleted++;
            } catch (QueryException|\RuntimeException) {
                $skipped++;
            }
        }

        $this->selectedUserIds = [];
        $this->selectionMessage = "{$deleted} pengguna dihapus".($skipped > 0 ? ", {$skipped} dilewati karena dilindungi." : '.');
    }

    public function openCreate(): void
    {
        Gate::authorize('create', User::class);

        $this->editingId = null;
        $this->form = [
            'name' => '',
            'email' => '',
            'username' => '',
            'password' => '',
            'roles' => [],
            'is_verified' => false,
            'is_active' => true,
        ];

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $user = $this->findUser($id);
        Gate::authorize('update', $user);

        $this->editingId = $id;
        $this->form = [
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'password' => '',
            'roles' => $user->roles->pluck('name')->all(),
            'is_verified' => (bool) $user->is_verified,
            'is_active' => (bool) $user->is_active,
        ];

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $actor = Auth::user();
        $editing = $this->editingId !== null ? $this->findUser($this->editingId) : null;

        $editing !== null
            ? Gate::authorize('update', $editing)
            : Gate::authorize('create', User::class);

        $newRoles = array_values(array_unique($this->form['roles'] ?? []));

        if (in_array('superadmin', $newRoles, true) && ! $actor->hasRole('superadmin')) {
            abort(403, 'Hanya superadmin yang boleh memberikan role superadmin.');
        }

        if ($editing && $editing->hasRole('superadmin') && ! $actor->hasRole('superadmin')) {
            abort(403, 'Akun superadmin hanya boleh diubah oleh superadmin.');
        }

        if ($editing && $editing->is($actor) && ! (bool) ($this->form['is_active'] ?? true)) {
            $this->addError('form.is_active', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        if ($editing && $editing->hasRole('superadmin') && ! in_array('superadmin', $newRoles, true)) {
            if (User::query()->role('superadmin')->count() <= 1) {
                $this->addError('form.roles', 'Superadmin terakhir tidak boleh diturunkan role-nya.');

                return;
            }
        }

        $rules = [
            'form.name' => ['required', 'string', 'max:255'],
            'form.email' => array_merge(
                ['required', 'email', 'max:255'],
                [$this->editingId === null
                    ? 'unique:users,email'
                    : 'unique:users,email,'.$this->editingId.',id'],
            ),
            'form.username' => array_merge(
                ['required', 'string', 'max:255'],
                [$this->editingId === null
                    ? 'unique:users,username'
                    : 'unique:users,username,'.$this->editingId.',id'],
            ),
            'form.password' => $this->editingId === null
                ? ['required', 'string', 'min:8', 'max:255']
                : ['nullable', 'string', 'min:8', 'max:255'],
            'form.roles' => ['required', 'array', 'min:1'],
            'form.roles.*' => ['string', 'exists:roles,name'],
            'form.is_verified' => ['boolean'],
            'form.is_active' => ['boolean'],
        ];

        $this->validate($rules, [], [
            'form.name' => 'nama',
            'form.email' => 'email',
            'form.username' => 'username',
            'form.password' => 'kata sandi',
            'form.roles' => 'role',
        ]);

        $values = [
            'name' => $this->form['name'],
            'email' => $this->form['email'],
            'username' => $this->form['username'],
            'is_verified' => (bool) $this->form['is_verified'],
            'is_active' => (bool) $this->form['is_active'],
        ];

        if (! empty($this->form['password'])) {
            $values['password'] = Hash::make($this->form['password']);
        }

        DB::transaction(function () use ($values, $newRoles, &$user, &$message): void {
            if ($this->editingId !== null) {
                $user = $this->findUser($this->editingId);
                $user->update($values);
                $message = 'Pengguna berhasil diperbarui.';
            } else {
                $user = User::create($values);
                $message = 'Pengguna berhasil ditambahkan.';
            }

            $user->syncRoles($newRoles);
        });

        $this->closeForm();
        $this->resetPage();
        session()->flash('success', $message);
    }

    public function closeForm(): void
    {
        $this->reset(['showForm', 'editingId', 'form']);
        $this->resetValidation();
    }

    public function confirmDelete(int $id): void
    {
        $user = $this->findUser($id);

        if ($user->id === Auth::id() || $user->hasRole('superadmin')) {
            session()->flash('error', 'Akun ini tidak bisa dihapus.');

            return;
        }

        $blocked = UserDeletionGuard::deletionBlockedReason($user);

        if ($blocked !== null) {
            session()->flash('error', $blocked);

            return;
        }

        Gate::authorize('delete', $user);

        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        abort_unless($this->deletingId !== null, 404);

        $user = $this->findUser($this->deletingId);

        if ($user->id === Auth::id() || $user->hasRole('superadmin')) {
            session()->flash('error', 'Akun ini tidak bisa dihapus.');
            $this->deletingId = null;

            return;
        }

        Gate::authorize('delete', $user);

        try {
            $user->delete();
            session()->flash('success', 'Pengguna berhasil dihapus.');
        } catch (QueryException|\RuntimeException $exception) {
            session()->flash('error', $exception->getMessage());
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.panel.users.index', [
            'users' => $this->userQuery()->latest()->paginate($this->perPageCount()),
            'roles' => Role::query()->orderBy('name')->pluck('name', 'name'),
            'deleting' => $this->deletingId !== null ? $this->findUser($this->deletingId) : null,
            'canCreate' => Gate::allows('create', User::class),
            'canUpdate' => Auth::user()->hasRole('superadmin') || Auth::user()->hasPermissionTo('update_user'),
            'canDelete' => Auth::user()->hasRole('superadmin') || Auth::user()->hasPermissionTo('delete_user'),
        ]);
    }

    private function userQuery()
    {
        return User::query()
            ->with('roles:id,name')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('username', 'like', $term);
                });
            });
    }

    private function findUser(int $id): User
    {
        $user = User::query()->find($id);

        abort_unless($user, 404);

        return $user;
    }
}
