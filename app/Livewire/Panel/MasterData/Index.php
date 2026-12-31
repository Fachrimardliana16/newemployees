<?php

namespace App\Livewire\Panel\MasterData;

use App\Models\MasterEmployeeBenefit;
use App\Models\MasterEmployeePosition;
use App\Models\MasterEmployeePositionBenefit;
use App\Models\MasterEmployeePositionSalaryCut;
use App\Models\MasterEmployeeSalaryCut;
use App\Support\AppCache;
use App\Support\MasterDataRegistry;
use App\Support\PanelContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\HasTableSort;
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
    use HasTableSort;
    use WithPagination;

    public string $module = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    /** @var array<string, string> */
    public array $filters = [];

    public string $trashed = '';

    /** @var array<int, string> */
    public array $selectedIds = [];

    public string $selectionMessage = '';

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $viewingId = null;

    public ?int $deletingId = null;

    // Position benefits & salary cuts sub-CRUD (jabatan)
    public ?int $positionCompId = null;

    public string $positionCompTab = 'benefits';

    public ?int $editingBenefitId = null;

    /** @var array<string, mixed> */
    public array $benefitForm = [
        'benefit_id' => '',
        'amount' => '',
        'desc' => '',
        'is_active' => true,
    ];

    public ?int $editingCutId = null;

    /** @var array<string, mixed> */
    public array $cutForm = [
        'salary_cuts_id' => '',
        'amount' => '',
        'desc' => '',
        'is_active' => true,
    ];

    public function mount(string $module): void
    {
        $this->module = $module;
        $meta = $this->meta();
        $this->authorizeModule('view_any');

        foreach ($meta['filters'] ?? [] as $filter) {
            $this->filters[$filter['field']] = '';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
    }

    public function updatedTrashed(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'trashed']);
        foreach ($this->meta()['filters'] ?? [] as $filter) {
            $this->filters[$filter['field']] = '';
        }
        $this->resetPage();
    }

    public function selectAllVisible(): void
    {
        $meta = $this->meta();
        $ids = $this->listQuery()
            ->orderBy($meta['order'] ?? 'name')
            ->paginate($this->perPageCount())
            ->getCollection()
            ->map(fn (Model $row): string => (string) $row->getKey())
            ->values()
            ->all();

        $this->selectedIds = $ids;
        $this->selectionMessage = '';
    }

    public function clearSelection(): void
    {
        $this->selectedIds = [];
        $this->selectionMessage = '';
    }

    public function deleteSelected(): void
    {
        $this->authorizeModule('delete');

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedIds), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        $records = $this->baseQuery()->whereIn('id', $ids)->get();
        $deleted = 0;
        $skipped = 0;

        foreach ($records as $record) {
            try {
                $record->delete();
                $deleted++;
            } catch (QueryException) {
                $skipped++;
            }
        }

        $this->invalidateCaches();
        $this->selectedIds = [];
        $this->selectionMessage = "{$deleted} data dihapus".($skipped > 0 ? ", {$skipped} dilewati karena masih dipakai data lain." : '.');
        $this->resetPage();
    }

    public function openView(int $id): void
    {
        $this->authorizeModule('view_any');
        $this->findRecord($id, withTrashed: true);
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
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
        $modelClass = $meta['model'];
        $table = (new $modelClass)->getTable();

        $rules = [];
        $attributes = [];

        foreach ($meta['fields'] as $field) {
            $fieldRules = is_array($field['rules'])
                ? $field['rules']
                : explode('|', (string) $field['rules']);

            if (! empty($field['unique'])) {
                $fieldRules[] = $this->editingId === null
                    ? 'unique:'.$table.','.$field['name']
                    : 'unique:'.$table.','.$field['name'].','.$this->editingId.',id';
            }

            $rules['form.'.$field['name']] = $fieldRules;
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $this->validate($rules, [], $attributes);

        $values = [];

        foreach ($meta['fields'] as $field) {
            $raw = $this->form[$field['name']] ?? null;
            $values[$field['name']] = ($field['type'] !== 'toggle' && $raw === '') ? null : $raw;
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];

        if ($this->editingId !== null) {
            $this->findRecord($this->editingId)->update($values);
            $message = $meta['label'].' berhasil diperbarui.';
        } else {
            if (! empty($meta['track_user'])) {
                $values['users_id'] = Auth::id();
            }

            $model::create(array_merge($values, $meta['constraints'] ?? []));
            $message = $meta['label'].' berhasil ditambahkan.';
        }

        $this->closeForm();
        $this->resetPage();
        $this->invalidateCaches();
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
            $this->invalidateCaches();
            session()->flash('success', $label.' berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', $label.' tidak bisa dihapus karena masih dipakai oleh data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function restore(int $id): void
    {
        $this->authorizeModule('delete');

        $meta = $this->meta();
        abort_unless($this->usesSoftDeletes($meta['model']), 404);

        $this->findRecord($id, withTrashed: true)->restore();
        $this->invalidateCaches();
        session()->flash('success', $meta['label'].' berhasil dipulihkan.');
        $this->resetPage();
    }

    public function forceDelete(int $id): void
    {
        $this->authorizeModule('delete');

        $meta = $this->meta();
        abort_unless($this->usesSoftDeletes($meta['model']), 404);

        try {
            $this->findRecord($id, withTrashed: true)->forceDelete();
            $this->invalidateCaches();
            session()->flash('success', $meta['label'].' berhasil dihapus permanen.');
        } catch (QueryException) {
            session()->flash('error', $meta['label'].' tidak bisa dihapus permanen karena masih dipakai oleh data lain.');
        }

        $this->resetPage();
    }

    public function openPositionComp(int $positionId, string $tab = 'benefits'): void
    {
        abort_unless($this->module === 'jabatan', 404);
        $this->authorizeModule('view_any');
        MasterEmployeePosition::query()->findOrFail($positionId);

        $this->positionCompId = $positionId;
        $this->positionCompTab = in_array($tab, ['benefits', 'cuts'], true) ? $tab : 'benefits';
        $this->resetBenefitForm();
        $this->resetCutForm();
        $this->resetValidation();
    }

    public function closePositionComp(): void
    {
        $this->positionCompId = null;
        $this->resetBenefitForm();
        $this->resetCutForm();
        $this->resetValidation();
    }

    public function setPositionCompTab(string $tab): void
    {
        if (in_array($tab, ['benefits', 'cuts'], true)) {
            $this->positionCompTab = $tab;
            $this->resetValidation();
        }
    }

    public function editPositionBenefit(int $id): void
    {
        abort_unless($this->module === 'jabatan' && $this->positionCompId !== null, 404);
        $this->authorizeModule('update');

        $row = MasterEmployeePositionBenefit::query()
            ->where('employee_position_id', $this->positionCompId)
            ->findOrFail($id);

        $this->editingBenefitId = $row->id;
        $this->benefitForm = [
            'benefit_id' => (string) $row->benefit_id,
            'amount' => (string) $row->amount,
            'desc' => (string) ($row->desc ?? ''),
            'is_active' => (bool) $row->is_active,
        ];
        $this->resetValidation();
    }

    public function cancelPositionBenefitEdit(): void
    {
        $this->resetBenefitForm();
        $this->resetValidation();
    }

    public function savePositionBenefit(): void
    {
        abort_unless($this->module === 'jabatan' && $this->positionCompId !== null, 404);
        $this->authorizeModule('update');

        $this->validate([
            'benefitForm.benefit_id' => ['required', 'integer', 'exists:master_employee_benefits,id'],
            'benefitForm.amount' => ['required', 'numeric', 'min:0'],
            'benefitForm.desc' => ['nullable', 'string', 'max:1000'],
            'benefitForm.is_active' => ['boolean'],
        ], [
            'benefitForm.benefit_id.required' => 'Jenis tunjangan wajib dipilih.',
            'benefitForm.amount.required' => 'Nominal tunjangan wajib diisi.',
        ]);

        $payload = [
            'employee_position_id' => $this->positionCompId,
            'benefit_id' => (int) $this->benefitForm['benefit_id'],
            'amount' => (float) $this->benefitForm['amount'],
            'desc' => trim((string) ($this->benefitForm['desc'] ?? '')) ?: null,
            'is_active' => (bool) ($this->benefitForm['is_active'] ?? true),
        ];

        if ($this->editingBenefitId !== null) {
            MasterEmployeePositionBenefit::query()
                ->where('employee_position_id', $this->positionCompId)
                ->findOrFail($this->editingBenefitId)
                ->update($payload);
            session()->flash('success', 'Tunjangan jabatan berhasil diperbarui.');
        } else {
            $payload['users_id'] = Auth::id();
            MasterEmployeePositionBenefit::create($payload);
            session()->flash('success', 'Tunjangan jabatan berhasil ditambahkan.');
        }

        $this->resetBenefitForm();
        $this->invalidateCaches();
    }

    public function deletePositionBenefit(int $id): void
    {
        abort_unless($this->module === 'jabatan' && $this->positionCompId !== null, 404);
        $this->authorizeModule('update');

        MasterEmployeePositionBenefit::query()
            ->where('employee_position_id', $this->positionCompId)
            ->findOrFail($id)
            ->delete();

        $this->invalidateCaches();
        session()->flash('success', 'Tunjangan jabatan berhasil dihapus.');
    }

    public function editPositionCut(int $id): void
    {
        abort_unless($this->module === 'jabatan' && $this->positionCompId !== null, 404);
        $this->authorizeModule('update');

        $row = MasterEmployeePositionSalaryCut::query()
            ->where('employee_position_id', $this->positionCompId)
            ->findOrFail($id);

        $this->editingCutId = $row->id;
        $this->cutForm = [
            'salary_cuts_id' => (string) $row->salary_cuts_id,
            'amount' => (string) $row->amount,
            'desc' => (string) ($row->desc ?? ''),
            'is_active' => (bool) $row->is_active,
        ];
        $this->resetValidation();
    }

    public function cancelPositionCutEdit(): void
    {
        $this->resetCutForm();
        $this->resetValidation();
    }

    public function savePositionCut(): void
    {
        abort_unless($this->module === 'jabatan' && $this->positionCompId !== null, 404);
        $this->authorizeModule('update');

        $this->validate([
            'cutForm.salary_cuts_id' => ['required', 'integer', 'exists:master_employee_salary_cuts,id'],
            'cutForm.amount' => ['required', 'numeric', 'min:0'],
            'cutForm.desc' => ['nullable', 'string', 'max:1000'],
            'cutForm.is_active' => ['boolean'],
        ], [
            'cutForm.salary_cuts_id.required' => 'Jenis potongan wajib dipilih.',
            'cutForm.amount.required' => 'Nominal potongan wajib diisi.',
        ]);

        $payload = [
            'employee_position_id' => $this->positionCompId,
            'salary_cuts_id' => (int) $this->cutForm['salary_cuts_id'],
            'amount' => (float) $this->cutForm['amount'],
            'desc' => trim((string) ($this->cutForm['desc'] ?? '')) ?: null,
            'is_active' => (bool) ($this->cutForm['is_active'] ?? true),
        ];

        if ($this->editingCutId !== null) {
            MasterEmployeePositionSalaryCut::query()
                ->where('employee_position_id', $this->positionCompId)
                ->findOrFail($this->editingCutId)
                ->update($payload);
            session()->flash('success', 'Potongan jabatan berhasil diperbarui.');
        } else {
            $payload['users_id'] = Auth::id();
            MasterEmployeePositionSalaryCut::create($payload);
            session()->flash('success', 'Potongan jabatan berhasil ditambahkan.');
        }

        $this->resetCutForm();
        $this->invalidateCaches();
    }

    public function deletePositionCut(int $id): void
    {
        abort_unless($this->module === 'jabatan' && $this->positionCompId !== null, 404);
        $this->authorizeModule('update');

        MasterEmployeePositionSalaryCut::query()
            ->where('employee_position_id', $this->positionCompId)
            ->findOrFail($id)
            ->delete();

        $this->invalidateCaches();
        session()->flash('success', 'Potongan jabatan berhasil dihapus.');
    }

    private function resetBenefitForm(): void
    {
        $this->editingBenefitId = null;
        $this->benefitForm = [
            'benefit_id' => '',
            'amount' => '',
            'desc' => '',
            'is_active' => true,
        ];
    }

    private function resetCutForm(): void
    {
        $this->editingCutId = null;
        $this->cutForm = [
            'salary_cuts_id' => '',
            'amount' => '',
            'desc' => '',
            'is_active' => true,
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function sortableColumns(): array
    {
        $meta = MasterDataRegistry::get($this->module);
        if (! $meta) {
            return [];
        }

        $modelClass = $meta['model'];
        $table = (new $modelClass)->getTable();
        $dbColumns = Cache::remember("schema_columns:{$table}", now()->addHour(), static fn (): array => Schema::getColumnListing($table));

        return collect($meta['columns'] ?? [])
            ->pluck('field')
            ->filter(static fn ($field): bool => is_string($field) && ! str_contains($field, '.') && in_array($field, $dbColumns, true))
            ->values()
            ->all();
    }

    public function render(): View
    {
        $this->authorizeModule('view_any');
        $meta = $this->meta();
        $supportsSoftDeletes = $this->usesSoftDeletes($meta['model']);

        $resolvedFilters = [];
        foreach ($meta['filters'] ?? [] as $filter) {
            $options = is_callable($filter['options'] ?? null)
                ? ($filter['options'])()
                : ($filter['options'] ?? []);
            $resolvedFilters[] = array_merge($filter, ['resolved_options' => $options]);
        }

        $positionComp = null;
        $positionBenefits = collect();
        $positionCuts = collect();
        $benefitOptions = [];
        $cutOptions = [];

        if ($this->module === 'jabatan' && $this->positionCompId !== null) {
            $positionComp = MasterEmployeePosition::query()->find($this->positionCompId);
            if ($positionComp) {
                $positionBenefits = $positionComp->benefits()->with('benefit:id,name')->latest()->get();
                $positionCuts = $positionComp->salaryCuts()->with('salaryCut:id,name')->latest()->get();
                $benefitOptions = MasterEmployeeBenefit::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
                $cutOptions = MasterEmployeeSalaryCut::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
            }
        }

        return view('livewire.panel.master-data.index', [
            'meta' => $meta,
            'resolvedFilters' => $resolvedFilters,
            'supportsSoftDeletes' => $supportsSoftDeletes,
            'positionComp' => $positionComp,
            'positionBenefits' => $positionBenefits,
            'positionCuts' => $positionCuts,
            'benefitOptions' => $benefitOptions,
            'cutOptions' => $cutOptions,
            'items' => $this->listQuery()
                ->when(
                    $this->resolveSortField(),
                    fn (Builder $q, string $field) => $q->orderBy($field, $this->normalizedSortDirection()),
                    fn (Builder $q) => $q->orderBy($meta['order'] ?? 'name')
                )
                ->paginate($this->perPageCount()),
            'sortableColumns' => $this->sortableColumns(),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'viewing' => $this->viewingId !== null ? $this->findRecord($this->viewingId, withTrashed: true) : null,
            'canCreate' => $this->hasModulePermission('create'),
            'canUpdate' => $this->hasModulePermission('update'),
            'canDelete' => $this->hasModulePermission('delete'),
        ]);
    }

    private function invalidateCaches(): void
    {
        AppCache::forgetImportLookups();
        AppCache::forgetSalaryLookup();
        AppCache::forgetEmployeeStats();
    }

    private function usesSoftDeletes(string $modelClass): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);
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

    private function baseQuery(bool $withTrashed = false): Builder
    {
        /** @var class-string<Model> $model */
        $model = $this->meta()['model'];

        $query = $model::query()
            ->when($this->meta()['constraints'] ?? [], fn (Builder $query, array $conditions) => $query->where($conditions));

        if ($withTrashed && $this->usesSoftDeletes($model)) {
            $query->withTrashed();
        }

        return $query;
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();
        $supportsSoftDeletes = $this->usesSoftDeletes($meta['model']);

        $query = $this->baseQuery();

        if ($this->module === 'jabatan') {
            $query->withCount(['employees', 'benefits', 'salaryCuts']);
        }

        if ($supportsSoftDeletes) {
            if ($this->trashed === 'with') {
                $query->withTrashed();
            } elseif ($this->trashed === 'only') {
                $query->onlyTrashed();
            }
        }

        $query->when($this->search !== '', function (Builder $query) use ($meta): void {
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

        foreach ($meta['filters'] ?? [] as $filter) {
            $field = $filter['field'];
            $value = $this->filters[$field] ?? '';

            if ($value !== '' && $value !== null) {
                $query->where($field, $value);
            }
        }

        return $query;
    }

    private function findRecord(int $id, bool $withTrashed = false): Model
    {
        $record = $this->baseQuery($withTrashed)->find($id);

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
