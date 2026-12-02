<?php

namespace App\Livewire\Panel\StaffLetters;

use App\Models\Employee;
use App\Models\EmployeeAssignmentLetter;
use App\Models\EmployeeBusinessTravelLetter;
use App\Models\MasterEmployeePosition;
use App\Services\LetterNumberService;
use App\Services\NotificationService;
use App\Support\PanelContext;
use App\Support\PanelFiles;
use Barryvdh\DomPDF\Facade\Pdf;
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
 * Manajemen surat tugas dan perjalanan dinas untuk panel kepegawaian:
 * buat/ubah surat, cetak PDF, unggah arsip TTD, dan selesaikan kunjungan.
 */
#[Layout('layouts.panel')]
#[Title('Surat Resmi')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $type = 'tugas';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?int $uploadingId = null;

    public string $uploadKind = 'signed';

    public $uploadFile;

    public function mount(string $type): void
    {
        abort_unless(in_array($type, ['tugas', 'dinas'], true), 404);

        $this->type = $type;
        $this->authorizeLetter('view_any');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $meta = $this->meta();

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
        $record = $this->findRecord($id);
        $meta = $this->meta();

        $this->editingId = $id;
        $this->form = [];

        foreach ($meta['fields'] as $field) {
            $value = $record->getAttribute($field['name']);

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
        $this->authorizeLetter($this->editingId !== null ? 'update' : 'create');

        if ($this->editingId !== null && $this->findRecord($this->editingId)->status === 'selesai') {
            session()->flash('error', 'Surat yang sudah selesai tidak dapat diubah.');

            return;
        }

        $meta = $this->meta();
        $rules = [];
        $attributes = [];

        foreach ($meta['fields'] as $field) {
            $rules['form.'.$field['name']] = $field['rules'];
            $attributes['form.'.$field['name']] = mb_strtolower($field['label']);
        }

        $rules['form.end_date'] = 'required|date|after_or_equal:form.start_date';

        $this->validate($rules, [], $attributes);

        $values = [];

        foreach ($meta['fields'] as $field) {
            $value = $this->form[$field['name']] ?? null;
            $values[$field['name']] = $value === '' ? null : $value;
        }

        /** @var class-string<Model> $model */
        $model = $meta['model'];

        if ($this->editingId !== null) {
            $this->findRecord($this->editingId)->update($values);
            $message = $meta['label'].' berhasil diperbarui.';
        } else {
            $values['users_id'] = Auth::id();
            $values['status'] = 'on progress';
            $model::create($values);
            $message = $meta['label'].' berhasil dibuat.';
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

    public function generatePdf(int $id): void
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

        session()->flash('success', 'PDF berhasil dibuat. Gunakan tautan PDF untuk mengunduh.');
        $this->resetPage();
    }

    public function openUpload(int $id, string $kind): void
    {
        $this->authorizeLetter('update');
        abort_unless(in_array($kind, ['signed', 'visit'], true), 404);

        $this->findRecord($id);

        $this->uploadingId = $id;
        $this->uploadKind = $kind;
        $this->uploadFile = null;
        $this->resetValidation();
    }

    public function cancelUpload(): void
    {
        $this->reset(['uploadingId', 'uploadFile', 'uploadKind']);
        $this->resetValidation();
    }

    public function saveUpload(): void
    {
        $this->authorizeLetter('update');

        abort_unless($this->uploadingId !== null, 404);
        abort_unless(in_array($this->uploadKind, ['signed', 'visit'], true), 404);

        $this->validate([
            'uploadFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'uploadFile.required' => 'File wajib dipilih.',
            'uploadFile.mimes' => 'File harus PDF, JPG, atau PNG.',
            'uploadFile.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $record = $this->findRecord($this->uploadingId);
        $meta = $this->meta();

        if ($this->uploadKind === 'visit' && ! $record->signed_file_path) {
            $this->addError('uploadFile', 'Unggah arsip surat bertanda tangan terlebih dahulu sebelum menandai selesai.');

            return;
        }

        if ($record->status === 'selesai') {
            $this->addError('uploadFile', 'Surat yang sudah selesai tidak dapat diubah.');

            return;
        }

        $directory = $this->uploadKind === 'signed' ? $meta['signed_dir'] : $meta['visit_dir'];
        $path = $this->uploadFile->store($directory, 'local');

        if ($this->uploadKind === 'signed') {
            $oldPath = $record->signed_file_path;
            $record->update(['signed_file_path' => $path]);

            if ($oldPath && $oldPath !== $path) {
                PanelFiles::delete($oldPath);
            }

            $this->notifySignedUpload($record);
            session()->flash('success', 'Arsip surat bertanda tangan berhasil diunggah.');
        } else {
            $oldPath = $record->visit_file_path;
            $record->update(['visit_file_path' => $path, 'status' => 'selesai']);

            if ($oldPath && $oldPath !== $path) {
                PanelFiles::delete($oldPath);
            }

            session()->flash('success', 'Arsip kunjungan diunggah dan surat ditandai selesai.');
        }

        $this->cancelUpload();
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

            session()->flash('success', $this->meta()['label'].' berhasil dihapus.');
        } catch (QueryException) {
            session()->flash('error', 'Surat tidak bisa dihapus karena masih dipakai data lain.');
        }

        $this->deletingId = null;
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorizeLetter('view_any');

        $meta = $this->meta();

        return view('livewire.panel.staff-letters.index', [
            'meta' => $meta,
            'employees' => Employee::query()->orderBy('name')->pluck('name', 'id'),
            'positions' => MasterEmployeePosition::query()->orderBy('name')->pluck('name', 'id'),
            'items' => $this->listQuery()
                ->orderByDesc('start_date')
                ->paginate(15),
            'deleting' => $this->deletingId !== null ? $this->findRecord($this->deletingId) : null,
            'uploading' => $this->uploadingId !== null ? $this->findRecord($this->uploadingId) : null,
            'canCreate' => $this->hasLetterPermission('create'),
            'canUpdate' => $this->hasLetterPermission('update'),
            'canDelete' => $this->hasLetterPermission('delete'),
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
                'description' => 'Kelola surat perjalanan dinas, cetak PDF, dan arsipkan hasilnya.',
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
                    self::employee('employee_id', 'Pegawai'),
                    self::text('destination', 'Kota / Tempat Tujuan', true),
                    self::textarea('destination_detail', 'Detail Alamat Destinasi'),
                    self::textarea('purpose_of_trip', 'Maksud Perjalanan', true),
                    self::text('shs_category', 'Kategori SHS'),
                    self::text('shs_location', 'Zona / Wilayah SHS'),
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

    private function findRecord(int $id): Model
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $record = $model::query()->find($id);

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

    /**
     * @return array<string, mixed>
     */
    private static function status(): array
    {
        return [
            'name' => 'status',
            'type' => 'select',
            'label' => 'Status Surat',
            'default' => 'on progress',
            'rules' => 'required|in:on progress,selesai',
        ];
    }
}
