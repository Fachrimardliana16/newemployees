<?php

namespace App\Livewire\Panel\StaffLetters;

use App\Livewire\Concerns\HasPerPage;
use App\Models\Employee;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\MasterEmployeePosition;
use App\Models\MasterStandarHargaSatuan;
use App\Services\LetterNumberService;
use App\Services\NotificationService;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manajemen surat tugas dan perjalanan dinas untuk panel kepegawaian:
 * repeater pegawai tambahan, bukti realisasi, kalkulasi SHS otomatis,
 * cetak PDF, arsip TTD, selesaikan kunjungan, dan rekap laporan.
 */
#[Layout('layouts.panel')]
#[Title('Surat Resmi')]
class Index extends Component
{
    use HasPerPage;
    use WithFileUploads;
    use WithPagination;

    /** @var array<string, string> */
    private const SHS_CATEGORIES = [
        'DALAM WILAYAH PURBALINGGA (min. 15 Km)' => 'Dalam Wilayah Purbalingga',
        'PERJALANAN DINAS LUAR WILAYAH' => 'Perjalanan Dinas Luar Wilayah',
        'REPRESENTASI PERJALANAN DINAS' => 'Representasi Perjalanan Dinas',
    ];

    public string $type = 'tugas';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filterStatus = '';

    public string $filterFrom = '';

    public string $filterTo = '';

    public string $trashed = '';

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<int, array<string, mixed>> */
    public array $additionalEmployees = [];

    /** @var array<int, array<string, mixed>> */
    public array $buktiRealisasi = [];

    /** @var array<int, mixed> */
    public array $buktiUploads = [];

    /** @var array<int, array<string, mixed>> */
    public array $completionBukti = [];

    /** @var array<int, mixed> */
    public array $completionBuktiUploads = [];

    public bool $formPage = false;

    public bool $registrationNumberEditable = false;

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $viewingId = null;

    public ?int $deletingId = null;

    public ?int $uploadingId = null;

    public string $uploadKind = 'signed';

    public $uploadFile;

    public function mount(string $type, ?int $letter = null): void
    {
        abort_unless(in_array($type, ['tugas', 'dinas'], true), 404);

        $this->type = $type;
        $this->authorizeLetter('view_any');

        $routeName = (string) request()->route()?->getName();
        $this->formPage = str_ends_with($routeName, '.staff-letters.create')
            || str_ends_with($routeName, '.staff-letters.edit');

        if ($this->formPage) {
            if ($letter !== null) {
                $this->openEdit($letter);
            } else {
                $this->openCreate();
            }
        }
    }

    public function toggleRegistrationNumberEdit(): void
    {
        $this->registrationNumberEditable = ! $this->registrationNumberEditable;
    }

    public function addAdditional(): void
    {
        $this->addAdditionalEmployee();
    }

    public function removeAdditional(int $index): void
    {
        $this->removeAdditionalEmployee($index);
    }

    public function addCompletionBukti(): void
    {
        $this->completionBukti[] = [
            'nama_dokumen' => '',
            'nominal' => '',
            'keterangan' => '',
            'foto_bukti' => null,
        ];
    }

