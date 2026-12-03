<?php

namespace App\Livewire\Panel\MasterData;

use App\Livewire\Concerns\HasPerPage;

use App\Support\MasterDataRegistry;
use App\Support\PanelContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Satu komponen untuk semua modul master data (Bagian, Cabang, Jabatan, dst).
 * Perilaku tiap modul diambil dari MasterDataRegistry agar tidak ada
 * duplikasi kode CRUD per modul.
 */
#[Layout('layouts.panel')]
#[Title('Master Data')]
class Index extends Component
{
    use HasPerPage;
    use WithPagination;

    public string $module = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public function mount(string $module): void
    {
        $this->module = $module;
        $this->meta();
        $this->authorizeModule('view_any');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeModule('create');

        $this->editingId = null;
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $this->form[$field['name']] = $field['default'] ?? ($field['type'] === 'toggle' ? true : '');
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeModule('update');

        $record = $this->findRecord($id);

        $this->editingId = $id;
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $this->form[$field['name']] = $record->getAttribute($field['name']);
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeModule($this->editingId !== null ? 'update' : 'create');

        $meta = $this->meta();

        $rules = [];
        $attributes = [];

        foreach ($meta['fields'] as $field) {
            $rules['form.'.$field['name']] = $field['rules'];
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $this->validate($rules, [], $attributes);

        $values = [];

        foreach ($meta['fields'] as $field) {
            $values[$field['name']] = $this->form[$field['name']] ?? null;
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];

        if ($this->editingId !== null) {
            $this->findRecord($this->editingId)->update($values);
            $message = $meta['label'].' berhasil diperbarui.';
        } else {
            $model::create(array_merge($values, $meta['constraints'] ?? []));
            $message = $meta['label'].' berhasil ditambahkan.';
        }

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
        $this->authorizeModule('delete');

        $this->findRecord($id);
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        $this->authorizeModule('delete');

        abort_unless($this->deletingId !== null, 404);

        $record = $this->findRecord($this->deletingId);
        $label = $this->meta()['label'];

        try {
            $record->delete();
            session()->flash('success', $label.' berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', $label.' tidak bisa dihapus karena masih dipakai oleh data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorizeModule('view_any');
        $meta = $this->meta();

        return view('livewire.panel.master-data.index', [
            'meta' => $meta,
            'items' => $this->listQuery()
                ->orderBy($meta['order'] ?? 'name')
                ->paginate($this->perPageCount()),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'canCreate' => $this->hasModulePermission('create'),
            'canUpdate' => $this->hasModulePermission('update'),
            'canDelete' => $this->hasModulePermission('delete'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $meta = MasterDataRegistry::get($this->module);

        abort_unless($meta, 404);

        return $meta;
    }

    private function baseQuery(): Builder
    {
        /** @var class-string<Model> $model */
        $model = $this->meta()['model'];

        return $model::query()
            ->when($this->meta()['constraints'] ?? [], fn (Builder $query, array $conditions) => $query->where($conditions));
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();

        return $this->baseQuery()
            ->when($this->search !== '', function (Builder $query) use ($meta): void {
                $term = '%'.$this->search.'%';
                $fields = $meta['search'] ?? ['name'];

                $query->where(function (Builder $query) use ($fields, $term): void {
                    foreach ($fields as $field) {
                        if (str_contains($field, '.')) {
                            [$relation, $column] = explode('.', $field, 2);
                            $query->orWhereHas(
                                $relation,
                                fn (Builder $related) => $related->where($column, 'like', $term),
                            );

                            continue;
                        }

                        $query->orWhere($field, 'like', $term);
                    }
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('is_active', $this->status === '1'));
    }

    private function findRecord(int $id): Model
    {
        $record = $this->baseQuery()->find($id);

        abort_unless($record, 404);

        return $record;
    }

    private function hasModulePermission(string $action): bool
    {
        $resource = MasterDataRegistry::permissionFor($this->module);

        return $resource !== null
            && PanelContext::allows(Auth::user(), "{$action}_{$resource}");
    }

    private function authorizeModule(string $action): void
    {
        abort_unless($this->hasModulePermission($action), 403);
    }
}
