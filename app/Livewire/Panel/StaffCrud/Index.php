<?php

namespace App\Livewire\Panel\StaffCrud;

use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineCommand;
use App\Models\AttendanceSpecialSchedule;
use App\Models\Employee;
use App\Models\EmployeeAgreement;
use App\Models\EmployeeFamily;
use App\Models\EmployeePayroll;
use App\Models\InterviewProcess;
use App\Models\MasterEmployeeAgreement;
use App\Models\MasterEmployeeBasicSalary;
use App\Models\MasterEmployeeStatusEmployment;
use App\Services\EmployeeCareerService;
use App\Services\NotificationService;
use App\Services\PayrollService;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use App\Support\StaffCrudRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\HasTableSort;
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
    use HasPerPage;
    use HasTableSort;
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
    private const READ_ONLY_MODULES = [];

    public string $module = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $appliedTab = '';

    /** @var array<string, string> */
    public array $filters = [];

    public string $trashed = '';

    /** @var array<int, string> */
    public array $selectedIds = [];

    public string $selectionMessage = '';

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<string, mixed> */
    public array $criteriaScores = [
        'kualitas_kerja' => '',
        'kuantitas_kerja' => '',
        'kedisiplinan' => '',
        'kerjasama' => '',
        'inisiatif' => '',
    ];

    // Realization modal
    public ?int $applyingId = null;

    public string $applySkNumber = '';

    public string $applyDate = '';

    public $applyDoc;

    // Reject modal (kenaikan-golongan, pensiun)
    public ?int $rejectingId = null;

    public string $rejectReason = '';

    // Contract renewal modal (kontrak)
    public ?int $renewingId = null;

    public string $renewStartDate = '';

    public int $renewDuration = 2;

    public string $renewNotes = '';

    public $renewDoc;

    // Report modals
    public bool $showScheduleReportModal = false;

    public int $reportYear = 0;

    public bool $showDailyReportModal = false;

    public string $dailyReportFrom = '';

    public string $dailyReportTo = '';

    public string $dailyReportEmployeeId = '';

    // Mass payroll modal (payroll)
    public bool $showMassPayrollModal = false;

    public string $massPayrollPeriod = '';

    // ADMS machine health filter & comms modal (mesin-absensi)
    public string $machineHealthFilter = '';

    public ?int $machineCommsId = null;

    // Holiday import modal (jadwal-khusus)
    public bool $showHolidayImportModal = false;

    public int $holidayYear = 0;

    public string $holidayEmployeeId = '';

    public bool $holidaySkipExisting = true;

    /** @var array<string, mixed> */
    public array $uploads = [];

    /** @var array<string, string|null> */
    public array $existing = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $viewingId = null;

    public ?int $deletingId = null;

    public ?int $interviewResultId = null;

    /** @var array<string, mixed> */
    public array $interviewResultForm = [
        'result' => 'passed',
        'score' => '',
        'feedback' => '',
    ];

    public function mount(string $module): void
    {
        $this->module = $module;
        $meta = $this->meta();
        $this->authorizeModule('view_any');
        $this->reportYear = (int) now()->year;
        $this->dailyReportFrom = now()->startOfMonth()->toDateString();
        $this->dailyReportTo = now()->toDateString();
        $this->massPayrollPeriod = now()->format('Y-m');
        $this->holidayYear = (int) now()->year;

        foreach ($meta['filters'] ?? [] as $filter) {
            $this->filters[$filter['field']] = '';
        }
    }

    public function setAppliedTab(string $tab): void
    {
        $this->appliedTab = in_array($tab, ['', 'proposal', 'realized'], true) ? $tab : '';
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedForm(mixed $value, string $key): void
    {
        if ($this->module === 'kontrak') {
            if ($key === 'employees_id' && filled($value)) {
                $emp = Employee::query()->find((int) $value);
                if ($emp) {
                    $this->form['name'] = (string) $emp->name;
                    $this->form['place_birth'] = (string) ($emp->place_birth ?? '');
                    $this->form['date_birth'] = $emp->date_birth ? $emp->date_birth->format('Y-m-d') : '';
                    $this->form['gender'] = (string) ($emp->gender ?? '');
                    $this->form['marital_status'] = (string) ($emp->marital_status ?? '');
                    $this->form['address'] = (string) ($emp->address ?? '');
                    $this->form['phone_number'] = (string) ($emp->phone_number ?? '');
                    $this->form['email'] = (string) ($emp->email ?? '');
                    $this->form['employee_position_id'] = (string) ($emp->employee_position_id ?? '');
                    $this->form['employment_status_id'] = (string) ($emp->employment_status_id ?? '');
                    $this->form['basic_salary_id'] = (string) ($emp->basic_salary_id ?? '');
                    $this->form['non_permanent_salary_id'] = (string) ($emp->non_permanent_salary_id ?? '');
                    $this->form['employee_education_id'] = (string) ($emp->employee_education_id ?? '');
                    $this->form['departments_id'] = (string) ($emp->departments_id ?? '');
                    $this->form['sub_department_id'] = (string) ($emp->sub_department_id ?? '');
                }
            } elseif ($key === 'departments_id') {
                $this->form['sub_department_id'] = '';
            } elseif ($key === 'agreement_date_start' && filled($value) && ($this->editingId === null || empty($this->form['agreement_date_end']))) {
                $agreementName = ! empty($this->form['agreement_id'])
                    ? (string) MasterEmployeeAgreement::query()->whereKey($this->form['agreement_id'])->value('name')
                    : '';
                $statusName = ! empty($this->form['employment_status_id'])
                    ? (string) MasterEmployeeStatusEmployment::query()->whereKey($this->form['employment_status_id'])->value('name')
                    : '';
                $isPermanent = stripos($agreementName, 'PKWTT') !== false
                    || stripos($agreementName, 'Tetap') !== false
                    || stripos($statusName, 'Tetap') !== false;

                if (! $isPermanent) {
                    $this->form['agreement_date_end'] = Carbon::parse($value)->addYears(2)->toDateString();
                }
            }
        }

        if ($this->module === 'pengangkatan' && $key === 'employee_id' && filled($value)) {
            $emp = Employee::query()->find((int) $value);
            if ($emp) {
                $this->form['old_employment_status_id'] = (string) ($emp->employment_status_id ?? '');
                $this->form['employee_grade_id'] = (string) ($emp->basic_salary_id ?? '');
                $this->form['employee_service_grade_id'] = (string) ($emp->employee_service_grade_id ?? '');
            }
        }

        if (in_array($this->module, ['mutasi', 'promosi-demosi'], true)) {
            if ($key === 'employee_id' && filled($value)) {
                $emp = Employee::query()->find((int) $value);
                if ($emp) {
                    $this->form['old_department_id'] = (string) ($emp->departments_id ?? '');
                    $this->form['old_sub_department_id'] = (string) ($emp->sub_department_id ?? '');
                    $this->form['old_position_id'] = (string) ($emp->employee_position_id ?? '');
                }
            } elseif ($key === 'new_department_id') {
                $this->form['new_sub_department_id'] = '';
            }
        }

        if ($this->module === 'kgb') {
            if ($key === 'employee_id' && filled($value)) {
                $emp = Employee::query()->find((int) $value);
                if ($emp) {
                    $this->form['old_basic_salary_id'] = (string) ($emp->basic_salary_id ?? '');
                    if (empty($this->form['new_basic_salary_id'])) {
                        $this->form['new_basic_salary_id'] = (string) ($emp->basic_salary_id ?? '');
                    }
                }
            }

            if (in_array($key, ['employee_id', 'new_basic_salary_id', 'new_employee_service_grade_id'], true)) {
                $gradeId = $this->form['new_basic_salary_id'] ?? null;
                $mkgId = $this->form['new_employee_service_grade_id'] ?? null;
                if ($gradeId && $mkgId) {
                    $amount = MasterEmployeeBasicSalary::query()
                        ->where('employee_grade_id', $gradeId)
                        ->where('employee_service_grade_id', $mkgId)
                        ->value('amount');
                    if ($amount !== null) {
                        $this->form['total_basic_salary'] = (string) $amount;
                    }
                }
            }
        }

        if ($this->module === 'kenaikan-golongan' && $key === 'employee_id' && filled($value)) {
            $emp = Employee::query()->find((int) $value);
            if ($emp) {
                $this->form['old_basic_salary_id'] = (string) ($emp->basic_salary_id ?? '');
            }
        }
    }

    public function updatedCriteriaScores(): void
    {
        if ($this->module !== 'penilaian-kinerja') {
            return;
        }

        $numeric = array_filter($this->criteriaScores, fn ($v) => is_numeric($v));
        if ($numeric === []) {
            return;
        }

        $avg = round(array_sum(array_map('floatval', $numeric)) / count($numeric), 2);
        $this->form['total_score'] = $avg;
        $this->form['performance_grade'] = match (true) {
            $avg >= 90 => 'A',
            $avg >= 80 => 'B',
            $avg >= 70 => 'C',
            $avg >= 60 => 'D',
            default => 'E',
        };
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
    }

    public function updatedMachineHealthFilter(): void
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
        $this->reset(['search', 'trashed', 'machineHealthFilter']);
        foreach ($this->meta()['filters'] ?? [] as $filter) {
            $this->filters[$filter['field']] = '';
        }
        $this->resetPage();
    }

    public function selectAllVisible(): void
    {
        $meta = $this->meta();
        $ids = $this->listQuery()
            ->orderBy($meta['order'] ?? 'id', $meta['order_direction'] ?? 'asc')
            ->paginate($this->perPageCount())
            ->getCollection()
            ->reject(fn (Model $row): bool => in_array($this->module, self::APPLY_MODULES, true) && (bool) $row->getAttribute('is_applied'))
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
        $this->abortIfReadOnly();

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedIds), fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return;
        }

        $meta = $this->meta();
        $isSoftDeleting = $this->usesSoftDeletes($meta['model']);
        $records = $this->baseQuery()->whereIn('id', $ids)->get();
        $deleted = 0;
        $skipped = 0;

        foreach ($records as $record) {
            if (in_array($this->module, self::APPLY_MODULES, true) && (bool) $record->getAttribute('is_applied')) {
                $skipped++;

                continue;
            }

            $files = $this->filePathsFor($record, $meta);

            try {
                $record->delete();
                if (! $isSoftDeleting) {
                    foreach ($files as $path) {
                        if ($path) {
                            PanelFiles::delete($path);
                        }
                    }
                }
                $deleted++;
            } catch (QueryException) {
                $skipped++;
            }
        }

        $this->selectedIds = [];
        $this->selectionMessage = "{$deleted} data dihapus".($skipped > 0 ? ", {$skipped} dilewati karena sudah direalisasikan atau masih dipakai." : '.');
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

    public function openInterviewResult(int $id): void
    {
        abort_unless($this->module === 'interview', 404);
        $this->authorizeModule('update');

        $record = InterviewProcess::query()->findOrFail($id);
        $this->interviewResultId = $record->id;
        $this->interviewResultForm = [
            'result' => in_array($record->result, ['pending', 'passed', 'failed'], true) ? $record->result : 'passed',
            'score' => $record->score !== null ? (string) $record->score : '',
            'feedback' => (string) ($record->feedback ?? ''),
        ];
        $this->resetValidation();
    }

    public function closeInterviewResult(): void
    {
        $this->interviewResultId = null;
        $this->resetValidation();
    }

    public function saveInterviewResult(): void
    {
        abort_unless($this->module === 'interview', 404);
        $this->authorizeModule('update');
        abort_unless($this->interviewResultId !== null, 404);

        $this->validate([
            'interviewResultForm.result' => ['required', 'in:pending,passed,failed'],
            'interviewResultForm.score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interviewResultForm.feedback' => ['nullable', 'string', 'max:2000'],
        ], [
            'interviewResultForm.result.required' => 'Hasil interview wajib dipilih.',
        ]);

        $record = InterviewProcess::query()->findOrFail($this->interviewResultId);
        $score = ($this->interviewResultForm['score'] ?? '') !== '' ? (float) $this->interviewResultForm['score'] : null;
        $feedback = trim((string) ($this->interviewResultForm['feedback'] ?? '')) ?: null;

        $record->update([
            'result' => $this->interviewResultForm['result'],
            'score' => $score,
            'feedback' => $feedback,
            'status' => 'completed',
        ]);

        $jobApplication = $record->jobApplication;
        if ($jobApplication) {
            $existingResults = is_array($jobApplication->interview_results) ? $jobApplication->interview_results : [];
            $jobApplication->update([
                'status' => 'interviewed',
                'interview_at' => $jobApplication->interview_at ?? now(),
                'interview_results' => array_merge($existingResults, [
                    'last_stage' => $record->interview_stage,
                    'last_type' => $record->interview_type,
                    'last_result' => $this->interviewResultForm['result'],
                    'last_score' => $score,
                    'last_feedback' => $feedback,
                    'updated_at' => now()->toIso8601String(),
                ]),
            ]);
        }

        $this->closeInterviewResult();
        session()->flash('success', 'Hasil interview berhasil diperbarui dan status lamaran berubah menjadi Sudah Interview.');
    }

    public function openCreate(): void
    {
        $this->authorizeModule('create');
        $this->abortIfReadOnly();

        $this->editingId = null;
        $this->uploads = [];
        $this->existing = [];
        $this->form = [];
        $this->criteriaScores = [
            'kualitas_kerja' => '',
            'kuantitas_kerja' => '',
            'kedisiplinan' => '',
            'kerjasama' => '',
            'inisiatif' => '',
        ];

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

        if ($this->module === 'penilaian-kinerja') {
            $stored = $record->getAttribute('criteria_scores');
            $stored = is_array($stored) ? $stored : [];
            $this->criteriaScores = [
                'kualitas_kerja' => (string) ($stored['kualitas_kerja'] ?? ''),
                'kuantitas_kerja' => (string) ($stored['kuantitas_kerja'] ?? ''),
                'kedisiplinan' => (string) ($stored['kedisiplinan'] ?? ''),
                'kerjasama' => (string) ($stored['kerjasama'] ?? ''),
                'inisiatif' => (string) ($stored['inisiatif'] ?? ''),
            ];
        }

        $this->resetValidation();
        $this->showForm = true;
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

    public function save(): void
    {
        $this->authorizeModule($this->editingId !== null ? 'update' : 'create');
        $this->abortIfReadOnly();

        $meta = $this->meta();
        $rules = [];
        $attributes = [];

        foreach ($meta['fields'] as $field) {
            if (! $this->isFieldVisible($field)) {
                continue;
            }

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

            $fieldRules = is_array($field['rules'])
                ? $field['rules']
                : explode('|', (string) $field['rules']);

            if ($this->module === 'dokumen-pegawai' && $field['name'] === 'expiry_date' && ! empty($this->form['issue_date'])) {
                $fieldRules[] = 'after_or_equal:form.issue_date';
            }

            $rules['form.'.$field['name']] = $fieldRules;
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $this->validate($rules, [], $attributes);

        // Encrypted column uniqueness check for family NIK
        if ($this->module === 'data-keluarga') {
            $nik = trim((string) ($this->form['family_id_number'] ?? ''));
            if ($nik !== '') {
                $duplicate = EmployeeFamily::query()
                    ->whereNotNull('family_id_number')
                    ->when($this->editingId !== null, fn (Builder $query) => $query->where('id', '!=', $this->editingId))
                    ->get(['id', 'family_id_number'])
                    ->first(fn (EmployeeFamily $family): bool => trim((string) $family->family_id_number) === $nik);

                if ($duplicate) {
                    $this->addError('form.family_id_number', 'Nomor KTP (NIK) sudah digunakan anggota keluarga lain.');

                    return;
                }
            }
        }

        if ($this->module === 'pengangkatan') {
            $oldStatus = $this->form['old_employment_status_id'] ?? '';
            $newStatus = $this->form['new_employment_status_id'] ?? '';
            if ($oldStatus !== '' && $newStatus !== '' && (string) $oldStatus === (string) $newStatus) {
                $this->addError('form.new_employment_status_id', 'Status baru harus berbeda dari status lama.');

                return;
            }
        }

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
        $shouldAutoApply = false;

        foreach ($meta['fields'] as $field) {
            if (! $this->isFieldVisible($field)) {
                $values[$field['name']] = null;

                continue;
            }

            if ($field['type'] === 'file') {
                if (! empty($this->uploads[$field['name']])) {
                    $values[$field['name']] = PanelFiles::storeOptimized($this->uploads[$field['name']], $field['directory'], 'local', 1600, 80);
                }

                continue;
            }

            $value = $this->form[$field['name']] ?? null;
            $values[$field['name']] = $value === '' ? null : $value;
        }

        if (in_array($this->module, self::APPLY_MODULES, true) && array_key_exists('is_applied', $values)) {
            $shouldAutoApply = (bool) $values['is_applied'];
            $values['is_applied'] = false;
        }

        if ($this->module === 'penilaian-kinerja') {
            $cleanScores = [];
            foreach ($this->criteriaScores as $k => $v) {
                if (is_numeric($v)) {
                    $cleanScores[$k] = max(0, min(100, (float) $v));
                }
            }
            $values['criteria_scores'] = $cleanScores;
            if ($cleanScores !== []) {
                $avg = round(array_sum($cleanScores) / count($cleanScores), 2);
                $values['total_score'] = $avg;
                if (empty($values['performance_grade'])) {
                    $values['performance_grade'] = match (true) {
                        $avg >= 90 => 'A',
                        $avg >= 80 => 'B',
                        $avg >= 70 => 'C',
                        $avg >= 60 => 'D',
                        default => 'E',
                    };
                }
            } else {
                $values['total_score'] = $values['total_score'] ?? 0;
            }
            if (empty($values['appraiser_id'])) {
                $values['appraiser_id'] = Auth::id();
            }
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];
        $record = null;
        $message = '';

        DB::transaction(function () use ($model, $meta, $values, $shouldAutoApply, &$record, &$message): void {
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

                if ($this->module === 'dokumen-pegawai') {
                    $values['uploaded_by'] = $values['uploaded_by'] ?? 'hr';
                }

                $record = $model::create($values);
                $message = $meta['label'].' berhasil ditambahkan.';

                $this->notifyStaffCreation($values);
            }

            if ($shouldAutoApply && $record && in_array($this->module, self::APPLY_MODULES, true) && ! (bool) $record->getAttribute('is_applied')) {
                app(EmployeeCareerService::class)->apply($this->module, $record);
                $message = $meta['label'].' berhasil disimpan dan direalisasikan ke profil pegawai.';
            }
        });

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
        $isSoftDeleting = $this->usesSoftDeletes($record::class);

        try {
            $record->delete();

            // Preserve physical files on soft-delete so restore() keeps attachments intact.
            if (! $isSoftDeleting) {
                foreach ($files as $path) {
                    if ($path) {
                        PanelFiles::delete($path);
                    }
                }
            }

            session()->flash('success', $label.' berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', $label.' tidak bisa dihapus karena masih dipakai data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function restore(int $id): void
    {
        $this->authorizeModule('delete');
        $this->abortIfReadOnly();

        $meta = $this->meta();
        abort_unless($this->usesSoftDeletes($meta['model']), 404);

        $record = $this->findRecord($id, withTrashed: true);
        $record->restore();

        session()->flash('success', $meta['label'].' berhasil dipulihkan.');
        $this->resetPage();
    }

    public function forceDelete(int $id): void
    {
        $this->authorizeModule('delete');
        $this->abortIfReadOnly();

        $meta = $this->meta();
        abort_unless($this->usesSoftDeletes($meta['model']), 404);

        $record = $this->findRecord($id, withTrashed: true);
        $this->abortIfApplied($record);
        $files = $this->filePathsFor($record, $meta);

        try {
            $record->forceDelete();

            foreach ($files as $path) {
                if ($path) {
                    PanelFiles::delete($path);
                }
            }

            session()->flash('success', $meta['label'].' berhasil dihapus permanen.');
        } catch (QueryException) {
            session()->flash('error', $meta['label'].' tidak bisa dihapus permanen karena masih dipakai data lain.');
        }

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

    public function openApplyModal(int $id): void
    {
        $this->authorizeModule('update');
        $this->abortIfReadOnly();
        abort_unless(in_array($this->module, self::APPLY_MODULES, true), 404);

        $record = $this->findRecord($id);
        if ((bool) $record->getAttribute('is_applied')) {
            session()->flash('error', 'Data ini sudah direalisasikan.');

            return;
        }

        [$skCol, $dateCol] = $this->applyColumnMap();
        $this->applyingId = $id;
        $this->applySkNumber = $skCol ? (string) ($record->getAttribute($skCol) ?? '') : '';
        $dateVal = $dateCol ? $record->getAttribute($dateCol) : null;
        $this->applyDate = $dateVal instanceof \DateTimeInterface
            ? $dateVal->format('Y-m-d')
            : ($dateVal ? (string) $dateVal : now()->toDateString());
        $this->applyDoc = null;
        $this->resetValidation();
    }

    public function closeApplyModal(): void
    {
        $this->reset(['applyingId', 'applySkNumber', 'applyDate', 'applyDoc']);
        $this->resetValidation();
    }

    public function confirmApply(): void
    {
        $this->authorizeModule('update');
        $this->abortIfReadOnly();
        abort_unless(in_array($this->module, self::APPLY_MODULES, true) && $this->applyingId !== null, 404);

        $record = $this->findRecord($this->applyingId);
        if ((bool) $record->getAttribute('is_applied')) {
            $this->closeApplyModal();
            session()->flash('error', 'Data ini sudah direalisasikan.');

            return;
        }

        [$skCol, $dateCol, $docCol, $docDir] = $this->applyColumnMap();
        $hasExistingDoc = $docCol && filled($record->getAttribute($docCol));

        $rules = [
            'applyDate' => ['required', 'date'],
            'applyDoc' => [$hasExistingDoc ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
        if ($skCol) {
            $rules['applySkNumber'] = ['required', 'string', 'max:255'];
        }

        $this->validate($rules, [
            'applySkNumber.required' => 'Nomor SK wajib diisi.',
            'applyDate.required' => 'Tanggal efektif wajib diisi.',
            'applyDoc.required' => 'Dokumen SK (PDF/gambar) wajib diunggah untuk realisasi.',
        ]);

        $updates = [];
        if ($skCol && $this->applySkNumber !== '') {
            $updates[$skCol] = trim($this->applySkNumber);
        }
        if ($dateCol && $this->applyDate !== '') {
            $updates[$dateCol] = $this->applyDate;
        }
        if ($this->applyDoc && $docCol && $docDir) {
            $updates[$docCol] = PanelFiles::storeOptimized($this->applyDoc, $docDir, 'local', 1600, 80);
        }

        try {
            DB::transaction(function () use ($record, $updates): void {
                if ($updates !== []) {
                    $record->update($updates);
                }
                app(EmployeeCareerService::class)->apply($this->module, $record->fresh());
            });
            $this->closeApplyModal();
            session()->flash('success', $this->meta()['label'].' berhasil direalisasikan ke profil pegawai.');
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('error', 'Realisasi gagal: '.$exception->getMessage());
        }

        $this->resetPage();
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: ?string}
     */
    private function applyColumnMap(): array
    {
        return match ($this->module) {
            'pengangkatan' => ['decision_letter_number', 'appointment_date', 'docs', 'employee-appointments'],
            'mutasi' => ['decision_letter_number', 'mutation_date', 'docs', 'employee-mutations'],
            'kgb' => ['number_psi', 'date_periodic_salary_increase', 'docs_letter', 'employee-psi'],
            'kenaikan-golongan' => ['decision_letter_number', 'promotion_date', 'doc_promotion', 'employee-promotions'],
            'promosi-demosi' => ['decision_letter_number', 'movement_date', 'doc_path', 'employee-career-movements'],
            'pensiun' => [null, 'retirement_date', 'realization_docs', 'employee-retirements'],
            default => [null, null, null, null],
        };
    }

    public function approveRecord(int $id): void
    {
        $this->authorizeModule('update');
        abort_unless(in_array($this->module, ['kenaikan-golongan', 'pensiun', 'penilaian-kinerja'], true), 404);

        $record = $this->findRecord($id);

        if ($this->module === 'pensiun') {
            $record->update([
                'approval_status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        } else {
            $record->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        }

        session()->flash('success', $this->meta()['label'].' berhasil disetujui.');
    }

    public function openRejectModal(int $id): void
    {
        $this->authorizeModule('update');
        abort_unless(in_array($this->module, ['kenaikan-golongan', 'pensiun'], true), 404);
        $this->findRecord($id);
        $this->rejectingId = $id;
        $this->rejectReason = '';
        $this->resetValidation();
    }

    public function closeRejectModal(): void
    {
        $this->reset(['rejectingId', 'rejectReason']);
        $this->resetValidation();
    }

    public function confirmReject(): void
    {
        $this->authorizeModule('update');
        abort_unless(in_array($this->module, ['kenaikan-golongan', 'pensiun'], true) && $this->rejectingId !== null, 404);

        $this->validate([
            'rejectReason' => ['required', 'string', 'max:1000'],
        ], [
            'rejectReason.required' => 'Catatan penolakan wajib diisi.',
        ]);

        $record = $this->findRecord($this->rejectingId);

        if ($this->module === 'pensiun') {
            $record->update([
                'approval_status' => 'rejected',
                'approval_notes' => trim($this->rejectReason),
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        } else {
            $record->update([
                'status' => 'rejected',
                'rejection_note' => trim($this->rejectReason),
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        }

        $this->closeRejectModal();
        session()->flash('success', $this->meta()['label'].' ditolak.');
    }

    public function openRenewModal(int $id): void
    {
        $this->authorizeModule('create');
        abort_unless($this->module === 'kontrak', 404);

        $record = EmployeeAgreement::query()->with('masterAgreement')->findOrFail($id);
        $this->renewingId = $record->id;
        $this->renewStartDate = $record->agreement_date_end
            ? Carbon::parse($record->agreement_date_end)->addDay()->toDateString()
            : now()->toDateString();
        $this->renewDuration = 2;
        $this->renewNotes = '';
        $this->renewDoc = null;
        $this->resetValidation();
    }

    public function closeRenewModal(): void
    {
        $this->reset(['renewingId', 'renewStartDate', 'renewDuration', 'renewNotes', 'renewDoc']);
        $this->resetValidation();
    }

    public function saveRenewContract(): void
    {
        $this->authorizeModule('create');
        abort_unless($this->module === 'kontrak' && $this->renewingId !== null, 404);

        $this->validate([
            'renewStartDate' => ['required', 'date'],
            'renewDuration' => ['required', 'integer', 'min:1', 'max:2'],
            'renewDoc' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'renewStartDate.required' => 'Tanggal mulai kontrak baru wajib diisi.',
            'renewDuration.max' => 'Durasi kontrak PKWT maksimal 2 tahun.',
            'renewDoc.required' => 'Dokumen kontrak baru wajib diunggah.',
        ]);

        $old = EmployeeAgreement::query()->findOrFail($this->renewingId);
        $startDate = Carbon::parse($this->renewStartDate);
        $endDate = $startDate->copy()->addYears($this->renewDuration)->subDay();
        $docPath = PanelFiles::storeOptimized($this->renewDoc, 'employee-agreements', 'local', 1600, 80);

        DB::transaction(function () use ($old, $startDate, $endDate, $docPath): void {
            EmployeeAgreement::create([
                'employees_id' => $old->employees_id,
                'agreement_number' => 'KTR-'.strtoupper(uniqid()),
                'name' => $old->name,
                'agreement_id' => $old->agreement_id,
                'place_birth' => $old->place_birth,
                'date_birth' => $old->date_birth,
                'marital_status' => $old->marital_status,
                'gender' => $old->gender,
                'address' => $old->address,
                'phone_number' => $old->phone_number,
                'email' => $old->email,
                'employee_position_id' => $old->employee_position_id,
                'employment_status_id' => $old->employment_status_id,
                'basic_salary_id' => $old->basic_salary_id,
                'non_permanent_salary_id' => $old->non_permanent_salary_id,
                'employee_education_id' => $old->employee_education_id,
                'departments_id' => $old->departments_id,
                'sub_department_id' => $old->sub_department_id,
                'agreement_date_start' => $startDate->toDateString(),
                'agreement_date_end' => $endDate->toDateString(),
                'docs' => $docPath,
                'is_active' => true,
                'users_id' => Auth::id(),
            ]);

            $old->update(['is_active' => false]);
        });

        $this->closeRenewModal();
        session()->flash('success', 'Kontrak PKWT berhasil diperpanjang.');
        $this->resetPage();
    }

    public function openScheduleReportModal(): void
    {
        $this->reportYear = (int) now()->year;
        $this->showScheduleReportModal = true;
    }

    public function closeScheduleReportModal(): void
    {
        $this->showScheduleReportModal = false;
    }

    public function openDailyReportModal(): void
    {
        $this->dailyReportFrom = now()->startOfMonth()->toDateString();
        $this->dailyReportTo = now()->toDateString();
        $this->dailyReportEmployeeId = '';
        $this->showDailyReportModal = true;
    }

    public function closeDailyReportModal(): void
    {
        $this->showDailyReportModal = false;
    }

    public function openMassPayrollModal(): void
    {
        abort_unless($this->module === 'payroll', 404);
        $this->authorizeModule('create');
        $this->massPayrollPeriod = $this->massPayrollPeriod ?: now()->format('Y-m');
        $this->resetValidation();
        $this->showMassPayrollModal = true;
    }

    public function closeMassPayrollModal(): void
    {
        $this->showMassPayrollModal = false;
        $this->resetValidation();
    }

    public function generateMassPayroll(): void
    {
        abort_unless($this->module === 'payroll', 404);
        $this->authorizeModule('create');

        $this->validate([
            'massPayrollPeriod' => ['required', 'date_format:Y-m'],
        ], [
            'massPayrollPeriod.required' => 'Periode payroll wajib dipilih.',
            'massPayrollPeriod.date_format' => 'Format periode harus YYYY-MM.',
        ]);

        $period = Carbon::parse($this->massPayrollPeriod.'-01')->startOfMonth();
        $employees = Employee::query()
            ->where(function (Builder $q): void {
                $q->whereNull('employment_status_id')
                    ->orWhere('employment_status_id', '!=', 6);
            })
            ->get();

        $payrollService = app(PayrollService::class);
        $userId = (int) (Auth::id() ?? 1);
        $success = 0;
        $failed = 0;

        foreach ($employees as $employee) {
            try {
                $payrollService->calculatePayroll($employee, $period, $userId);
                $success++;
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        $this->closeMassPayrollModal();
        $this->resetPage();
        session()->flash('success', "Proses payroll selesai. Berhasil: {$success}, Gagal: {$failed}.");
    }

    public function approvePayroll(int $id): void
    {
        abort_unless($this->module === 'payroll', 404);
        $this->authorizeModule('update');

        $record = EmployeePayroll::query()->findOrFail($id);
        $record->update([
            'payment_status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        session()->flash('success', 'Payroll berhasil disetujui.');
    }

    public function markPayrollPaid(int $id): void
    {
        abort_unless($this->module === 'payroll', 404);
        $this->authorizeModule('update');

        $record = EmployeePayroll::query()->findOrFail($id);
        $record->update([
            'payment_status' => 'paid',
            'payment_date' => now()->toDateString(),
            'approved_by' => $record->approved_by ?: Auth::id(),
            'approved_at' => $record->approved_at ?: now(),
        ]);

        session()->flash('success', 'Payroll ditandai sudah dibayar.');
    }

    public function openMachineComms(int $id): void
    {
        abort_unless($this->module === 'mesin-absensi', 404);
        $this->authorizeModule('view_any');
        AttendanceMachine::query()->findOrFail($id);
        $this->machineCommsId = $id;
    }

    public function closeMachineComms(): void
    {
        $this->machineCommsId = null;
    }

    public function sendMachineCommand(int $id, string $action): void
    {
        abort_unless($this->module === 'mesin-absensi', 404);
        $this->authorizeModule('update');

        $machine = AttendanceMachine::query()->findOrFail($id);

        [$command, $label] = match ($action) {
            'sync_users' => ['DATA QUERY USERINFO', 'Tarik Data User'],
            'sync_logs' => ['DATA QUERY ATTLOG', 'Tarik Log Absensi'],
            'reboot' => ['REBOOT', 'Restart & Perbaiki Jam'],
            'force_set_time' => ['SET OPTIONS DateTime='.now()->format('Y-m-d H:i:s'), 'Paksa Set Waktu'],
            'refresh_info' => ['DATA QUERY INFO', 'Cek Jam Mesin'],
            default => abort(404),
        };

        AttendanceMachineCommand::create([
            'attendance_machine_id' => $machine->id,
            'command' => $command,
            'status' => 'pending',
        ]);

        session()->flash('success', "Perintah {$label} dijadwalkan untuk mesin {$machine->name}.");
    }

    public function syncAllOnlineMachines(): void
    {
        abort_unless($this->module === 'mesin-absensi', 404);
        $this->authorizeModule('update');

        $machines = AttendanceMachine::query()
            ->where('last_heard_at', '>=', now()->subMinutes(5))
            ->get();

        foreach ($machines as $machine) {
            AttendanceMachineCommand::create([
                'attendance_machine_id' => $machine->id,
                'command' => 'DATA QUERY ATTLOG',
                'status' => 'pending',
            ]);
        }

        session()->flash('success', "Perintah tarik data telah dijadwalkan ke {$machines->count()} mesin online.");
    }

    public function fixAllMachineTimeDrift(): void
    {
        abort_unless($this->module === 'mesin-absensi', 404);
        $this->authorizeModule('update');

        $machines = AttendanceMachine::query()
            ->whereNotNull('time_drift_seconds')
            ->whereRaw('ABS(time_drift_seconds) > 20')
            ->get();

        foreach ($machines as $machine) {
            AttendanceMachineCommand::create([
                'attendance_machine_id' => $machine->id,
                'command' => 'REBOOT',
                'status' => 'pending',
            ]);
        }

        session()->flash('success', "Perintah restart telah dijadwalkan ke {$machines->count()} mesin dengan jam tidak sinkron.");
    }

    public function openHolidayImportModal(): void
    {
        abort_unless($this->module === 'jadwal-khusus', 404);
        $this->authorizeModule('create');
        $this->holidayYear = $this->holidayYear ?: (int) now()->year;
        $this->holidayEmployeeId = '';
        $this->holidaySkipExisting = true;
        $this->resetValidation();
        $this->showHolidayImportModal = true;
    }

    public function closeHolidayImportModal(): void
    {
        $this->showHolidayImportModal = false;
        $this->resetValidation();
    }

    public function importNationalHolidays(): void
    {
        abort_unless($this->module === 'jadwal-khusus', 404);
        $this->authorizeModule('create');

        $this->validate([
            'holidayYear' => ['required', 'integer', 'min:2024', 'max:2035'],
            'holidayEmployeeId' => ['nullable', 'integer', 'exists:employees,id'],
            'holidaySkipExisting' => ['boolean'],
        ]);

        try {
            $response = Http::timeout(10)->get('https://libur.deno.dev/api', [
                'year' => $this->holidayYear,
            ]);

            if (! $response->successful()) {
                session()->flash('error', 'Tidak dapat mengambil data libur nasional dari API.');

                return;
            }

            $holidays = $response->json();
            if (! is_array($holidays) || $holidays === []) {
                session()->flash('error', "Tidak ada data libur nasional untuk tahun {$this->holidayYear}.");

                return;
            }

            $employeeIds = filled($this->holidayEmployeeId)
                ? [(int) $this->holidayEmployeeId]
                : Employee::query()->pluck('id')->all();

            if ($employeeIds === []) {
                session()->flash('error', 'Tidak ada data pegawai di database.');

                return;
            }

            $holidayGroups = [];
            foreach ($holidays as $holiday) {
                $name = (string) ($holiday['name'] ?? '');
                $date = (string) ($holiday['date'] ?? '');
                if ($name === '' || $date === '') {
                    continue;
                }
                $holidayGroups[$name][] = $date;
            }

            $liburNasionalKeywords = [
                'Tahun Baru' => 1,
                'Imlek' => 1,
                'Nyepi' => 1,
                'Isra' => 1,
                'Wafat' => 1,
                'Paskah' => 1,
                'Buruh' => 1,
                'Kenaikan' => 1,
                'Waisak' => 1,
                'Pancasila' => 1,
                'Idul Fitri' => 2,
                'Idul Adha' => 1,
                'Muharam' => 1,
                'Kemerdekaan' => 1,
                'Maulid' => 1,
                'Natal' => 1,
            ];

            $created = 0;
            $skipped = 0;

            foreach ($holidays as $holiday) {
                $holidayName = (string) ($holiday['name'] ?? '');
                $holidayDate = (string) ($holiday['date'] ?? '');
                if ($holidayName === '' || $holidayDate === '') {
                    continue;
                }

                $type = 'libur_nasional';
                $officialDays = 1;
                foreach ($liburNasionalKeywords as $keyword => $days) {
                    if (stripos($holidayName, $keyword) !== false) {
                        $officialDays = $days;
                        break;
                    }
                }

                if (isset($holidayGroups[$holidayName]) && count($holidayGroups[$holidayName]) > $officialDays) {
                    $dateIndex = array_search($holidayDate, $holidayGroups[$holidayName], true);
                    if ($dateIndex !== false && $dateIndex >= $officialDays) {
                        $type = 'cuti_bersama';
                    }
                }

                $description = ($type === 'cuti_bersama' ? 'Cuti Bersama: ' : 'Libur Nasional: ').$holidayName;

                foreach ($employeeIds as $employeeId) {
                    if ($this->holidaySkipExisting) {
                        $exists = AttendanceSpecialSchedule::query()
                            ->where('employee_id', $employeeId)
                            ->whereDate('date', $holidayDate)
                            ->exists();

                        if ($exists) {
                            $skipped++;

                            continue;
                        }
                    }

                    AttendanceSpecialSchedule::updateOrCreate(
                        [
                            'employee_id' => $employeeId,
                            'date' => $holidayDate,
                        ],
                        [
                            'is_working' => false,
                            'type' => $type,
                            'description' => $description,
                            'users_id' => Auth::id(),
                        ]
                    );
                    $created++;
                }
            }

            $this->closeHolidayImportModal();
            $this->resetPage();
            session()->flash('success', "Berhasil mengimport {$created} jadwal libur nasional untuk ".count($employeeIds)." pegawai. {$skipped} data dilewati.");
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Gagal mengimport libur nasional: '.$e->getMessage());
        }
    }

    private function usesSoftDeletes(string $modelClass): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);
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

    /**
     * @return array<int, string>
     */
    protected function sortableColumns(): array
    {
        $meta = StaffCrudRegistry::get($this->module);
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
        $readOnly = in_array($this->module, self::READ_ONLY_MODULES, true);
        $supportsSoftDeletes = $this->usesSoftDeletes($meta['model']);

        $resolvedFilters = [];
        foreach ($meta['filters'] ?? [] as $filter) {
            $options = is_callable($filter['options'] ?? null)
                ? call_user_func($filter['options'], $this->form)
                : ($filter['options'] ?? []);
            $resolvedFilters[] = array_merge($filter, ['resolved_options' => $options]);
        }

        $isApplyModule = in_array($this->module, self::APPLY_MODULES, true);
        $appliedCounts = ['all' => 0, 'proposal' => 0, 'realized' => 0];
        if ($isApplyModule) {
            $base = $this->baseQuery();
            $appliedCounts['all'] = (clone $base)->count();
            $appliedCounts['proposal'] = (clone $base)->where(fn (Builder $q) => $q->where('is_applied', false)->orWhereNull('is_applied'))->count();
            $appliedCounts['realized'] = (clone $base)->where('is_applied', true)->count();
        }

        $viewing = $this->viewingId !== null ? $this->findRecord($this->viewingId, withTrashed: true) : null;
        if ($viewing && $this->module === 'payroll') {
            $viewing->loadMissing(['employee', 'details', 'approver']);
        }

        $commsMachine = null;
        $machineCommunications = collect();
        if ($this->module === 'mesin-absensi' && $this->machineCommsId !== null) {
            $commsMachine = AttendanceMachine::query()->find($this->machineCommsId);
            if ($commsMachine) {
                $machineCommunications = $commsMachine->communications()->latest()->limit(50)->get();
            }
        }

        return view('livewire.panel.staff-crud.index', [
            'meta' => $meta,
            'resolvedFilters' => $resolvedFilters,
            'supportsSoftDeletes' => $supportsSoftDeletes,
            'isApplyModule' => $isApplyModule,
            'appliedCounts' => $appliedCounts,
            'dailyReportEmployees' => $this->module === 'laporan-harian'
                ? Employee::query()->orderBy('name')->pluck('name', 'id')->all()
                : [],
            'holidayEmployees' => $this->module === 'jadwal-khusus'
                ? Employee::query()->orderBy('name')->pluck('name', 'id')->all()
                : [],
            'commsMachine' => $commsMachine,
            'machineCommunications' => $machineCommunications,
            'items' => $this->listQuery()
                ->when(
                    $this->resolveSortField(),
                    fn (Builder $q, string $field) => $q->orderBy($field, $this->normalizedSortDirection()),
                    fn (Builder $q) => $q->orderBy($meta['order'] ?? 'id', $meta['order_direction'] ?? 'asc')
                )
                ->paginate($this->perPageCount()),
            'sortableColumns' => $this->sortableColumns(),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'viewing' => $viewing,
            'canCreate' => ! $readOnly && $this->hasModulePermission('create'),
            'canUpdate' => ! $readOnly && $this->hasModulePermission('update'),
            'canDelete' => ! $readOnly && $this->hasModulePermission('delete'),
            'canApply' => ! $readOnly
                && $isApplyModule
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

    private function baseQuery(bool $withTrashed = false): Builder
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $query = $model::query();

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

        if ($supportsSoftDeletes) {
            if ($this->trashed === 'with') {
                $query->withTrashed();
            } elseif ($this->trashed === 'only') {
                $query->onlyTrashed();
            }
        }

        $query->when($this->search !== '', function (Builder $query) use ($meta): void {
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

        if (in_array($this->module, self::APPLY_MODULES, true)) {
            if ($this->appliedTab === 'proposal') {
                $query->where(fn (Builder $q) => $q->where('is_applied', false)->orWhereNull('is_applied'));
            } elseif ($this->appliedTab === 'realized') {
                $query->where('is_applied', true);
            }
        }

        if ($this->module === 'mesin-absensi') {
            $query->with(['officeLocation:id,name', 'latestCommand']);

            if ($this->machineHealthFilter === 'online') {
                $query->where('last_heard_at', '>=', now()->subMinutes(5));
            } elseif ($this->machineHealthFilter === 'drift') {
                $query->whereNotNull('time_drift_seconds')->whereRaw('ABS(time_drift_seconds) > 20');
            }
        }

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
}
