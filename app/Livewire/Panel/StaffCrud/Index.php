<?php

namespace App\Livewire\Panel\StaffCrud;

use App\Models\Employee;
use App\Services\EmployeeCareerService;
use App\Services\NotificationService;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use App\Support\StaffCrudRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * CRUD staf untuk payroll dan operasional kepegawaian. Modul dan field
 * diambil dari StaffCrudRegistry.
 */
#[Layout('layouts.panel')]
#[Title('Kepegawaian')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    /** @var array<string, string> */
    private const MODULE_PERMISSIONS = [
        'gaji' => 'employee_salary',
        'payroll' => 'employee_payroll',
        'tunjangan' => 'employee_benefit',
        'pinjaman' => 'employee_salary_cut',
        'kontrak' => 'employee_agreement',
        'pengangkatan' => 'employee_appointment',
        'mutasi' => 'employee_mutation',
        'kgb' => 'employee_periodic_salary_increase',
        'kenaikan-golongan' => 'employee_promotion',
        'promosi-demosi' => 'employee_career_movement',
        'data-keluarga' => 'employee_family',
        'pelatihan' => 'employee_training',
        'laporan-harian' => 'employee_daily_report',
        'pensiun' => 'employee_retirement',
        'mesin-absensi' => 'attendance_machine',
        'jadwal-khusus' => 'attendance_special_schedule',
        'penilaian-kinerja' => 'performance_appraisal',
        'dokumen-pegawai' => 'employee_document',
        'interview' => 'interview_process',
        'arsip-lamaran' => 'job_application_archive',
        'lamaran-kerja' => 'job_application',
    ];

    /** @var array<int, string> */
    private const APPLY_MODULES = [
        'pengangkatan',
        'mutasi',
        'kgb',
        'kenaikan-golongan',
        'promosi-demosi',
        'pensiun',
    ];

    /** @var array<int, string> */
    private const READ_ONLY_MODULES = ['payroll'];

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

    public function resetFilters(): void
    {
        $this->reset('search');
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeModule('create');
        $this->abortIfReadOnly();

        $this->editingId = null;
        $this->uploads = [];
        $this->existing = [];
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $this->form[$field['name']] = match ($field['type']) {
                'toggle' => (bool) ($field['default'] ?? true),
                default => $field['default'] ?? '',
            };
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeModule('update');
        $this->abortIfReadOnly();

        $record = $this->findRecord($id);
        $this->abortIfApplied($record);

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
                $value = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value;
            }

            $this->form[$field['name']] = $value;
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeModule($this->editingId !== null ? 'update' : 'create');
        $this->abortIfReadOnly();

        $meta = $this->meta();
        $rules = [];
        $attributes = [];

        foreach ($meta['fields'] as $field) {
            if ($field['type'] === 'file') {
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

        if (
            $this->module === 'interview'
            && ($this->form['status'] ?? null) === 'completed'
            && in_array($this->form['result'] ?? 'pending', ['pending', ''], true)
        ) {
            $this->addError('form.result', 'Hasil interview wajib diisi sebelum status diselesaikan.');

            return;
        }

        if (
            $this->module === 'interview'
            && in_array($this->form['result'] ?? 'pending', ['passed', 'failed'], true)
            && ($this->form['status'] ?? null) !== 'completed'
        ) {
            $this->addError('form.status', 'Ubah status interview menjadi Selesai setelah mengisi hasil.');

            return;
        }

        $values = [];

        foreach ($meta['fields'] as $field) {
            if ($field['type'] === 'file') {
                if (! empty($this->uploads[$field['name']])) {
                    $values[$field['name']] = $this->uploads[$field['name']]->store($field['directory'], 'local');
                }

                continue;
            }

            $value = $this->form[$field['name']] ?? null;
            $values[$field['name']] = $value === '' ? null : $value;
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];
        $record = null;

        if ($this->editingId !== null) {
            $record = $this->findRecord($this->editingId);
            $this->abortIfApplied($record);
            $oldFiles = $this->filePathsFor($record, $meta);

            $record->update($values);

            foreach ($oldFiles as $field => $path) {
                if (! empty($this->uploads[$field]) && $path) {
                    PanelFiles::delete($path);
                }
            }

            $message = $meta['label'].' berhasil diperbarui.';
        } else {
            if (! empty($meta['track_user'])) {
                $values['users_id'] = Auth::id();
            }

            if ($this->module === 'pensiun') {
                $values['approval_status'] = $values['approval_status'] ?? 'pending';
                $values['is_applied'] = false;
            }

            $record = $model::create($values);
            $message = $meta['label'].' berhasil ditambahkan.';

            $this->notifyStaffCreation($values);
        }

        if ($record && $this->module === 'interview') {
            $this->syncInterviewOutcome($record);
        }

        $this->closeForm();
        $this->resetPage();
        session()->flash('success', $message);
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, string|null>
     */
    private function filePathsFor(Model $record, array $meta): array
    {
        $paths = [];

        foreach ($meta['fields'] as $field) {
            if ($field['type'] === 'file') {
                $paths[$field['name']] = $record->getAttribute($field['name']);
            }
        }

        return $paths;
    }

    private function syncInterviewOutcome(Model $record): void
    {
        if (
            $record->status !== 'completed'
            || ! in_array($record->result, ['passed', 'failed'], true)
            || ! $record->jobApplication
            || $record->jobApplication->archive()->exists()
        ) {
            return;
        }

        $record->jobApplication->update([
            'status' => 'interviewed',
            'interview_at' => $record->interview_date,
        ]);
    }

    public function closeForm(): void
    {
        $this->reset(['showForm', 'editingId', 'form', 'uploads', 'existing']);
        $this->resetValidation();
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeModule('delete');
        $this->abortIfReadOnly();

        $record = $this->findRecord($id);
        $this->abortIfApplied($record);
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        $this->authorizeModule('delete');
        $this->abortIfReadOnly();

        abort_unless($this->deletingId !== null, 404);

        $record = $this->findRecord($this->deletingId);
        $this->abortIfApplied($record);
        $meta = $this->meta();
        $label = $meta['label'];
        $files = $this->filePathsFor($record, $meta);

        try {
            $record->delete();

            foreach ($files as $path) {
                if ($path) {
                    PanelFiles::delete($path);
                }
            }

            session()->flash('success', $label.' berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', $label.' tidak bisa dihapus karena masih dipakai data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function apply(int $id): void
    {
        $this->authorizeModule('update');
        $this->abortIfReadOnly();

        abort_unless(in_array($this->module, self::APPLY_MODULES, true), 404);

        $record = $this->findRecord($id);

        if ((bool) $record->getAttribute('is_applied')) {
            session()->flash('error', 'Data ini sudah direalisasikan.');

            return;
        }

        try {
            app(EmployeeCareerService::class)->apply($this->module, $record);
            session()->flash('success', $this->meta()['label'].' berhasil direalisasikan.');
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('error', 'Realisasi gagal: '.$exception->getMessage());
        }

        $this->resetPage();
    }

    private function hasModulePermission(string $action): bool
    {
        $resource = self::MODULE_PERMISSIONS[$this->module] ?? null;

        return $resource !== null
            && PanelContext::allows(Auth::user(), "{$action}_{$resource}");
    }

    private function authorizeModule(string $action): void
    {
        abort_unless($this->hasModulePermission($action), 403);
    }

    private function abortIfReadOnly(): void
    {
        abort_if(in_array($this->module, self::READ_ONLY_MODULES, true), 403);
    }

    private function abortIfApplied(Model $record): void
    {
        if (
            in_array($this->module, self::APPLY_MODULES, true)
            && (bool) $record->getAttribute('is_applied')
        ) {
            abort(403, 'Data yang sudah direalisasikan tidak dapat diubah.');
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function notifyStaffCreation(array $values): void
    {
        $employee = Employee::query()->find($values['employee_id'] ?? null);

        if (! $employee) {
            return;
        }

        $service = app(NotificationService::class);

        if ($this->module === 'pensiun') {
            $service->sendToEmployee(
                $employee,
                'kepegawaian',
                'Data pensiun/resign dicatat',
                'HR mencatat pengajuan pengunduran diri Anda.',
                route('panel.user.personal.index', ['module' => 'pensiun']),
                'user-minus',
            );
        }

        if (in_array($this->module, ['gaji', 'payroll'], true)) {
            $service->sendToEmployee(
                $employee,
                'payroll',
                'Data payroll diperbarui',
                'Data gaji/payroll Anda telah diperbarui oleh HR.',
                route('panel.user.profile'),
                'banknotes',
            );
        }
    }

    public function render(): View
    {
        $this->authorizeModule('view_any');

        $meta = $this->meta();
        $readOnly = in_array($this->module, self::READ_ONLY_MODULES, true);

        return view('livewire.panel.staff-crud.index', [
            'meta' => $meta,
            'items' => $this->listQuery()
                ->orderBy($meta['order'] ?? 'id', $meta['order_direction'] ?? 'asc')
                ->paginate(15),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'canCreate' => ! $readOnly && $this->hasModulePermission('create'),
            'canUpdate' => ! $readOnly && $this->hasModulePermission('update'),
            'canDelete' => ! $readOnly && $this->hasModulePermission('delete'),
            'canApply' => ! $readOnly
                && in_array($this->module, self::APPLY_MODULES, true)
                && $this->hasModulePermission('update'),
            'readOnly' => $readOnly,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $meta = StaffCrudRegistry::get($this->module);

        abort_unless($meta, 404);

        return $meta;
    }

    private function baseQuery(): Builder
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        return $model::query();
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();

        return $this->baseQuery()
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
    }

    private function findRecord(int $id): Model
    {
        $record = $this->baseQuery()->find($id);

        abort_unless($record, 404);

        return $record;
    }
}
