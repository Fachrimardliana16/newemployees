<?php

namespace App\Livewire\Panel\AdminCrud;

use App\Support\AdminCrudRegistry;
use App\Support\AppCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Konfigurasi Admin')]
class Index extends Component
{
    use HasPerPage;
    use WithPagination;

    public string $module = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<string, string> */
    public array $filters = [];

    /** @var array<int, string> */
    public array $selectedIds = [];

    public string $selectionMessage = '';

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?int $viewingId = null;

    public function mount(string $module): void
    {
        $this->module = $module;
        $meta = $this->meta();
        $this->authorizeModule('view_any', $meta);

        foreach ($meta['filters'] ?? [] as $filter) {
            $this->filters[$filter['field']] = '';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search');
        foreach ($this->meta()['filters'] ?? [] as $filter) {
            $this->filters[$filter['field']] = '';
        }
        $this->resetPage();
    }

    public function selectAllVisible(): void
    {
        $meta = $this->meta();
        $ids = $this->listQuery()
            ->orderBy($meta['order'] ?? 'id')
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
        $meta = $this->meta();
        abort_unless($meta['allow_delete'] ?? true, 403);
        $this->authorizeModule('delete', $meta);

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedIds), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];
        $records = $model::query()->whereIn('id', $ids)->get();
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

