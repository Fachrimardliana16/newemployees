<?php

namespace App\Livewire\Panel\PersonalData;

use App\Models\Employee;
use App\Models\EmployeeRetirement;
use App\Services\NotificationService;
use App\Support\EmployeeResolver;
use App\Support\PanelFiles;
use App\Support\PersonalDataRegistry;
use App\Support\UploadLimiter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Satu komponen untuk modul data pribadi pegawai: laporan harian,
 * data keluarga, pelatihan, dan pensiun/resign.
 */
#[Layout('layouts.panel')]
#[Title('Data Pribadi')]
class Index extends Component
{
    use WithFileUploads;
    use HasPerPage;
    use WithPagination;

    public string $module = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<string, mixed> */
    public array $uploads = [];

    /** @var array<string, string|null> */
    public array $existing = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?int $viewingId = null;

    public function mount(string $module): void
    {
        $this->module = $module;
        $this->meta();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search');
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->requireEmployee();

        $this->editingId = null;
        $this->uploads = [];
        $this->existing = [];
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $this->form[$field['name']] = $field['default'] ?? ($field['type'] === 'toggle' ? false : '');
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->requireEmployee();

        $record = $this->findRecord($id);
        $this->guardLockedRecord($record);

        $this->editingId = $id;
        $this->uploads = [];
        $this->existing = [];
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $value = $record->getAttribute($field['name']);

            if ($field['type'] === 'file') {
                $this->existing[$field['name']] = $value ?: null;
                $this->form[$field['name']] = null;

                continue;
            }

            if ($field['type'] === 'date' && $value) {
                $value = $value instanceof \DateTimeInterface
                    ? $value->format('Y-m-d')
                    : (string) $value;
            }

            $this->form[$field['name']] = $value;
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $employee = $this->requireEmployee();

        $meta = $this->meta();

        if ($this->uploads !== [] && ! UploadLimiter::allow('personal-data-files')) {
            $this->addError('uploads', 'Terlalu banyak upload file. Coba lagi nanti.');

            return;
        }

        $rules = [];
        $attributes = [];
        $fileFields = [];

        foreach ($meta['fields'] as $field) {
            if ($field['type'] === 'file') {
                $fileFields[$field['name']] = $field;
                $required = $field['required'] && $this->editingId === null;

                $rules['uploads.'.$field['name']] = [
                    $required ? 'required' : 'nullable',
                    'file',
                    'mimes:'.$field['mimes'],
                    'max:10240',
                ];
                $attributes['uploads.'.$field['name']] = mb_strtolower($field['label']);

                continue;
            }

            $rules['form.'.$field['name']] = $field['rules'];
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $this->validate($rules, [], $attributes);

        if ($this->editingId === null && $this->module === 'pensiun') {
            $alreadyPending = EmployeeRetirement::query()
                ->where('employee_id', $employee->id)
                ->where('approval_status', 'pending')
                ->exists();

            if ($alreadyPending) {
                $this->addError('form.retirement_date', 'Anda masih memiliki pengajuan pensiun/resign yang menunggu persetujuan.');

                return;
            }
        }

        $values = [];

        foreach ($meta['fields'] as $field) {
            if ($field['type'] === 'file') {
                if (! empty($this->uploads[$field['name']])) {
                    $values[$field['name']] = PanelFiles::storeOptimized($this->uploads[$field['name']], $field['directory'], 'local', 1600, 80);
                }

                continue;
            }

            $raw = $this->form[$field['name']] ?? null;
            $values[$field['name']] = ($field['type'] !== 'toggle' && $raw === '') ? null : $raw;
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $oldFiles = [];
        $editingRecord = $this->editingId !== null ? $this->findRecord($this->editingId) : null;

        if ($editingRecord) {
            foreach (array_keys($fileFields) as $fileField) {
                $oldFiles[$fileField] = $editingRecord->getAttribute($fileField);
            }
        }

        if ($editingRecord) {
            $editingRecord->update($values);
            $message = $meta['label'].' berhasil diperbarui.';

            foreach (array_keys($fileFields) as $fileField) {
                $newPath = $values[$fileField] ?? null;
                $oldPath = $oldFiles[$fileField] ?? null;

                if ($newPath && $oldPath && $newPath !== $oldPath) {
                    PanelFiles::delete($oldPath);
                }
            }
        } else {
            $values[$meta['owner_column']] = $employee->id;
            $values['users_id'] = Auth::id();

            $model::create($values);
            $message = $meta['label'].' berhasil disimpan.';

            if ($this->module === 'pensiun') {
                app(NotificationService::class)->sendToStaff(
                    'kepegawaian',
                    'Pengajuan pensiun/resign baru',
                    $employee->name.' mengajukan pengunduran diri.',
                    route('panel.employee.staff.index', ['module' => 'pensiun']),
                    Auth::id(),
                    'user-minus',
                );
            }
        }

        $this->closeForm();
        $this->resetPage();
        session()->flash('success', $message);
    }

    public function closeForm(): void
    {
        $this->reset(['showForm', 'editingId', 'form', 'uploads', 'existing']);
        $this->resetValidation();
    }

    public function openView(int $id): void
    {
        $this->requireEmployee();
        $this->findRecord($id);
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function confirmDelete(int $id): void
    {
        $this->requireEmployee();

        $record = $this->findRecord($id);
        $this->guardLockedRecord($record);
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        $this->requireEmployee();

        abort_unless($this->deletingId !== null, 404);

        $record = $this->findRecord($this->deletingId);
        $this->guardLockedRecord($record);
        $label = $this->meta()['label'];

        try {
            $record->delete();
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

        return view('livewire.panel.personal-data.index', [
            'meta' => $meta,
            'employee' => $this->employee(),
            'items' => $this->listQuery()
                ->orderBy($meta['order'], $meta['order_direction'] ?? 'asc')
                ->paginate($this->perPageCount()),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'viewing' => $this->viewingId !== null ? $this->findRecord($this->viewingId) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $meta = PersonalDataRegistry::get($this->module);

        abort_unless($meta, 404);

        return $meta;
    }

    private function employee(): ?Employee
    {
        return EmployeeResolver::for(Auth::user());
    }

    private function requireEmployee(): Employee
    {
        $employee = $this->employee();

        abort_unless($employee, 403);

        return $employee;
    }

    private function baseQuery(): Builder
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $query = $model::query();
        $employee = $this->employee();

        if (! $employee) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($meta['owner_column'], $employee->id);
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();

        return $this->baseQuery()
            ->when($this->search !== '', function (Builder $query) use ($meta): void {
                $term = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($meta, $term): void {
                    foreach ($meta['search'] ?? ['name'] as $field) {
                        $query->orWhere($field, 'like', $term);
                    }
                });
            });
    }

    private function guardLockedRecord(Model $record): void
    {
        if ($this->module === 'pensiun' && in_array($record->getAttribute('approval_status'), ['approved', 'rejected'], true)) {
            abort(403, 'Pengajuan yang sudah diproses tidak dapat diubah atau dihapus.');
        }
    }

    private function findRecord(int $id): Model
    {
        $record = $this->baseQuery()->find($id);

        abort_unless($record, 404);

        return $record;
    }
}
