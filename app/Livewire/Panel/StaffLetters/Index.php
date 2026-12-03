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
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Manajemen surat tugas dan perjalanan dinas untuk panel kepegawaian:
 * buat/ubah surat, hitung biaya SHS, cetak PDF, unggah arsip TTD,
 * dan selesaikan kunjungan.
 */
#[Layout('layouts.panel')]
#[Title('Surat Resmi')]
class Index extends Component
{
    use WithFileUploads;
    use HasPerPage;
    use WithPagination;

    public string $type = 'tugas';

    public bool $formPage = false;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $statusFilter = '';

    #[Url(except: '')]
    public string $employeeFilter = '';

    #[Url(except: '')]
    public string $positionFilter = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    #[Url(except: '')]
    public string $trashed = '';

    /** @var array<int, int> */
    public array $selected = [];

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

    public $signedFile;

    public bool $registrationNumberEditable = false;

    public bool $showForm = false;
    public ?int $editingId = null;

    public ?int $deletingId = null;
    public ?int $uploadingId = null;
    public string $uploadKind = 'signed';
    public $uploadFile;

    public ?int $detailId = null;
    public bool $showDetail = false;

    public bool $showReport = false;
    /** @var array<string, mixed> */
    public array $reportForm = [];

    public function mount(string $type, ?int $letter = null): void
    {
        abort_unless(in_array($type, ['tugas', 'dinas'], true), 404);

        $this->type = $type;
        $this->authorizeLetter('view_any');
        $this->trashed = in_array($this->trashed, ['with', 'only'], true) ? $this->trashed : '';
        $this->reportForm = [
            'date_from' => '',
            'date_until' => '',
            'employee_id' => '',
        ];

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

    public function updated(string $property, mixed $value = null): void
    {
        if (in_array($property, ['search', 'statusFilter', 'employeeFilter', 'positionFilter', 'dateFrom', 'dateTo', 'trashed'], true)) {
            $this->resetPage();
        }

        if ($property === 'form.is_manual_signatory') {
            $this->clearUnusedSignatoryFields((bool) $value);
        }

        if ($this->type === 'dinas' && $property === 'form.shs_category') {
            $this->form['shs_location'] = '';

            foreach ($this->additionalEmployees as $index => $row) {
                $this->additionalEmployees[$index]['pocket_money_cost'] = 0;
            }
        }

        if (str_starts_with($property, 'form.') || str_starts_with($property, 'additionalEmployees') || str_starts_with($property, 'buktiRealisasi')) {
            $this->syncDerivedData();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'employeeFilter', 'positionFilter', 'dateFrom', 'dateTo', 'trashed']);
        $this->perPage = '10';
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeLetter('create');

        $this->editingId = null;
        $this->form = [
            'registration_number' => $this->type === 'tugas'
                ? LetterNumberService::generateAssignmentNumber()
                : LetterNumberService::generateBusinessTravelNumber(),
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
            'status' => 'on progress',
            'is_manual_signatory' => false,
        ];

        foreach ($this->meta()['fields'] as $field) {
            if (! array_key_exists($field['name'], $this->form)) {
                $this->form[$field['name']] = $field['default'] ?? '';
            }
        }

        if ($this->type === 'dinas') {
            $this->form['accommodation_reserve_cost'] = 0;
            $this->form['pocket_money_cost'] = 0;
            $this->form['total_cost'] = 0;
            $this->form['trip_duration_days'] = 1;
            $this->form['total_employees'] = 0;
            $this->form['business_trip_expenses'] = 0;
        }

        $this->additionalEmployees = [];
        $this->buktiRealisasi = [];
        $this->buktiUploads = [];
        $this->signedFile = null;
        $this->registrationNumberEditable = false;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeLetter('update');

        $record = $this->findRecord($id);

        if ($record->status === 'selesai') {
            session()->flash('error', 'Surat yang sudah selesai tidak dapat diubah.');

            if ($this->formPage) {
                $this->redirectRoute(PanelContext::routeName('staff-letters.index'), ['type' => $this->type], navigate: false);
            }

            return;
        }

        $this->editingId = $id;
        $this->form = [];

        foreach ($this->meta()['fields'] as $field) {
            $value = $record->getAttribute($field['name']);

            if ($field['type'] === 'date' && $value) {
                $value = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value;
            }

            $this->form[$field['name']] = $value;
        }

        if ($this->type === 'tugas' && blank($this->form['employee_position_id'] ?? null)) {
            $employeeId = (int) ($this->form['assigning_employee_id'] ?? 0);

            if ($employeeId > 0) {
                $this->form['employee_position_id'] = Employee::query()->find($employeeId)?->employee_position_id;
            }
        }

        $this->form['is_manual_signatory'] = blank($record->signatory_employee_id) && filled($record->signatory_name);

        $this->additionalEmployees = collect($record->additional_employees_detail ?: [])
            ->filter(fn ($row) => is_array($row) && ! empty($row['employee_id']))
            ->map(fn ($row) => [
                'employee_id' => (string) $row['employee_id'],
                'position' => (string) ($row['position'] ?? ''),
                'pocket_money_cost' => (float) ($row['pocket_money_cost'] ?? 0),
            ])
            ->values()
            ->all();

        if ($this->additionalEmployees === [] && ! empty($record->additional_employee_ids)) {
            $this->additionalEmployees = collect($record->additional_employee_ids)
                ->map(fn ($employeeId) => [
                    'employee_id' => (string) $employeeId,
                    'position' => (string) (Employee::query()->with('position')->find($employeeId)?->position?->name ?? ''),
                    'pocket_money_cost' => 0,
                ])
                ->all();
        }

        $this->buktiRealisasi = collect($record->bukti_realisasi ?: [])
            ->filter(fn ($row) => is_array($row))
            ->map(fn ($row) => [
                'nama_dokumen' => (string) ($row['nama_dokumen'] ?? ''),
                'nominal' => (float) ($row['nominal'] ?? 0),
                'keterangan' => (string) ($row['keterangan'] ?? ''),
                'foto_bukti' => (string) ($row['foto_bukti'] ?? ''),
            ])
            ->values()
            ->all();

        $this->buktiUploads = [];
        $this->signedFile = null;
        $this->registrationNumberEditable = false;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function toggleRegistrationNumberEdit(): void
    {
        $this->registrationNumberEditable = ! $this->registrationNumberEditable;
    }

    public function closeForm(): void
    {
        if ($this->formPage) {
            $this->redirectRoute(PanelContext::routeName('staff-letters.index'), ['type' => $this->type], navigate: false);

            return;
        }

        $this->reset(['showForm', 'editingId', 'form', 'additionalEmployees', 'buktiRealisasi', 'buktiUploads', 'signedFile']);
        $this->resetValidation();
    }

    public function addAdditional(): void
    {
        $this->additionalEmployees[] = [
            'employee_id' => '',
            'position' => '',
            'pocket_money_cost' => 0,
        ];
    }

    public function removeAdditional(int $index): void
    {
        unset($this->additionalEmployees[$index]);
        $this->additionalEmployees = array_values($this->additionalEmployees);
        $this->syncDerivedData();
    }

    public function addBukti(): void
    {
        $this->buktiRealisasi[] = [
            'nama_dokumen' => '',
            'nominal' => 0,
            'keterangan' => '',
            'foto_bukti' => '',
        ];
    }

    public function removeBukti(int $index): void
    {
        $existing = $this->buktiRealisasi[$index]['foto_bukti'] ?? null;

        if ($existing) {
            PanelFiles::delete($existing);
        }

        unset($this->buktiRealisasi[$index], $this->buktiUploads[$index]);
        $this->buktiRealisasi = array_values($this->buktiRealisasi);
        $this->buktiUploads = array_values($this->buktiUploads);
    }

    public function addCompletionBukti(): void
    {
        $this->completionBukti[] = [
            'nama_dokumen' => '',
            'nominal' => 0,
            'keterangan' => '',
            'foto_bukti' => '',
        ];
    }

    public function removeCompletionBukti(int $index): void
    {
        unset($this->completionBukti[$index], $this->completionBuktiUploads[$index]);
        $this->completionBukti = array_values($this->completionBukti);
        $this->completionBuktiUploads = array_values($this->completionBuktiUploads);
    }

    public function save(): void
    {
        $this->authorizeLetter($this->editingId !== null ? 'update' : 'create');

        $meta = $this->meta();

        foreach ($meta['fields'] as $field) {
            if (! in_array($field['type'], ['toggle', 'number'], true) && (($this->form[$field['name']] ?? null) === '')) {
                $this->form[$field['name']] = null;
            }
        }

        $rules = [];
        $attributes = [];

        foreach ($meta['fields'] as $field) {
            $rules['form.'.$field['name']] = $field['rules'];
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $rules['form.end_date'] = 'required|date|after_or_equal:form.start_date';
        $rules['form.registration_number'] = 'required|string|max:255';
        $rules['additionalEmployees.*.employee_id'] = 'nullable|integer|exists:employees,id';
        $rules['additionalEmployees.*.position'] = 'nullable|string|max:255';
        $rules['additionalEmployees.*.pocket_money_cost'] = 'nullable|numeric|min:0';
        $rules['buktiRealisasi.*.nama_dokumen'] = 'nullable|string|max:255';
        $rules['buktiRealisasi.*.nominal'] = 'nullable|numeric|min:0';
        $rules['buktiRealisasi.*.keterangan'] = 'nullable|string|max:1000';
        $rules['buktiUploads.*'] = 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240';
        $rules['signedFile'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240';

        $this->validate($rules, [
            'form.end_date.after_or_equal' => $this->type === 'dinas'
                ? 'Tanggal kembali tidak boleh lebih awal dari tanggal berangkat.'
                : 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'form.end_date.required' => $this->type === 'dinas'
                ? 'Tanggal kembali wajib diisi.'
                : 'Tanggal selesai wajib diisi.',
        ], $attributes);

        $this->clearUnusedSignatoryFields((bool) ($this->form['is_manual_signatory'] ?? false));

        if ($this->type === 'tugas') {
            $this->form['additional_employees_detail'] = array_values(array_map(fn ($row) => [
                'employee_id' => (int) $row['employee_id'],
                'position' => $row['position'] ?: null,
            ], array_filter($this->additionalEmployees, fn ($row) => ! empty($row['employee_id']))));
            $this->form['additional_employee_ids'] = array_values(array_map(fn ($row) => (int) $row['employee_id'], array_filter($this->additionalEmployees, fn ($row) => ! empty($row['employee_id']))));
        }

        if ($this->type === 'dinas') {
            $this->recalculateTravel();

            $this->form['additional_employees_detail'] = array_values(array_map(fn ($row) => [
                'employee_id' => (int) $row['employee_id'],
                'position' => $row['position'] ?: null,
                'pocket_money_cost' => (float) ($row['pocket_money_cost'] ?? 0),
            ], array_filter($this->additionalEmployees, fn ($row) => ! empty($row['employee_id']))));
            $this->form['additional_employee_ids'] = array_values(array_map(fn ($row) => (int) $row['employee_id'], array_filter($this->additionalEmployees, fn ($row) => ! empty($row['employee_id']))));

            foreach ($this->buktiRealisasi as $index => $row) {
                if (blank($row['nama_dokumen'] ?? null) && blank($row['foto_bukti'] ?? null) && empty($this->buktiUploads[$index])) {
                    continue;
                }

                if (! empty($this->buktiUploads[$index])) {
                    $this->buktiRealisasi[$index]['foto_bukti'] = $this->buktiUploads[$index]->store('business-travel-proof', 'public');
                }

                $this->buktiRealisasi[$index]['nominal'] = (float) ($row['nominal'] ?? 0);
            }

            $this->form['bukti_realisasi'] = array_values(array_filter($this->buktiRealisasi, fn ($row) => filled($row['nama_dokumen'] ?? null) || filled($row['foto_bukti'] ?? null)));
        }

        if ($this->signedFile) {
            $this->form['signed_file_path'] = $this->signedFile->store($meta['signed_dir'], 'local');
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];
        $oldSigned = null;

        if ($this->editingId !== null) {
            $record = $this->findRecord($this->editingId);
            $oldSigned = $record->signed_file_path;

            if ($record->status === 'selesai') {
                session()->flash('error', 'Surat yang sudah selesai tidak dapat diubah.');

                return;
            }

            $record->update($this->form);

            if ($this->signedFile && $oldSigned && $oldSigned !== $record->signed_file_path) {
                PanelFiles::delete($oldSigned);
            }

            $message = $meta['label'].' berhasil diperbarui.';
        } else {
            $this->form['users_id'] = Auth::id();
            $this->form['status'] = 'on progress';
            $model::create($this->form);
            $message = $meta['label'].' berhasil dibuat.';
        }

        $this->forgetStatsCache();
        session()->flash('success', $message);

        if ($this->formPage) {
            $this->redirectRoute(PanelContext::routeName('staff-letters.index'), ['type' => $this->type], navigate: false);

            return;
        }

        $this->closeForm();
        $this->resetPage();
    }

    public function generatePdf(int $id): void
    {
        $this->authorizeLetter('view');

        $record = $this->findRecord($id);
        $this->ensurePdfPath($record);

        $this->forgetStatsCache();
        session()->flash('success', 'PDF berhasil dibuat. Gunakan tombol PDF untuk mengunduh.');
    }

    public function downloadPdf(int $id)
    {
        $this->authorizeLetter('view');

        $record = $this->findRecord($id);
        $path = $this->ensurePdfPath($record);
        $fullPath = $this->pdfStoragePath($path);

        abort_unless($fullPath && file_exists($fullPath), 404);

        $filename = str_replace(['/', '\\', ' '], '_', $this->meta()['label'].'_'.$record->registration_number.'_'.date('Y-m-d').'.pdf');

        return response()->download($fullPath, $filename);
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
                    'foto_bukti' => (string) ($row['foto_bukti'] ?? ''),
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
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ];

        $messages = [
            'uploadFile.required' => $completing
                ? 'Arsip surat bertanda tangan wajib diunggah untuk menyelesaikan surat.'
                : 'File wajib dipilih.',
            'uploadFile.mimes' => 'File harus PDF, JPG, atau PNG.',
            'uploadFile.max' => 'Ukuran file maksimal 10 MB.',
        ];

        if ($completing && $this->type === 'dinas') {
            $rules['completionBukti.*.nama_dokumen'] = 'nullable|string|max:255';
            $rules['completionBukti.*.nominal'] = 'nullable|numeric|min:0';
            $rules['completionBukti.*.keterangan'] = 'nullable|string|max:1000';
            $rules['completionBuktiUploads.*'] = 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240';
        }

        $this->validate($rules, $messages);

        if ($this->uploadFile) {
            $oldPath = $record->signed_file_path;
            $record->signed_file_path = $this->uploadFile->store($meta['signed_dir'], 'local');

            if ($oldPath && $oldPath !== $record->signed_file_path) {
                PanelFiles::delete($oldPath);
            }

            $this->notifySignedUpload($record);
        }

        if ($completing) {
            if ($this->type === 'dinas') {
                $rows = [];

                foreach ($this->completionBukti as $index => $row) {
                    if (blank($row['nama_dokumen'] ?? null) && blank($row['foto_bukti'] ?? null) && empty($this->completionBuktiUploads[$index])) {
                        continue;
                    }

                    if (! empty($this->completionBuktiUploads[$index])) {
                        $row['foto_bukti'] = $this->completionBuktiUploads[$index]->store('business-travel-proof', 'public');
                    }

                    $row['nominal'] = (float) ($row['nominal'] ?? 0);
                    $rows[] = $row;
                }

                $record->bukti_realisasi = $rows;
            }

            $record->status = 'selesai';
            $record->save();

            session()->flash('success', 'Surat berhasil diselesaikan.');
        } else {
            $record->save();
            session()->flash('success', 'Arsip surat bertanda tangan berhasil diunggah.');
        }

        $this->forgetStatsCache();
        $this->cancelUpload();
    }

    public function openDetail(int $id): void
    {
        $this->authorizeLetter('view');

        $this->findRecord($id);
        $this->detailId = $id;
        $this->showDetail = true;
    }

    public function closeDetail(): void
    {
        $this->reset(['showDetail', 'detailId']);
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

        $files = array_filter([
            $record->pdf_file_path,
            $record->signed_file_path,
            $record->visit_file_path,
        ]);

        try {
            $record->delete();

            foreach ($files as $file) {
                PanelFiles::delete($file);
            }

            $this->forgetStatsCache();
            session()->flash('success', $this->meta()['label'].' berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Surat tidak bisa dihapus karena masih dipakai data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function bulkDelete(): void
    {
        $this->authorizeLetter('delete');

        if ($this->selected === []) {
            return;
        }

        $meta = $this->meta();
        $model = $meta['model'];
        $deleted = 0;
        $skipped = 0;

        foreach ($model::query()->withTrashed()->whereIn('id', $this->selected)->get() as $record) {
            if ($record->trashed() || $record->status === 'selesai' || $record->signed_file_path || $record->visit_file_path) {
                $skipped++;
                continue;
            }

            $pdf = $record->pdf_file_path;
            $record->delete();

            if ($pdf) {
                PanelFiles::delete($pdf);
            }

            $deleted++;
        }

        $this->selected = [];
        $this->forgetStatsCache();
        session()->flash('success', $deleted.' surat dihapus'.($skipped > 0 ? ', '.$skipped.' dilewati karena sudah ditandatangani/selesai' : '').'.');
    }

    public function bulkRestore(): void
    {
        $this->authorizeLetter('delete');

        if ($this->selected === []) {
            return;
        }

        $meta = $this->meta();
        $model = $meta['model'];
        $model::withTrashed()->whereIn('id', $this->selected)->restore();
        $this->selected = [];
        $this->forgetStatsCache();
        session()->flash('success', 'Surat terpilih dipulihkan.');
    }

    public function bulkForceDelete(): void
    {
        $this->authorizeLetter('delete');

        if ($this->selected === []) {
            return;
        }

        $meta = $this->meta();
        $model = $meta['model'];

        foreach ($model::withTrashed()->whereIn('id', $this->selected)->get() as $record) {
            $files = array_filter([$record->pdf_file_path, $record->signed_file_path, $record->visit_file_path]);
            $record->forceDelete();

            foreach ($files as $file) {
                PanelFiles::delete($file);
            }
        }

        $this->selected = [];
        $this->forgetStatsCache();
        session()->flash('success', 'Surat terpilih dihapus permanen.');
    }

    public function restoreRecord(int $id): void
    {
        $this->authorizeLetter('delete');

        $this->findRecord($id)->restore();
        $this->forgetStatsCache();
        session()->flash('success', 'Surat berhasil dipulihkan.');
    }

    public function forceDeleteRecord(int $id): void
    {
        $this->authorizeLetter('delete');

        $record = $this->findRecord($id);
        $files = array_filter([$record->pdf_file_path, $record->signed_file_path, $record->visit_file_path]);
        $record->forceDelete();

        foreach ($files as $file) {
            PanelFiles::delete($file);
        }

        $this->forgetStatsCache();
        session()->flash('success', 'Surat berhasil dihapus permanen.');
    }

    public function openReport(): void
    {
        $this->reportForm = [
            'date_from' => '',
            'date_until' => '',
            'employee_id' => '',
        ];
        $this->showReport = true;
    }

    public function closeReport(): void
    {
        $this->reset('showReport');
    }

    public function render(): View
    {
        $this->authorizeLetter($this->formPage ? ($this->editingId !== null ? 'update' : 'create') : 'view_any');

        $meta = $this->meta();
        $editingRecord = $this->editingId !== null ? $this->findRecord($this->editingId) : null;

        $data = [
            'meta' => $meta,
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id'),
            'signatories' => Employee::getSignatoryEmployees(),
            'positions' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'id'),
            'employeePositionMap' => Employee::query()->pluck('employee_position_id', 'id'),
            'editingRecord' => $editingRecord,
            'canCreate' => $this->hasLetterPermission('create'),
            'canUpdate' => $this->hasLetterPermission('update'),
            'canDelete' => $this->hasLetterPermission('delete'),
        ];

        if ($this->formPage) {
            return view('livewire.panel.staff-letters.form', $data);
        }

        return view('livewire.panel.staff-letters.index', array_merge($data, [
            'items' => $this->listQuery()->orderByDesc('start_date')->paginate($this->perPageCount()),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'uploading' => $this->uploadingId !== null ? $this->findRecord($this->uploadingId) : null,
            'detail' => $this->detailId !== null ? $this->findRecord($this->detailId) : null,
            'stats' => $this->stats(),
            'shsLocations' => $this->type === 'dinas' ? $this->shsLocationOptions() : [],
        ]));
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
                'search' => ['registration_number', 'task', 'description'],
                'pdf_view' => 'pdf.assignment-letter',
                'pdf_var' => 'assignment',
                'pdf_root' => 'assignment_letters',
                'signed_dir' => 'assignment_letters_signed',
                'visit_dir' => 'assignment_letters_complete',
                'report_route' => 'report.assignment-letters',
                'fields' => [
                    self::text('registration_number', 'Nomor Surat Tugas', true),
                    self::date('start_date', 'Tanggal Mulai', true),
                    self::date('end_date', 'Tanggal Selesai', true),
                    self::employee('assigning_employee_id', 'Pegawai Ditugaskan'),
                    self::position('employee_position_id', 'Jabatan'),
                    self::textarea('task', 'Deskripsi Tugas', true),
                    self::textarea('description', 'Keterangan Tambahan'),
                    self::toggle('is_manual_signatory', 'Input Manual Penandatangan', false),
                    self::select('signatory_employee_id', 'Penandatangan (Pegawai)', fn () => Employee::getSignatoryEmployees()),
                    self::text('signatory_name', 'Nama Penandatangan (Manual)'),
                    self::text('signatory_position', 'Jabatan Penandatangan (Manual)'),
                ],
            ],
            default => [
                'label' => 'Perjalanan Dinas',
                'title' => 'Perjalanan Dinas',
                'description' => 'Kelola surat perjalanan dinas, hitung biaya SHS, cetak PDF, dan arsipkan hasilnya.',
                'model' => EmployeeBusinessTravelLetter::class,
                'search' => ['registration_number', 'destination', 'purpose_of_trip'],
                'pdf_view' => 'pdf.business-travel-letter',
                'pdf_var' => 'travel',
                'pdf_root' => 'business_travel_letters',
                'signed_dir' => 'business_travel_letters_signed',
                'visit_dir' => 'business_travel_letters_complete',
                'report_route' => 'report.business-travel-letters',
                'fields' => [
                    self::text('registration_number', 'Nomor Surat (SPD)', true),
                    self::text('pasal', 'Pasal / Dasar Hukum'),
                    self::date('start_date', 'Tanggal Berangkat', true),
                    self::date('end_date', 'Tanggal Kembali', true),
                    self::employee('employee_id', 'Pegawai'),
                    self::text('destination', 'Kota / Tempat Tujuan', true),
                    self::textarea('destination_detail', 'Detail Alamat Destinasi'),
                    self::textarea('purpose_of_trip', 'Maksud Perjalanan', true),
                    self::select('shs_category', 'Kategori SHS', fn () => [
                        'DALAM WILAYAH PURBALINGGA (min. 15 Km)' => 'Dalam Wilayah Purbalingga',
                        'PERJALANAN DINAS LUAR WILAYAH' => 'Perjalanan Dinas Luar Wilayah',
                        'REPRESENTASI PERJALANAN DINAS' => 'Representasi Perjalanan Dinas',
                    ], true),
                    self::select('shs_location', 'Zona / Wilayah SHS', fn () => $this->shsLocationOptions(), true),
                    self::number('accommodation_reserve_cost', 'Biaya Akomodasi & Cadangan (Total)', false, 0),
                    self::textarea('description', 'Keterangan Tambahan'),
                    self::toggle('is_manual_signatory', 'Input Manual Penandatangan', false),
                    self::select('signatory_employee_id', 'Penandatangan (Pegawai)', fn () => Employee::getSignatoryEmployees()),
                    self::text('signatory_name', 'Nama Penandatangan (Manual)'),
                    self::text('signatory_position', 'Jabatan Penandatangan (Manual)'),
                ],
            ],
        };
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];
        $employeeColumn = $this->type === 'tugas' ? 'assigning_employee_id' : 'employee_id';
        $employeeRelation = $this->type === 'tugas' ? 'assigningEmployee' : 'employee';

        $relations = [$employeeRelation, 'signatoryEmployee'];

        if ($this->type === 'tugas') {
            $relations[] = 'employeePosition';
        }

        return $model::query()
            ->with($relations)
            ->when($this->trashed === 'with', fn (Builder $query) => $query->withTrashed())
            ->when($this->trashed === 'only', fn (Builder $query) => $query->onlyTrashed())
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate('start_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate('end_date', '<=', $this->dateTo))
            ->when($this->employeeFilter !== '', fn (Builder $query) => $query->where($employeeColumn, $this->employeeFilter))
            ->when($this->type === 'tugas' && $this->positionFilter !== '', fn (Builder $query) => $query->where('employee_position_id', $this->positionFilter))
            ->when($this->search !== '', function (Builder $query) use ($meta): void {
                $term = '%'.$this->search.'%';
                $employeeRelation = $this->type === 'tugas' ? 'assigningEmployee' : 'employee';

                $query->where(function (Builder $query) use ($meta, $term, $employeeRelation): void {
                    foreach ($meta['search'] as $field) {
                        $query->orWhere($field, 'like', $term);
                    }

                    $query->orWhereHas($employeeRelation, fn (Builder $query) => $query->where('name', 'like', $term));
                });
            });
    }

    /**
     * @return array<int, array{label: string, value: string, hint: string, icon: string}>
     */
    private function stats(): array
    {
        return Cache::remember('staff_letters_stats_'.$this->type.'_'.now()->year, now()->addMinutes(5), function (): array {
            $meta = $this->meta();
            $model = $meta['model'];
            $year = now()->year;

            $base = fn () => $model::query()->whereYear('start_date', $year);

            if ($this->type === 'tugas') {
                return [
                    ['label' => 'Total Surat Tugas ('.$year.')', 'value' => (string) $base()->count(), 'hint' => 'Seluruh tugas tahun ini', 'icon' => 'document'],
                    ['label' => 'Selesai', 'value' => (string) $base()->where('status', 'selesai')->count(), 'hint' => 'Telah diupload cap kunjungan', 'icon' => 'check'],
                    ['label' => 'On Progress', 'value' => (string) $base()->where('status', 'on progress')->count(), 'hint' => 'Belum diselesaikan', 'icon' => 'clock'],
                ];
            }

            return [
                ['label' => 'Total SPPD ('.$year.')', 'value' => (string) $base()->count(), 'hint' => 'Seluruh perjalanan dinas', 'icon' => 'document'],
                ['label' => 'Selesai', 'value' => (string) $base()->where('status', 'selesai')->count(), 'hint' => 'Telah selesai penugasan', 'icon' => 'check'],
                ['label' => 'On Progress', 'value' => (string) $base()->where('status', 'on progress')->count(), 'hint' => 'Sedang dalam proses', 'icon' => 'clock'],
                ['label' => 'Total Biaya ('.$year.')', 'value' => 'Rp '.number_format((float) $base()->sum('total_cost'), 0, ',', '.'), 'hint' => 'Akumulasi biaya perjalanan', 'icon' => 'money'],
            ];
        });
    }

    private function forgetStatsCache(): void
    {
        Cache::forget('staff_letters_stats_'.$this->type.'_'.now()->year);
    }

    private function clearUnusedSignatoryFields(bool $manual): void
    {
        if ($manual) {
            $this->form['signatory_employee_id'] = null;

            return;
        }

        $this->form['signatory_name'] = null;
        $this->form['signatory_position'] = null;
    }

    private function syncDerivedData(): void
    {
        if ($this->type === 'tugas') {
            $employeeId = (int) ($this->form['assigning_employee_id'] ?? 0);

            if ($employeeId > 0) {
                $employee = Employee::query()->find($employeeId);

                if ($employee) {
                    $this->form['employee_position_id'] = $employee->employee_position_id;
                }
            } else {
                $this->form['employee_position_id'] = null;
            }

            foreach ($this->additionalEmployees as $index => $row) {
                $id = (int) ($row['employee_id'] ?? 0);

                if ($id > 0) {
                    $employee = Employee::query()->with('position')->find($id);
                    $this->additionalEmployees[$index]['position'] = $employee?->position?->name ?? ($row['position'] ?? '');
                }
            }

            return;
        }

        if (blank($this->form['shs_category'] ?? null)) {
            $this->form['shs_location'] = '';
        }

        foreach ($this->additionalEmployees as $index => $row) {
            $id = (int) ($row['employee_id'] ?? 0);

            if ($id <= 0) {
                continue;
            }

            $employee = Employee::query()->with('position')->find($id);

            if ($employee) {
                $this->additionalEmployees[$index]['position'] = $employee->position?->name ?? ($row['position'] ?? '');
                $this->additionalEmployees[$index]['pocket_money_cost'] = $this->resolvePocketMoney(
                    $id,
                    $this->form['shs_category'] ?? null,
                    $this->form['shs_location'] ?? null,
                );
            }
        }

        $this->recalculateTravel();
    }

    private function recalculateTravel(): void
    {
        $start = filled($this->form['start_date'] ?? null) ? Carbon::parse($this->form['start_date']) : null;
        $end = filled($this->form['end_date'] ?? null) ? Carbon::parse($this->form['end_date']) : null;
        $days = $start && $end && $end->greaterThanOrEqualTo($start) ? $start->diffInDays($end) + 1 : 0;

        $mainPocket = $this->resolvePocketMoney(
            (int) ($this->form['employee_id'] ?? 0),
            $this->form['shs_category'] ?? null,
            $this->form['shs_location'] ?? null,
        );

        $this->form['pocket_money_cost'] = $mainPocket;
        $this->form['trip_duration_days'] = $days;

        $totalEmployees = (int) ($this->form['employee_id'] ?? 0) > 0 ? 1 : 0;
        $totalPocket = $mainPocket * $days;

        foreach ($this->additionalEmployees as $row) {
            if (! empty($row['employee_id'])) {
                $totalEmployees++;
                $totalPocket += ((float) ($row['pocket_money_cost'] ?? 0)) * $days;
            }
        }

        $reserve = (float) ($this->form['accommodation_reserve_cost'] ?? 0);
        $total = $totalPocket + $reserve;

        $this->form['total_employees'] = $totalEmployees;
        $this->form['total_cost'] = $total;
        $this->form['business_trip_expenses'] = $total;
    }

    private function resolvePocketMoney(?int $employeeId, ?string $category, ?string $location): float
    {
        if (! $employeeId || blank($category) || blank($location)) {
            return 0;
        }

        $employee = Employee::query()->with(['position', 'grade'])->find($employeeId);

        if (! $employee) {
            return 0;
        }

        $specification = trim(MasterStandarHargaSatuan::mapPositionToSpesifikasi(
            $employee->position?->name ?? '',
            $employee->grade?->name,
        ));

        $normalizedLocation = trim(preg_replace('/\s+/', ' ', $location));
        $baseLocation = preg_match('/^ZONA\s+[IVXLCDM]+/i', $normalizedLocation, $matches)
            ? strtoupper($matches[0])
            : $normalizedLocation;

        $shs = MasterStandarHargaSatuan::query()
            ->where('category', $category)
            ->whereRaw('TRIM(spesifikasi) = ?', [$specification])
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

    /**
     * @return array<string, string>
     */
    private function shsLocationOptions(): array
    {
        $category = $this->form['shs_category'] ?? null;

        if (blank($category)) {
            return [];
        }

        $options = [];

        foreach (MasterStandarHargaSatuan::query()->where('category', $category)->distinct()->pluck('location') as $location) {
            $location = trim((string) $location);
            $base = preg_match('/^ZONA\s+[IVXLCDM]+/i', $location, $matches) ? strtoupper($matches[0]) : $location;

            if (! isset($options[$base]) || strlen($location) > strlen($options[$base])) {
                $options[$base] = $location;
            }
        }

        return $options;
    }

    private function ensurePdfPath(Model $record): string
    {
        $meta = $this->meta();
        $existing = $record->pdf_file_path;
        $fullExisting = $this->pdfStoragePath($existing);

        if ($existing && $fullExisting && file_exists($fullExisting)) {
            return $existing;
        }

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

        return $path;
    }

    private function pdfStoragePath(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        foreach ([storage_path('app/private/'.$path), storage_path('app/public/'.$path), storage_path('app/'.$path)] as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function notifySignedUpload(Model $record): void
    {
        $employeeId = $this->type === 'tugas'
            ? $record->assigning_employee_id
            : $record->employee_id;

        $employee = Employee::query()->find($employeeId);

        app(NotificationService::class)->sendToEmployee(
            $employee,
            'surat',
            'Surat '.$this->meta()['label'].' siap',
            'Surat '.$record->registration_number.' sudah ditandatangani dan perlu Anda selesaikan.',
            route('panel.user.letters.index', ['type' => $this->type]),
            'document-text',
        );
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

    private function findRecord(int $id): Model
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $record = $model::query()->withTrashed()->find($id);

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
    private static function number(string $name, string $label, bool $required = false, int|float|null $default = null): array
    {
        return [
            'name' => $name,
            'type' => 'number',
            'label' => $label,
            'default' => $default,
            'rules' => ($required ? 'required' : 'nullable').'|numeric|min:0',
        ];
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
    private static function select(string $name, string $label, callable $options, bool $required = false): array
    {
        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'options' => $options,
            'rules' => ($required ? 'required' : 'nullable').'|string|max:255',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function toggle(string $name, string $label, bool $default = true): array
    {
        return ['name' => $name, 'type' => 'toggle', 'label' => $label, 'default' => $default, 'rules' => 'boolean'];
    }
}