    public function removeCompletionBukti(int $index): void
    {
        if (isset($this->completionBukti[$index])) {
            unset($this->completionBukti[$index]);
            $this->completionBukti = array_values($this->completionBukti);
        }
        if (isset($this->completionBuktiUploads[$index])) {
            unset($this->completionBuktiUploads[$index]);
            $this->completionBuktiUploads = array_values($this->completionBuktiUploads);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedFilterFrom(): void
    {
        $this->resetPage();
    }

    public function updatedFilterTo(): void
    {
        $this->resetPage();
    }

    public function updatedTrashed(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterStatus', 'filterFrom', 'filterTo', 'trashed']);
        $this->resetPage();
    }

    public function updatedForm(mixed $value, string $key): void
    {
        if ($this->type === 'tugas' && $key === 'assigning_employee_id' && filled($value)) {
            $emp = Employee::query()->find((int) $value);
            if ($emp && $emp->employee_position_id) {
                $this->form['employee_position_id'] = (string) $emp->employee_position_id;
            }
        }

        if ($key === 'is_manual_signatory') {
            if ($value) {
                $this->form['signatory_employee_id'] = '';
            } else {
                $this->form['signatory_name'] = '';
                $this->form['signatory_position'] = '';
            }
        }

        if ($key === 'signatory_employee_id' && filled($value)) {
            $sig = Employee::getSignatoryById((int) $value);
            if ($sig) {
                $this->form['signatory_name'] = (string) $sig->name;
                $this->form['signatory_position'] = (string) ($sig->position?->name ?? '');
            }
        }

        if ($this->type === 'dinas') {
            if ($key === 'shs_category') {
                $this->form['shs_location'] = '';
                $this->form['pocket_money_cost'] = 0;
            }

            if (in_array($key, ['start_date', 'end_date', 'employee_id', 'shs_category', 'shs_location', 'accommodation_reserve_cost'], true)) {
                $this->recalculateTravelCosts();
            }
        }
    }

    public function addAdditionalEmployee(): void
    {
        $this->additionalEmployees[] = [
            'employee_id' => '',
            'position' => '',
            'pocket_money_cost' => 0,
        ];
        if ($this->type === 'dinas') {
            $this->recalculateTravelCosts();
        }
    }

    public function removeAdditionalEmployee(int $index): void
    {
        if (isset($this->additionalEmployees[$index])) {
            unset($this->additionalEmployees[$index]);
            $this->additionalEmployees = array_values($this->additionalEmployees);
        }
        if ($this->type === 'dinas') {
            $this->recalculateTravelCosts();
        }
    }

    public function updatedAdditionalEmployees(mixed $value, string $key): void
    {
        if (preg_match('/^(\d+)\.employee_id$/', $key, $matches)) {
            $idx = (int) $matches[1];
            if (filled($value)) {
                $emp = Employee::with(['position', 'grade'])->find((int) $value);
                if ($emp) {
                    $this->additionalEmployees[$idx]['position'] = (string) ($emp->position?->name ?? '');
                    if ($this->type === 'dinas') {
                        $this->additionalEmployees[$idx]['pocket_money_cost'] = self::resolvePocketMoneyAmount(
                            (int) $emp->id,
                            $this->form['shs_category'] ?? null,
                            $this->form['shs_location'] ?? null,
                        );
                    }
                }
            } else {
                $this->additionalEmployees[$idx]['position'] = '';
                $this->additionalEmployees[$idx]['pocket_money_cost'] = 0;
            }

            if ($this->type === 'dinas') {
                $this->recalculateTravelCosts();
            }
        }
    }

    public function addBuktiRealisasi(): void
    {
        $this->buktiRealisasi[] = [
            'nama_dokumen' => '',
            'nominal' => '',
            'keterangan' => '',
            'foto_bukti' => null,
        ];
    }

    public function removeBuktiRealisasi(int $index): void
    {
        if (isset($this->buktiRealisasi[$index])) {
            unset($this->buktiRealisasi[$index]);
            $this->buktiRealisasi = array_values($this->buktiRealisasi);
        }
        if (isset($this->buktiUploads[$index])) {
            unset($this->buktiUploads[$index]);
            $this->buktiUploads = array_values($this->buktiUploads);
        }
    }

    public static function resolvePocketMoneyAmount(?int $employeeId, ?string $shsCategory, ?string $shsLocation): float
    {
        if (! $employeeId || blank($shsCategory) || blank($shsLocation)) {
            return 0;
        }

        $employee = Employee::with(['position', 'grade'])->find($employeeId);

        if (! $employee) {
            return 0;
        }

        $mappedSpesifikasi = trim(MasterStandarHargaSatuan::mapPositionToSpesifikasi(
            $employee->position->name ?? '',
            $employee->grade->name ?? null
        ));

        $normalizedLocation = trim((string) preg_replace('/\s+/', ' ', (string) $shsLocation));
        $baseLocation = preg_match('/^ZONA\s+[IVXLCDM]+/i', $normalizedLocation, $matches)
            ? strtoupper($matches[0])
            : $normalizedLocation;

        $shs = MasterStandarHargaSatuan::query()
            ->where('category', $shsCategory)
            ->whereRaw('TRIM(spesifikasi) = ?', [$mappedSpesifikasi])
            ->where(function ($query) use ($normalizedLocation, $baseLocation): void {
                $query->whereRaw('TRIM(location) = ?', [$normalizedLocation]);

                if ($baseLocation !== '') {
                    $query->orWhereRaw('TRIM(location) LIKE ?', [$baseLocation.'%']);
                }
            })
            ->orderByRaw('CASE WHEN TRIM(location) = ? THEN 0 ELSE 1 END', [$normalizedLocation])
            ->first();

        return (float) ($shs?->amount ?? 0);
    }

    public function recalculateTravelCosts(): void
    {
        if ($this->type !== 'dinas') {
            return;
        }

        $days = 0;
        if (! empty($this->form['start_date']) && ! empty($this->form['end_date'])) {
            $start = Carbon::parse($this->form['start_date']);
            $end = Carbon::parse($this->form['end_date']);
            if ($end->greaterThanOrEqualTo($start)) {
                $days = (int) $start->diffInDays($end) + 1;
            }
        }

        $shsCategory = $this->form['shs_category'] ?? null;
        $shsLocation = $this->form['shs_location'] ?? null;

        $mainEmpId = ! empty($this->form['employee_id']) ? (int) $this->form['employee_id'] : null;
        $mainPocket = self::resolvePocketMoneyAmount($mainEmpId, $shsCategory, $shsLocation);
        $this->form['pocket_money_cost'] = $mainPocket;

        $totalEmployees = $mainEmpId ? 1 : 0;
        $totalPocket = $mainPocket * $days;

        foreach ($this->additionalEmployees as $idx => $row) {
            $empId = ! empty($row['employee_id']) ? (int) $row['employee_id'] : null;
            if (! $empId) {
                continue;
            }

            $pocket = self::resolvePocketMoneyAmount($empId, $shsCategory, $shsLocation);
            $this->additionalEmployees[$idx]['pocket_money_cost'] = $pocket;
            $totalEmployees++;
            $totalPocket += ($pocket * $days);
        }

        $accReserve = is_numeric($this->form['accommodation_reserve_cost'] ?? null)
            ? (float) $this->form['accommodation_reserve_cost']
            : 0.0;

        $grandTotal = $accReserve + $totalPocket;

        $this->form['trip_duration_days'] = $days;
        $this->form['total_employees'] = $totalEmployees;
        $this->form['total_cost'] = $grandTotal;
        $this->form['business_trip_expenses'] = $grandTotal;
    }

    public function openCreate(): void
    {
        $this->authorizeLetter('create');

        $meta = $this->meta();

        $this->editingId = null;
        $this->registrationNumberEditable = false;
        $this->additionalEmployees = [];
        $this->buktiRealisasi = [];
        $this->buktiUploads = [];
        $this->form = [
            'registration_number' => $this->type === 'tugas'
                ? LetterNumberService::generateAssignmentNumber()
                : LetterNumberService::generateBusinessTravelNumber(),
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
            'status' => 'on progress',
            'is_manual_signatory' => false,
            'accommodation_reserve_cost' => 0,
            'pocket_money_cost' => 0,
            'total_cost' => 0,
            'business_trip_expenses' => 0,
            'trip_duration_days' => 1,
            'total_employees' => 0,
        ];

        foreach ($meta['fields'] as $field) {
            if (! array_key_exists($field['name'], $this->form)) {
                $this->form[$field['name']] = $field['default'] ?? '';
            }
        }

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeLetter('update');

        $record = $this->findRecord($id);
        $meta = $this->meta();

        $this->editingId = $id;
        $this->registrationNumberEditable = false;
        $this->buktiUploads = [];
        $this->form = [];

        foreach ($meta['fields'] as $field) {
            $value = $record->getAttribute($field['name']);

            if ($field['type'] === 'date' && $value) {
                $value = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value;
            }

            $this->form[$field['name']] = $value;
        }

        $this->form['is_manual_signatory'] = empty($record->signatory_employee_id) && filled($record->signatory_name);

        if ($this->type === 'dinas') {
            $this->form['accommodation_reserve_cost'] = (float) ($record->accommodation_reserve_cost ?? 0);
            $this->form['pocket_money_cost'] = (float) ($record->pocket_money_cost ?? 0);
            $this->form['total_cost'] = (float) ($record->total_cost ?? 0);
            $this->form['business_trip_expenses'] = (float) ($record->business_trip_expenses ?? 0);
            $this->form['trip_duration_days'] = (int) ($record->trip_duration_days ?? 0);
            $this->form['total_employees'] = (int) ($record->total_employees ?? 0);
            $this->buktiRealisasi = is_array($record->bukti_realisasi) ? array_values($record->bukti_realisasi) : [];
        } else {
            $this->buktiRealisasi = [];
        }

        $this->additionalEmployees = is_array($record->additional_employees_detail)
            ? array_values($record->additional_employees_detail)
            : [];

        $this->resetValidation();
        $this->showForm = true;
    }

    public function openView(int $id): void
    {
        $this->authorizeLetter('view');
        $this->findRecord($id, withTrashed: true);
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function save(): void
    {
        $this->authorizeLetter($this->editingId !== null ? 'update' : 'create');

        if ($this->editingId !== null && $this->findRecord($this->editingId)->status === 'selesai') {
            session()->flash('error', 'Surat yang sudah selesai tidak dapat diubah.');

            return;
        }

        $meta = $this->meta();
        $rules = [];
        $attributes = [];

        foreach ($meta['fields'] as $field) {
            if ($field['name'] === 'is_manual_signatory') {
                continue;
            }
            $rules['form.'.$field['name']] = $field['rules'];
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $rules['form.end_date'] = 'required|date|after_or_equal:form.start_date';
        $rules['buktiUploads.*'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'];

        if ($this->type === 'dinas') {
            $rules['form.accommodation_reserve_cost'] = ['nullable', 'numeric', 'min:0'];
        }

        $this->validate($rules, [], $attributes);

        if ($this->type === 'dinas') {
            $this->recalculateTravelCosts();
        }

        $values = [];

        foreach ($meta['fields'] as $field) {
            if ($field['name'] === 'is_manual_signatory') {
                continue;
            }
            $value = $this->form[$field['name']] ?? null;
            $values[$field['name']] = $value === '' ? null : $value;
        }

        // Normalize signatory info
        if (! empty($this->form['is_manual_signatory'])) {
            $values['signatory_employee_id'] = null;
        } elseif (! empty($values['signatory_employee_id'])) {
            $sig = Employee::getSignatoryById((int) $values['signatory_employee_id']);
            if ($sig) {
                $values['signatory_name'] = $sig->name;
                $values['signatory_position'] = $sig->position?->name ?? ($values['signatory_position'] ?? null);
            }
        }

        // Clean additional_employees_detail & additional_employee_ids
        $cleanDetails = [];
        $cleanIds = [];
        foreach ($this->additionalEmployees as $row) {
            $empId = ! empty($row['employee_id']) ? (int) $row['employee_id'] : null;
            if (! $empId) {
                continue;
            }
            $emp = Employee::with(['position', 'grade'])->find($empId);
            $detail = [
                'employee_id' => $empId,
                'position' => $emp?->position?->name ?? (string) ($row['position'] ?? ''),
            ];
            if ($this->type === 'dinas') {
                $detail['pocket_money_cost'] = (float) ($row['pocket_money_cost'] ?? self::resolvePocketMoneyAmount(
                    $empId,
                    $values['shs_category'] ?? null,
                    $values['shs_location'] ?? null,
                ));
            }
            $cleanDetails[] = $detail;
            $cleanIds[] = $empId;
        }

        $values['additional_employees_detail'] = $cleanDetails;
        $values['additional_employee_ids'] = array_values(array_unique($cleanIds));

        if ($this->type === 'dinas') {
            $values['accommodation_reserve_cost'] = (float) ($this->form['accommodation_reserve_cost'] ?? 0);
            $values['pocket_money_cost'] = (float) ($this->form['pocket_money_cost'] ?? 0);
            $values['total_cost'] = (float) ($this->form['total_cost'] ?? 0);
            $values['business_trip_expenses'] = (float) ($this->form['business_trip_expenses'] ?? 0);
            $values['trip_duration_days'] = (int) ($this->form['trip_duration_days'] ?? 0);
            $values['total_employees'] = (int) ($this->form['total_employees'] ?? 0);

            $cleanBukti = [];
            foreach ($this->buktiRealisasi as $idx => $item) {
                $nama = trim((string) ($item['nama_dokumen'] ?? ''));
                $nominal = $item['nominal'] ?? '';
                $foto = $item['foto_bukti'] ?? null;

                if (! empty($this->buktiUploads[$idx])) {
                    $foto = PanelFiles::storeOptimized($this->buktiUploads[$idx], 'business-travel-proof', 'local', 1600, 80);
                }

                if ($nama === '' && $nominal === '' && ! $foto) {
                    continue;
                }

                $cleanBukti[] = [
                    'nama_dokumen' => $nama,
                    'nominal' => is_numeric($nominal) ? (float) $nominal : 0,
                    'keterangan' => trim((string) ($item['keterangan'] ?? '')),
                    'foto_bukti' => $foto,
                ];
            }
            $values['bukti_realisasi'] = $cleanBukti;
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];
        $saved = null;

        if ($this->editingId !== null) {
            $saved = $this->findRecord($this->editingId);
            $hadPdf = filled($saved->pdf_file_path);
            $saved->update($values);
            $message = $meta['label'].' berhasil diperbarui.';

            if ($hadPdf) {
                $this->generatePdf($saved->id, silent: true);
            }
        } else {
            $regNumber = trim((string) ($values['registration_number'] ?? ''));
            $existsQuery = $model::withTrashed();

            if ($regNumber === '' || $existsQuery->where('registration_number', $regNumber)->exists()) {
                $values['registration_number'] = $this->type === 'tugas'
                    ? LetterNumberService::generateAssignmentNumber()
                    : LetterNumberService::generateBusinessTravelNumber();
            }

            $values['users_id'] = Auth::id();
            $values['status'] = 'on progress';
            $saved = $model::create($values);
            $message = $meta['label'].' berhasil dibuat.';

            $this->notifyLetterParticipants(
                $saved,
                'Surat '.$meta['label'].' baru',
                'Surat '.$saved->registration_number.' telah dibuat dan melibatkan Anda.',
            );
        }

        if ($this->formPage) {
            session()->flash('success', $message);
            $this->redirectRoute(PanelContext::routeName('staff-letters.index'), ['type' => $this->type], navigate: false);

            return;
        }

        $this->closeForm();
        $this->resetPage();
        session()->flash('success', $message);
    }

    public function closeForm(): void
    {
        if ($this->formPage) {
            $this->redirectRoute(PanelContext::routeName('staff-letters.index'), ['type' => $this->type], navigate: false);

            return;
        }

        $this->reset(['showForm', 'editingId', 'form', 'additionalEmployees', 'buktiRealisasi', 'buktiUploads', 'registrationNumberEditable']);
        $this->resetValidation();
    }

    public function generatePdf(int $id, bool $silent = false): void
    {
        $this->authorizeLetter('view');

        $record = $this->findRecord($id);
        $meta = $this->meta();

        $signatoryName = $record->signatory_name;
        $signatoryPosition = $record->signatory_position;

        if ($record->signatoryEmployee) {
            $signatoryName = $record->signatoryEmployee->name;
            $signatoryPosition = $record->signatoryEmployee->position?->name ?? $signatoryPosition;
        }

        $signatoryName = $signatoryName ?: 'Direktur PERUMDA';
        $signatoryPosition = $signatoryPosition ?: 'Direktur';

        $pdf = Pdf::loadView($meta['pdf_view'], [
            $meta['pdf_var'] => $record,
            'signatory_name' => $signatoryName,
            'signatory_position' => $signatoryPosition,
        ]);

        $filename = str_replace(['/', '\\', ' '], '_', $meta['label'].'_'.$record->registration_number.'_'.date('Y-m-d').'.pdf');
        $path = $meta['pdf_root'].'/'.$filename;
        $fullPath = storage_path('app/private/'.$path);

        if (! file_exists(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0755, true);
        }

        $pdf->save($fullPath);
        $record->update(['pdf_file_path' => $path]);

        if (! $silent) {
            session()->flash('success', 'PDF berhasil dibuat. Gunakan tautan PDF untuk mengunduh.');
            $this->resetPage();
        }
    }

    public function exportReport(): StreamedResponse
    {
        $this->authorizeLetter('view_any');

        $meta = $this->meta();
        $records = $this->listQuery()->orderByDesc('start_date')->get();

        $pdf = Pdf::loadView('pdf.staff-letters-report', [
            'type' => $this->type,
            'title' => 'Rekap '.$meta['title'],
            'records' => $records,
            'from' => $this->filterFrom,
            'to' => $this->filterTo,
            'status' => $this->filterStatus,
            'generated_at' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $filename = 'Rekap_'.str_replace(' ', '_', $meta['label']).'_'.now()->format('Ymd_His').'.pdf';

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
        }, $filename);
    }

    public function openUpload(int $id, string $kind): void
    {
        $this->authorizeLetter('update');
        abort_unless(in_array($kind, ['signed', 'visit'], true), 404);

        $record = $this->findRecord($id);

        $this->uploadingId = $id;
        $this->uploadKind = $kind;
        $this->uploadFile = null;
        $this->completionBukti = [];
        $this->completionBuktiUploads = [];

        if ($kind === 'visit' && $this->type === 'dinas') {
            $this->completionBukti = collect($record->bukti_realisasi ?: [])
                ->filter(fn ($row) => is_array($row))
                ->map(fn ($row) => [
                    'nama_dokumen' => (string) ($row['nama_dokumen'] ?? ''),
                    'nominal' => (float) ($row['nominal'] ?? 0),
                    'keterangan' => (string) ($row['keterangan'] ?? ''),
                    'foto_bukti' => $row['foto_bukti'] ?? null,
                ])
                ->values()
                ->all();

            if ($this->completionBukti === []) {
                $this->addCompletionBukti();
            }
        }

        $this->resetValidation();
    }

    public function cancelUpload(): void
    {
        $this->reset(['uploadingId', 'uploadFile', 'uploadKind', 'completionBukti', 'completionBuktiUploads']);
        $this->resetValidation();
    }

    public function saveUpload(): void
    {
        $this->authorizeLetter('update');

        abort_unless($this->uploadingId !== null, 404);
        abort_unless(in_array($this->uploadKind, ['signed', 'visit'], true), 404);

        $record = $this->findRecord($this->uploadingId);
        $meta = $this->meta();
        $completing = $this->uploadKind === 'visit';

        if ($record->status === 'selesai') {
            $this->addError('uploadFile', 'Surat yang sudah selesai tidak dapat diubah.');

            return;
        }

        $requiresUpload = ! $completing || ! $record->signed_file_path;

        $rules = [
            'uploadFile' => [
                $requiresUpload ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:10240',
            ],
        ];

        $messages = [
            'uploadFile.required' => $completing
                ? 'Arsip surat bertanda tangan wajib diunggah untuk menyelesaikan surat.'
                : 'File wajib dipilih.',
            'uploadFile.mimes' => 'File harus PDF, JPG, PNG, atau WebP.',
            'uploadFile.max' => 'Ukuran file maksimal 10 MB.',
        ];

        if ($completing && $this->type === 'dinas') {
            $rules['completionBukti.*.nama_dokumen'] = 'nullable|string|max:255';
            $rules['completionBukti.*.nominal'] = 'nullable|numeric|min:0';
            $rules['completionBukti.*.keterangan'] = 'nullable|string|max:1000';
            $rules['completionBuktiUploads.*'] = 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240';
        }

        $this->validate($rules, $messages);

        if ($this->uploadKind === 'signed') {
            $path = PanelFiles::storeOptimized($this->uploadFile, $meta['signed_dir'], 'local', 1600, 80);
            $oldPath = $record->signed_file_path;
            $record->update(['signed_file_path' => $path]);

            if ($oldPath && $oldPath !== $path) {
                PanelFiles::delete($oldPath);
            }

            $this->notifyLetterParticipants(
                $record,
                'Surat '.$meta['label'].' siap',
                'Surat '.$record->registration_number.' sudah ditandatangani dan perlu Anda selesaikan.',
            );
            session()->flash('success', 'Arsip surat bertanda tangan berhasil diunggah.');
        } else {
            $updates = ['status' => 'selesai'];

            if ($this->uploadFile) {
                $path = PanelFiles::storeOptimized($this->uploadFile, $meta['visit_dir'], 'local', 1600, 80);
                $oldPath = $record->visit_file_path;
                $updates['visit_file_path'] = $path;

                if (! $record->signed_file_path) {
                    $updates['signed_file_path'] = $path;
                }

                if ($oldPath && $oldPath !== $path) {
                    PanelFiles::delete($oldPath);
                }
            }

            if ($this->type === 'dinas') {
                $cleanBukti = [];
                foreach ($this->completionBukti as $idx => $item) {
                    $nama = trim((string) ($item['nama_dokumen'] ?? ''));
                    $nominal = $item['nominal'] ?? '';
                    $foto = $item['foto_bukti'] ?? null;

                    if (! empty($this->completionBuktiUploads[$idx])) {
                        $foto = PanelFiles::storeOptimized($this->completionBuktiUploads[$idx], 'business-travel-proof', 'local', 1600, 80);
                    }

                    if ($nama === '' && ($nominal === '' || (float) $nominal <= 0) && ! $foto) {
                        continue;
                    }

                    $cleanBukti[] = [
                        'nama_dokumen' => $nama,
                        'nominal' => is_numeric($nominal) ? (float) $nominal : 0,
                        'keterangan' => trim((string) ($item['keterangan'] ?? '')),
                        'foto_bukti' => $foto,
                    ];
                }
                $updates['bukti_realisasi'] = $cleanBukti;
            }

            $record->update($updates);
            session()->flash('success', 'Arsip kunjungan diunggah dan surat ditandai selesai.');
        }

        $this->cancelUpload();
    }

    private function notifyLetterParticipants(Model $record, string $title, string $message): void
    {
        $mainEmployeeId = $this->type === 'tugas'
            ? $record->assigning_employee_id
            : $record->employee_id;

        $additionalIds = is_array($record->additional_employee_ids) ? $record->additional_employee_ids : [];
        $allIds = array_values(array_unique(array_filter(array_map('intval', array_merge([$mainEmployeeId], $additionalIds)))));

        if ($allIds === []) {
            return;
        }

        $service = app(NotificationService::class);
        $url = route('panel.user.letters.index', ['type' => $this->type]);

        foreach (Employee::query()->whereIn('id', $allIds)->get() as $employee) {
            $service->sendToEmployee($employee, 'surat', $title, $message, $url, 'document-text');
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeLetter('delete');

        $this->findRecord($id);
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        $this->authorizeLetter('delete');

        abort_unless($this->deletingId !== null, 404);

        $record = $this->findRecord($this->deletingId);

        if ($record->status === 'selesai' || $record->signed_file_path || $record->visit_file_path) {
            session()->flash('error', 'Surat yang sudah ditandatangani atau selesai tidak dapat dihapus.');

            return;
        }

        try {
            $record->delete();
            session()->flash('success', $this->meta()['label'].' berhasil dipindahkan ke sampah.');
        } catch (QueryException) {
            session()->flash('error', 'Surat tidak bisa dihapus karena masih dipakai data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function restore(int $id): void
    {
        $this->authorizeLetter('delete');
        $record = $this->findRecord($id, withTrashed: true);
        $record->restore();
        session()->flash('success', $this->meta()['label'].' berhasil dipulihkan.');
    }

    public function forceDelete(int $id): void
    {
        $this->authorizeLetter('delete');
        $record = $this->findRecord($id, withTrashed: true);

        $files = array_filter([
            $record->pdf_file_path,
            $record->signed_file_path,
            $record->visit_file_path,
        ]);

        try {
            $record->forceDelete();
            foreach ($files as $file) {
                PanelFiles::delete($file);
            }
            session()->flash('success', $this->meta()['label'].' berhasil dihapus permanen.');
        } catch (QueryException) {
            session()->flash('error', 'Surat tidak bisa dihapus permanen karena masih dipakai data lain.');
        }
    }

    public function render(): View
    {
        $this->authorizeLetter('view_any');

        $meta = $this->meta();

        $shsLocationOptions = [];
        if ($this->type === 'dinas' && ! empty($this->form['shs_category'])) {
            $locations = MasterStandarHargaSatuan::query()
                ->where('category', $this->form['shs_category'])
                ->distinct()
                ->pluck('location');

            $grouped = [];
            foreach ($locations as $loc) {
                $base = preg_match('/^ZONA\s+[IVXLCDM]+/i', (string) $loc, $m) ? strtoupper($m[0]) : (string) $loc;
                if (! isset($grouped[$base]) || strlen((string) $loc) > strlen((string) $grouped[$base])) {
                    $grouped[$base] = (string) $loc;
                }
            }
            $shsLocationOptions = array_combine(array_values($grouped), array_values($grouped)) ?: [];
        }

        $sharedData = [
            'type' => $this->type,
            'meta' => $meta,
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id'),
            'employeePositionMap' => Employee::query()->pluck('employee_position_id', 'id')->all(),
            'signatories' => Employee::getSignatoryEmployees(),
            'positions' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'id'),
            'shsCategories' => self::SHS_CATEGORIES,
            'shsLocationOptions' => $shsLocationOptions,
            'canCreate' => $this->hasLetterPermission('create'),
            'canUpdate' => $this->hasLetterPermission('update'),
            'canDelete' => $this->hasLetterPermission('delete'),
        ];

        if ($this->formPage) {
            return view('livewire.panel.staff-letters.form', $sharedData);
        }

        return view('livewire.panel.staff-letters.index', $sharedData + [
            'items' => $this->listQuery()
                ->orderByDesc('start_date')
                ->paginate($this->perPageCount()),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'uploading' => $this->uploadingId !== null ? $this->findRecord($this->uploadingId) : null,
            'viewing' => $this->viewingId !== null ? $this->findRecord($this->viewingId, withTrashed: true) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        return match ($this->type) {
            'tugas' => [
                'label' => 'Surat Tugas',
                'title' => 'Surat Tugas',
                'description' => 'Kelola surat tugas pegawai, cetak PDF, dan arsipkan hasilnya.',
                'model' => EmployeeAssignmentLetter::class,
                'search' => ['registration_number', 'task'],
                'pdf_view' => 'pdf.assignment-letter',
                'pdf_var' => 'assignment',
                'pdf_root' => 'assignment_letters',
                'signed_dir' => 'assignment_letters_signed',
                'visit_dir' => 'assignment_letters_complete',
                'columns' => [
                    ['field' => 'registration_number', 'label' => 'Nomor', 'primary' => true],
                    ['field' => 'assigningEmployee.name', 'label' => 'Pegawai'],
                    ['field' => 'task', 'label' => 'Tugas', 'muted' => true],
                    ['field' => 'start_date', 'label' => 'Mulai', 'type' => 'date'],
                    ['field' => 'end_date', 'label' => 'Selesai', 'type' => 'date'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => $this->statuses()],
                ],
                'fields' => [
                    self::text('registration_number', 'Nomor Surat Tugas', true),
                    self::date('start_date', 'Tanggal Mulai', true),
                    self::date('end_date', 'Tanggal Selesai', true),
                    self::employee('assigning_employee_id', 'Pegawai Ditugaskan'),
                    self::position('employee_position_id', 'Jabatan'),
                    self::textarea('task', 'Deskripsi Tugas', true),
                    self::textarea('description', 'Keterangan Tambahan'),
                    self::toggle('is_manual_signatory', 'Input Manual Penandatangan', false),
                    self::employee('signatory_employee_id', 'Penandatangan (Pegawai)', false),
                    self::text('signatory_name', 'Nama Penandatangan (Manual)'),
                    self::text('signatory_position', 'Jabatan Penandatangan (Manual)'),
                ],
            ],
            default => [
                'label' => 'Perjalanan Dinas',
                'title' => 'Perjalanan Dinas',
                'description' => 'Kelola surat perjalanan dinas, kalkulasi SHS otomatis, bukti realisasi, dan arsip TTD.',
                'model' => EmployeeBusinessTravelLetter::class,
                'search' => ['registration_number', 'destination', 'purpose_of_trip'],
                'pdf_view' => 'pdf.business-travel-letter',
                'pdf_var' => 'travel',
                'pdf_root' => 'business_travel_letters',
                'signed_dir' => 'business_travel_letters_signed',
                'visit_dir' => 'business_travel_letters_complete',
                'columns' => [
                    ['field' => 'registration_number', 'label' => 'Nomor', 'primary' => true],
                    ['field' => 'employee.name', 'label' => 'Pegawai'],
                    ['field' => 'destination', 'label' => 'Tujuan'],
                    ['field' => 'start_date', 'label' => 'Berangkat', 'type' => 'date'],
                    ['field' => 'end_date', 'label' => 'Kembali', 'type' => 'date'],
                    ['field' => 'total_cost', 'label' => 'Biaya', 'type' => 'money'],
                    ['field' => 'status', 'label' => 'Status', 'type' => 'map', 'map' => $this->statuses()],
                ],
                'fields' => [
                    self::text('registration_number', 'Nomor Surat (SPD)', true),
                    self::text('pasal', 'Pasal / Dasar Hukum'),
                    self::date('start_date', 'Tanggal Berangkat', true),
                    self::date('end_date', 'Tanggal Kembali', true),
                    self::employee('employee_id', 'Pegawai Utama'),
                    self::text('destination', 'Kota / Tempat Tujuan', true),
                    self::textarea('destination_detail', 'Detail Alamat Destinasi'),
                    self::textarea('purpose_of_trip', 'Maksud Perjalanan', true),
                    self::text('shs_category', 'Kategori SHS'),
                    self::text('shs_location', 'Zona / Wilayah SHS'),
                    self::textarea('description', 'Keterangan Tambahan'),
                    self::toggle('is_manual_signatory', 'Input Manual Penandatangan', false),
                    self::employee('signatory_employee_id', 'Penandatangan (Pegawai)', false),
                    self::text('signatory_name', 'Nama Penandatangan (Manual)'),
                    self::text('signatory_position', 'Jabatan Penandatangan (Manual)'),
                ],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    private function statuses(): array
    {
        return [
            'on progress' => 'Berlangsung',
            'selesai' => 'Selesai',
        ];
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        return $model::query()
            ->when($this->trashed === 'with', fn (Builder $q) => $q->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->when($this->filterStatus !== '', fn (Builder $q) => $q->where('status', $this->filterStatus))
            ->when($this->filterFrom !== '', fn (Builder $q) => $q->whereDate('start_date', '>=', $this->filterFrom))
            ->when($this->filterTo !== '', fn (Builder $q) => $q->whereDate('end_date', '<=', $this->filterTo))
            ->when($this->search !== '', function (Builder $query) use ($meta): void {
                $term = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($meta, $term): void {
                    foreach ($meta['search'] as $field) {
                        $query->orWhere($field, 'like', $term);
                    }
                });
            });
    }

    private function hasLetterPermission(string $action): bool
    {
        $resource = $this->type === 'tugas'
            ? 'employee_assignment_letter'
            : 'employee_business_travel_letter';

        return PanelContext::allows(Auth::user(), "{$action}_{$resource}");
    }

    private function authorizeLetter(string $action): void
    {
        abort_unless($this->hasLetterPermission($action), 403);
    }

    private function findRecord(int $id, bool $withTrashed = false): Model
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $query = $withTrashed ? $model::withTrashed() : $model::query();
        $record = $query->find($id);

        abort_unless($record, 404);

        return $record;
    }

    /**
     * @return array<string, mixed>
     */
    private static function text(string $name, string $label, bool $required = false): array
    {
        return ['name' => $name, 'type' => 'text', 'label' => $label, 'rules' => ($required ? 'required' : 'nullable').'|string|max:255'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function textarea(string $name, string $label, bool $required = false): array
    {
        return ['name' => $name, 'type' => 'textarea', 'label' => $label, 'rules' => ($required ? 'required' : 'nullable').'|string|max:5000'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function date(string $name, string $label, bool $required = false): array
    {
        return ['name' => $name, 'type' => 'date', 'label' => $label, 'rules' => ($required ? 'required' : 'nullable').'|date'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function employee(string $name, string $label, bool $required = true): array
    {
        return ['name' => $name, 'type' => 'employee', 'label' => $label, 'rules' => ($required ? 'required' : 'nullable').'|integer|exists:employees,id'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function position(string $name, string $label, bool $required = true): array
    {
        return ['name' => $name, 'type' => 'position', 'label' => $label, 'rules' => ($required ? 'required' : 'nullable').'|integer|exists:master_employee_positions,id'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function toggle(string $name, string $label, bool $default = true): array
    {
        return ['name' => $name, 'type' => 'toggle', 'label' => $label, 'default' => $default, 'rules' => 'boolean'];
    }
}
