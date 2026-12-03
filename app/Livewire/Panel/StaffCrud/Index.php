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

    #[Url]
    public ?int $edit = null;

    #[Url]
    public bool $create = false;

    #[Url(except: '')]
    public string $interviewTab = '';

    #[Url(except: '')]
    public string $interviewResultFilter = '';

    #[Url(except: '')]
    public string $appliedTab = '';

    public bool $showInterviewResult = false;
    public ?int $interviewResultId = null;
    public bool $showInterviewView = false;
    public ?int $viewInterviewId = null;
    /** @var array<string, mixed> */
    public array $interviewResultForm = [];

    /** @var array<int, int|string> */
    public array $selected = [];

    public function mount(string $module): void
    {
        $this->module = $module;
        $this->meta();
        $this->authorizeModule('view_any');

        if ($this->create) {
            $this->openCreate();
        } elseif ($this->edit !== null) {
            $this->openEdit($this->edit);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedInterviewTab(): void
    {
        $this->resetPage();
    }

    public function updatedInterviewResultFilter(): void
    {
        $this->resetPage();
    }

    public function updatedAppliedTab(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'interviewTab', 'interviewResultFilter', 'appliedTab');
        $this->resetPage();
    }

    public function updatedFormEmployeeId(mixed $value): void
    {
        $this->prefillEmployee((int) $value);
    }

    public function updatedFormEmployeesId(mixed $value): void
    {
        $this->prefillEmployee((int) $value);
    }

    public function updatedFormNewBasicSalaryId(mixed $value): void
    {
        if ($this->module !== 'kgb' || $value === '' || $value === null) {
            return;
        }

        $grade = \App\Models\MasterEmployeeGrade::query()->find($value);

        if ($grade && array_key_exists('total_basic_salary', $this->form)) {
            $this->form['total_basic_salary'] = $grade->basic_salary;
        }
    }

    private function prefillEmployee(int $employeeId): void
    {
        $employee = Employee::query()->find($employeeId);

        if (! $employee) {
            return;
        }

        $values = match ($this->module) {
            'mutasi', 'promosi-demosi' => [
                'old_department_id' => $employee->departments_id,
                'old_sub_department_id' => $employee->sub_department_id,
                'old_position_id' => $employee->employee_position_id,
            ],
            'kgb', 'kenaikan-golongan' => [
                'old_basic_salary_id' => $employee->basic_salary_id,
            ],
            'pengangkatan' => [
                'old_employment_status_id' => $employee->employment_status_id,
            ],
            'kontrak' => [
                'name' => $employee->name,
                'place_birth' => $employee->place_birth,
                'date_birth' => $employee->date_birth?->format('Y-m-d'),
                'gender' => $employee->gender,
                'marital_status' => $employee->marital_status,
                'address' => $employee->address,
                'phone_number' => $employee->phone_number,
                'email' => $employee->email,
                'employee_position_id' => $employee->employee_position_id,
                'employment_status_id' => $employee->employment_status_id,
                'basic_salary_id' => $employee->basic_salary_id,
                'employee_education_id' => $employee->employee_education_id,
                'departments_id' => $employee->departments_id,
                'sub_department_id' => $employee->sub_department_id,
            ],
            default => [],
        };

        foreach ($values as $key => $value) {
            if (array_key_exists($key, $this->form)) {
                $this->form[$key] = $value;
            }
        }

        if ($this->module === 'kontrak' && array_key_exists('agreement_date_start', $this->form) && blank($this->form['agreement_date_start'])) {
            $this->form['agreement_date_start'] = now()->toDateString();
        }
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
        $wasApplied = false;

        if ($this->editingId !== null) {
            $record = $this->findRecord($this->editingId);
            $this->abortIfApplied($record);
            $wasApplied = (bool) $record->is_applied;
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
                $values['is_applied'] = (bool) ($values['is_applied'] ?? false);
            }

            $record = $model::create($values);
            $message = $meta['label'].' berhasil ditambahkan.';

            $this->notifyStaffCreation($values);
        }

        if ($record && $this->module === 'interview') {
            $this->syncInterviewSchedule($record);
            $this->syncInterviewOutcome($record);
        }

        $applyError = null;

        if (
            $record
            && in_array($this->module, self::APPLY_MODULES, true)
            && ! $wasApplied
            && (bool) $record->is_applied
        ) {
            try {
                app(EmployeeCareerService::class)->apply($this->module, $record);
                $message = $meta['label'].' berhasil direalisasikan.';
            } catch (\Throwable $exception) {
                report($exception);
                $record->update(['is_applied' => false]);
                $applyError = 'Realisasi gagal: '.$exception->getMessage();
            }
        }

        $this->forgetStatsCache();
        $this->closeForm();
        $this->resetPage();

        if ($applyError !== null) {
            session()->flash('error', $applyError);

            return;
        }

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

    private function syncInterviewSchedule(Model $record): void
    {
        if (
            $record->status !== 'scheduled'
            || ! $record->jobApplication
            || $record->jobApplication->archive()->exists()
        ) {
            return;
        }

        $application = $record->jobApplication;

        if (in_array($application->status, ['accepted', 'rejected', 'archived'], true)) {
            return;
        }

        $status = in_array($application->status, ['submitted', 'reviewed'], true)
            ? 'interview_scheduled'
            : $application->status;

        $application->update([
            'status' => $status,
            'interview_schedule' => [
                'datetime' => trim(($record->interview_date?->format('Y-m-d') ?? '').' '.($record->interview_time ?? '')),
                'location' => $record->interview_location,
                'notes' => $record->notes,
                'interviewer_name' => $record->interviewer_name,
                'scheduled_by' => Auth::id(),
                'scheduled_at' => now()->toIso8601String(),
            ],
        ]);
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

        $application = $record->jobApplication;

        $application->update([
            'status' => 'interviewed',
            'interview_at' => $record->interview_date,
            'interview_results' => array_merge($application->interview_results ?? [], [
                'last_stage' => $record->interview_stage,
                'last_type' => $record->interview_type,
                'last_result' => $record->result,
                'last_score' => $record->score,
                'last_feedback' => $record->feedback,
                'updated_at' => now()->toIso8601String(),
            ]),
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
        $this->forgetStatsCache();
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
            $this->forgetStatsCache();
            session()->flash('success', $this->meta()['label'].' berhasil direalisasikan.');
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('error', 'Realisasi gagal: '.$exception->getMessage());
        }

        $this->resetPage();
    }

    public function openInterviewView(int $id): void
    {
        $this->authorizeModule('view_any');
        $this->viewInterviewId = $id;
        $this->showInterviewView = true;
    }

    public function closeInterviewView(): void
    {
        $this->reset(['showInterviewView', 'viewInterviewId']);
    }

    public function openInterviewResult(int $id): void
    {
        $this->authorizeModule('update');
        $this->abortIfReadOnly();

        $record = $this->findRecord($id);

        $this->interviewResultId = $id;
        $this->interviewResultForm = [
            'result' => in_array($record->result, ['passed', 'failed'], true) ? $record->result : 'passed',
            'score' => $record->score,
            'feedback' => $record->feedback,
        ];
        $this->resetValidation();
        $this->showInterviewResult = true;
    }

    public function saveInterviewResult(): void
    {
        $this->authorizeModule('update');
        $this->abortIfReadOnly();
        abort_unless($this->interviewResultId !== null, 404);

        $this->validate([
            'interviewResultForm.result' => ['required', 'in:passed,failed'],
            'interviewResultForm.score' => ['nullable', 'numeric'],
            'interviewResultForm.feedback' => ['nullable', 'string'],
        ]);

        $record = $this->findRecord($this->interviewResultId);
        $this->abortIfApplied($record);

        $record->update([
            'result' => $this->interviewResultForm['result'],
            'score' => $this->interviewResultForm['score'] !== '' ? $this->interviewResultForm['score'] : null,
            'feedback' => $this->interviewResultForm['feedback'] ?: null,
            'status' => 'completed',
        ]);

        $this->syncInterviewOutcome($record);
        $this->closeInterviewResult();
        session()->flash('success', 'Hasil interview berhasil diperbarui.');
    }

    public function closeInterviewResult(): void
    {
        $this->reset(['showInterviewResult', 'interviewResultId', 'interviewResultForm']);
        $this->resetValidation();
    }

    public function bulkDelete(): void
    {
        $this->authorizeModule('delete');
        $this->abortIfReadOnly();

        if ($this->selected === []) {
            return;
        }

        $model = $this->meta()['model'];
        $records = $model::query()->whereIn('id', $this->selected)->get();

        foreach ($records as $record) {
            $this->abortIfApplied($record);
            $record->delete();
        }

        $this->selected = [];
        $this->forgetStatsCache();
        session()->flash('success', 'Data terpilih berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function interviewViewFields(?Model $record): array
    {
        if (! $record) {
            return [];
        }

        return [
            'Pelamar' => $record->jobApplication?->name,
            'Tahap' => $record->interview_stage,
            'Jenis' => \App\Models\InterviewProcess::getInterviewTypeOptions()[$record->interview_type] ?? $record->interview_type,
            'Status' => \App\Models\InterviewProcess::getStatusOptions()[$record->status] ?? $record->status,
            'Tanggal' => $record->interview_date?->translatedFormat('d M Y'),
            'Jam' => $record->interview_time,
            'Lokasi' => $record->interview_location,
            'Pewawancara' => $record->interviewer_name ?: ($record->interviewer?->name ?? null),
            'Hasil' => \App\Models\InterviewProcess::getResultOptions()[$record->result] ?? $record->result,
            'Nilai' => $record->score,
            'Catatan Internal' => $record->notes,
            'Feedback' => $record->feedback,
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<int, array{label: string, value: int, hint: string, icon: string}>
     */
    private function moduleStats(array $meta): array
    {
        return \Illuminate\Support\Facades\Cache::remember(
            'staff_crud_stats_'.$this->module,
            now()->addMinutes(5),
            function () use ($meta): array {
                $model = $meta['model'];

                if ($this->module === 'kontrak') {
                    return [
                        ['label' => 'Total Kontrak', 'value' => $model::query()->count(), 'hint' => 'Semua kontrak', 'icon' => 'document'],
                        ['label' => 'Aktif', 'value' => $model::query()->where('is_active', true)->count(), 'hint' => 'Kontrak aktif', 'icon' => 'check'],
                        ['label' => 'Akan Berakhir', 'value' => $model::query()->where('is_active', true)->whereDate('agreement_date_end', '>=', now())->whereDate('agreement_date_end', '<=', now()->addDays(30))->count(), 'hint' => '≤ 30 hari', 'icon' => 'clock'],
                        ['label' => 'Kadaluarsa', 'value' => $model::query()->whereDate('agreement_date_end', '<', now())->count(), 'hint' => 'Sudah lewat', 'icon' => 'x'],
                    ];
                }

                if (collect($meta['columns'])->contains(fn (array $column): bool => ($column['field'] ?? '') === 'is_applied')) {
                    return [
                        ['label' => 'Usulan', 'value' => $model::query()->where('is_applied', false)->count(), 'hint' => 'Menunggu realisasi', 'icon' => 'document'],
                        ['label' => 'Selesai', 'value' => $model::query()->where('is_applied', true)->count(), 'hint' => 'Sudah direalisasikan', 'icon' => 'check'],
                    ];
                }

                return [];
            },
        );
    }

    private function forgetStatsCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('staff_crud_stats_'.$this->module);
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

        $interviewStats = [];

        if ($this->module === 'interview') {
            $model = $meta['model'];
            $interviewStats = [
                ['label' => 'Terjadwal', 'value' => $model::query()->where('status', 'scheduled')->count(), 'hint' => 'Interview akan datang', 'icon' => 'calendar'],
                ['label' => 'Selesai', 'value' => $model::query()->where('status', 'completed')->count(), 'hint' => 'Sudah dilaksanakan', 'icon' => 'check'],
                ['label' => 'Lulus', 'value' => $model::query()->where('result', 'passed')->count(), 'hint' => 'Lolos tahap', 'icon' => 'users'],
                ['label' => 'Tidak Lulus', 'value' => $model::query()->where('result', 'failed')->count(), 'hint' => 'Tidak lolos', 'icon' => 'x'],
            ];
        }

        $viewInterview = $this->viewInterviewId !== null ? $this->findRecord($this->viewInterviewId) : null;
        $moduleStats = $this->moduleStats($meta);
        $hasAppliedTab = collect($meta['columns'])->contains(fn (array $column): bool => ($column['field'] ?? '') === 'is_applied');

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
            'interviewStats' => $interviewStats,
            'viewInterview' => $viewInterview,
            'viewInterviewFields' => $this->interviewViewFields($viewInterview),
            'moduleStats' => $moduleStats,
            'hasAppliedTab' => $hasAppliedTab,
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

        $query = $model::query();
        $relations = $this->relationPaths($meta);

        if ($relations !== []) {
            $query->with($relations);
        }

        return $query;
    }

    /**
     * Eager-load every relation referenced by the list columns or search
     * fields. This removes the per-row N+1 queries on modules such as data
     * keluarga, dokumen pegawai, interview, and payroll.
     *
     * @param  array<string, mixed>  $meta
     * @return array<int, string>
     */
    private function relationPaths(array $meta): array
    {
        $fields = array_merge(
            array_map(fn (array $column): string => (string) ($column['field'] ?? ''), $meta['columns'] ?? []),
            $meta['search'] ?? [],
        );

        $relations = [];

        foreach ($fields as $field) {
            if (! str_contains($field, '.')) {
                continue;
            }

            $relations[] = substr($field, 0, (int) strrpos($field, '.'));
        }

        return array_values(array_unique($relations));
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();

        $query = $this->baseQuery();

        if ($this->module === 'interview') {
            $query
                ->when($this->interviewTab === 'scheduled', fn (Builder $query) => $query->where('status', 'scheduled'))
                ->when($this->interviewTab === 'passed', fn (Builder $query) => $query->where('result', 'passed'))
                ->when($this->interviewTab === 'failed', fn (Builder $query) => $query->where('result', 'failed'))
                ->when($this->interviewTab === 'pending', fn (Builder $query) => $query->where('result', 'pending'))
                ->when($this->interviewResultFilter !== '', fn (Builder $query) => $query->where('result', $this->interviewResultFilter));
        } elseif (collect($meta['columns'])->contains(fn (array $column): bool => ($column['field'] ?? '') === 'is_applied')) {
            $query
                ->when($this->appliedTab === 'pending', fn (Builder $query) => $query->where('is_applied', false))
                ->when($this->appliedTab === 'applied', fn (Builder $query) => $query->where('is_applied', true));
        }

        return $query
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