        AppCache::forgetSalaryLookup();
        AppCache::forgetImportLookups();
        $this->selectedIds = [];
        $this->selectionMessage = "{$deleted} data dihapus".($skipped > 0 ? ", {$skipped} dilewati karena masih dipakai data lain." : '.');
        $this->resetPage();
    }

    public function isFieldVisible(array $field): bool
    {
        $rule = $field['show_when'] ?? null;

        if (! is_array($rule) || empty($rule['field'])) {
            return true;
        }

        $actual = (string) ($this->form[$rule['field']] ?? '');

        if (isset($rule['in']) && is_array($rule['in'])) {
            return in_array($actual, array_map('strval', $rule['in']), true);
        }

        if (isset($rule['not_in']) && is_array($rule['not_in'])) {
            return ! in_array($actual, array_map('strval', $rule['not_in']), true);
        }

        return true;
    }

    public function openCreate(): void
    {
        $meta = $this->meta();
        abort_unless($meta['allow_create'] ?? true, 403);
        $this->authorizeModule('create', $meta);

        $this->editingId = null;
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $this->form[$field['name']] = match ($field['type']) {
                'toggle' => (bool) ($field['default'] ?? true),
                'checkbox' => [],
                default => $field['default'] ?? '',
            };
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openView(int $id): void
    {
        $this->authorizeModule('view_any', $this->meta());
        $this->findRecord($id);
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeModule('update', $this->meta());
        $record = $this->findRecord($id);
        $this->editingId = $id;
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $value = $record->getAttribute($field['name']);

            if ($field['type'] === 'time' && $value) {
                $value = substr((string) $value, 0, 5);
            }

            if ($field['type'] === 'checkbox') {
                $value = is_array($value) ? array_values($value) : [];
            }

            $this->form[$field['name']] = $value;
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $meta = $this->meta();
        abort_if($this->editingId === null && ! ($meta['allow_create'] ?? true), 403);
        $this->authorizeModule($this->editingId === null ? 'create' : 'update', $meta);
        $rules = [];
        $attributes = [];
        $modelClass = $meta['model'];
        $table = (new $modelClass)->getTable();

        foreach ($meta['fields'] as $field) {
            if (! $this->isFieldVisible($field)) {
                continue;
            }

            $fieldRules = is_array($field['rules'])
                ? $field['rules']
                : explode('|', $field['rules']);

            if (! empty($field['unique'])) {
                $fieldRules[] = $this->editingId === null
                    ? 'unique:'.$table.','.$field['name']
                    : 'unique:'.$table.','.$field['name'].','.$this->editingId.',id';
            }

            $rules['form.'.$field['name']] = $fieldRules;
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $this->validate($rules, [], $attributes);

        $this->validateBusinessRules($meta);

        $values = [];

        foreach ($meta['fields'] as $field) {
            if (! $this->isFieldVisible($field)) {
                $values[$field['name']] = $field['type'] === 'number' ? 0 : null;

                continue;
            }

            $value = $this->form[$field['name']] ?? null;

            if ($field['type'] === 'checkbox') {
                $value = is_array($value) ? array_values($value) : [];
            } elseif ($value === '') {
                $value = null;
            }

            $values[$field['name']] = $value;
        }

        if ($this->module === 'formula-payroll' && ($values['applies_to'] ?? null) === 'all') {
            $values['applies_to_value'] = null;
        }

        if ($this->module === 'jadwal-kehadiran' && $this->editingId !== null) {
            $values['day'] = $this->findRecord($this->editingId)->getAttribute('day');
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

            $model::create($values);
            $message = $meta['label'].' berhasil ditambahkan.';
        }

        $this->closeForm();
        $this->resetPage();
        AppCache::forgetSalaryLookup();
        AppCache::forgetImportLookups();
        session()->flash('success', $message);
    }

    public function closeForm(): void
    {
        $this->reset(['showForm', 'editingId', 'form']);
        $this->resetValidation();
    }

    public function confirmDelete(int $id): void
    {
        $meta = $this->meta();
        abort_unless($meta['allow_delete'] ?? true, 403);
        $this->authorizeModule('delete', $meta);
        $this->findRecord($id);
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        abort_unless($this->deletingId !== null, 404);

        $meta = $this->meta();
        abort_unless($meta['allow_delete'] ?? true, 403);
        $this->authorizeModule('delete', $meta);

        $record = $this->findRecord($this->deletingId);
        $label = $this->meta()['label'];

        try {
            $record->delete();
            AppCache::forgetSalaryLookup();
            AppCache::forgetImportLookups();
            session()->flash('success', $label.' berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', $label.' tidak bisa dihapus karena masih dipakai data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function render(): View
    {
        $meta = $this->meta();

        $resolvedFilters = [];
        foreach ($meta['filters'] ?? [] as $filter) {
            $options = is_callable($filter['options'] ?? null)
                ? ($filter['options'])()
                : ($filter['options'] ?? []);
            $resolvedFilters[] = array_merge($filter, ['resolved_options' => $options]);
        }

        return view('livewire.panel.admin-crud.index', [
            'meta' => $meta,
            'resolvedFilters' => $resolvedFilters,
            'items' => $this->listQuery()
                ->orderBy($meta['order'] ?? 'id')
                ->paginate($this->perPageCount()),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'viewing' => $this->viewingId !== null ? $this->findRecord($this->viewingId) : null,
            'canCreate' => ($meta['allow_create'] ?? true)
                && (Auth::user()->hasRole('superadmin') || Auth::user()->hasPermissionTo('create_'.$meta['permission'])),
            'canUpdate' => Auth::user()->hasRole('superadmin') || Auth::user()->hasPermissionTo('update_'.$meta['permission']),
            'canDelete' => ($meta['allow_delete'] ?? true)
                && (Auth::user()->hasRole('superadmin') || Auth::user()->hasPermissionTo('delete_'.$meta['permission'])),
        ]);
    }

    private function authorizeModule(string $ability, array $meta): void
    {
        $user = Auth::user();
        abort_unless($user, 403);

        if ($user->hasRole('superadmin')) {
            return;
        }

        abort_unless(
            $user->hasPermissionTo($ability.'_'.$meta['permission']),
            403,
            'Anda tidak memiliki akses untuk aksi ini.'
        );
    }

    private function validateBusinessRules(array $meta): void
    {
        if ($this->module === 'jadwal-kehadiran') {
            $start = (string) ($this->form['check_in_start'] ?? '');
            $end = (string) ($this->form['check_in_end'] ?? '');
            $outStart = (string) ($this->form['check_out_start'] ?? '');
            $outEnd = (string) ($this->form['check_out_end'] ?? '');
            $late = (string) ($this->form['late_threshold'] ?? '');

            if ($start !== '' && $end !== '' && $start >= $end) {
                throw ValidationException::withMessages(['form.check_in_end' => 'Jam selesai check-in harus setelah jam mulai.']);
            }

            if ($outStart !== '' && $outEnd !== '' && $outStart >= $outEnd) {
                throw ValidationException::withMessages(['form.check_out_end' => 'Jam selesai check-out harus setelah jam mulai.']);
            }

            if ($late !== '' && $start !== '' && $end !== '' && ($late < $start || $late > $end)) {
                throw ValidationException::withMessages(['form.late_threshold' => 'Batas telat harus berada di antara jam check-in.']);
            }
        }

        if ($this->module === 'formula-payroll') {
            $appliesTo = $this->form['applies_to'] ?? null;
            $value = $this->form['applies_to_value'] ?? null;

            if ($appliesTo !== 'all' && $appliesTo !== null && (string) $value === '') {
                throw ValidationException::withMessages(['form.applies_to_value' => 'Nilai spesifik wajib diisi untuk cakupan ini.']);
            }

            $codes = $this->form['formula_components'] ?? [];
            if (! is_array($codes)) {
                throw ValidationException::withMessages(['form.formula_components' => 'Komponen formula tidak valid.']);
            }

            $validCodes = \App\Models\PayrollComponent::query()->whereIn('component_code', $codes)->pluck('component_code')->all();
            if (array_diff($codes, array_merge($validCodes, ['ROUNDING'])) !== []) {
                throw ValidationException::withMessages(['form.formula_components' => 'Terdapat komponen payroll yang tidak valid.']);
            }
        }

        if ($this->module === 'komponen-payroll') {
            $method = $this->form['calculation_method'] ?? null;
            $amount = $this->form['default_amount'] ?? null;

            if ($method !== 'formula' && ($amount === null || $amount === '' || ! is_numeric($amount))) {
                throw ValidationException::withMessages(['form.default_amount' => 'Jumlah default wajib diisi.']);
            }

            if ($method === 'percentage' && ((float) $amount < 0 || (float) $amount > 100)) {
                throw ValidationException::withMessages(['form.default_amount' => 'Persentase komponen harus antara 0 dan 100.']);
            }

            if ($method === 'formula' && trim((string) ($this->form['formula'] ?? '')) === '') {
                throw ValidationException::withMessages(['form.formula' => 'Formula kustom wajib diisi.']);
            }
        }
    }

    private function meta(): array
    {
        $meta = AdminCrudRegistry::get($this->module);

        abort_unless($meta, 404);

        return $meta;
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $query = $model::query()
            ->when($this->search !== '', function (Builder $query) use ($meta): void {
                $term = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($meta, $term): void {
                    foreach ($meta['search'] ?? [] as $field) {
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
            });

        foreach ($meta['filters'] ?? [] as $filter) {
            $field = $filter['field'];
            $value = $this->filters[$field] ?? '';

            if ($value !== '' && $value !== null) {
                $query->where($field, $value);
            }
        }

        return $query;
    }

    private function findRecord(int $id): Model
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $record = $model::query()->find($id);

        abort_unless($record, 404);

        return $record;
    }
}
