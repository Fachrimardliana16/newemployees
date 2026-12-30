<?php

namespace App\Livewire\Panel;

use App\Models\EmployeeDocument;
use App\Models\MasterEmployeeArchiveType;
use App\Support\EmployeeResolver;
use App\Support\PanelFiles;
use App\Support\UploadLimiter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Livewire\Concerns\HasPerPage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
#[Title('Dokumen Saya')]
class Documents extends Component
{
    use WithFileUploads;
    use HasPerPage;
    use WithPagination;

    public string $search = '';

    public bool $showUpload = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $document_name = '';

    public string $document_type = '';

    public string $archive_type_id = '';

    public string $document_number = '';

    public string $issue_date = '';

    public string $expiry_date = '';

    public string $notes = '';

    public $file;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openUpload(): void
    {
        abort_unless(EmployeeResolver::for(Auth::user()), 403);
        $this->resetDocumentForm();
        $this->showUpload = true;
    }

    public function openEdit(int $id): void
    {
        $document = $this->findEditableDocument($id);

        $this->editingId = $document->id;
        $this->document_name = (string) $document->document_name;
        $this->document_type = (string) $document->document_type;
        $this->archive_type_id = (string) ($document->master_employee_archive_type_id ?? '');
        $this->document_number = (string) ($document->document_number ?? '');
        $this->issue_date = $document->issue_date?->format('Y-m-d') ?? '';
        $this->expiry_date = $document->expiry_date?->format('Y-m-d') ?? '';
        $this->notes = (string) ($document->notes ?? '');
        $this->file = null;
        $this->showUpload = true;
        $this->resetValidation();
    }

    public function closeUpload(): void
    {
        $this->resetDocumentForm();
        $this->showUpload = false;
    }

    public function save(): void
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        if (! UploadLimiter::allow('employee-documents')) {
            $this->addError('file', 'Terlalu banyak upload dokumen. Coba lagi nanti.');

            return;
        }

        $this->validate([
            'document_name' => ['required', 'string', 'max:255'],
            'document_type' => ['required', 'string', Rule::in(array_keys(EmployeeDocument::getDocumentTypeOptions()))],
            'archive_type_id' => ['required', 'integer', Rule::exists('master_employee_archive_types', 'id')->where('is_active', true)],
            'document_number' => ['nullable', 'string', 'max:255'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => [$this->editingId === null ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'document_name.required' => 'Nama dokumen wajib diisi.',
            'document_type.required' => 'Kategori dokumen wajib diisi.',
            'archive_type_id.required' => 'Jenis dokumen sistem wajib dipilih.',
            'expiry_date.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sebelum tanggal terbit.',
            'file.required' => 'File dokumen wajib dipilih.',
            'file.mimes' => 'File harus PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $oldPath = null;
        $path = null;

        if ($this->file) {
            $path = PanelFiles::storeOptimized($this->file, 'employee-documents', 'local', 1600, 80);
        }

        $values = [
            'document_type' => $this->document_type,
            'document_name' => $this->document_name,
            'master_employee_archive_type_id' => (int) $this->archive_type_id,
            'document_number' => $this->document_number ?: null,
            'issue_date' => $this->issue_date ?: null,
            'expiry_date' => $this->expiry_date ?: null,
            'notes' => $this->notes ?: null,
            'uploaded_by' => 'employee',
            'users_id' => Auth::id(),
        ];

        if ($this->editingId !== null) {
            $document = $this->findEditableDocument($this->editingId);
            $oldPath = $document->file_path;
            $document->update($values + ($path ? ['file_path' => $path] : []));
            $message = 'Dokumen berhasil diperbarui.';
        } else {
            EmployeeDocument::create($values + [
                'employee_id' => $employee->id,
                'file_path' => $path,
            ]);
            $message = 'Dokumen berhasil diunggah.';
        }

        if ($path && $oldPath && $oldPath !== $path) {
            PanelFiles::delete($oldPath);
        }

        $this->closeUpload();
        session()->flash('success', $message);
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $this->findEditableDocument($id);
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        abort_unless($this->deletingId !== null, 404);

        $document = $this->findEditableDocument($this->deletingId);
        PanelFiles::delete($document->file_path);
        $document->delete();

        $this->deletingId = null;
        session()->flash('success', 'Dokumen berhasil dihapus.');
        $this->resetPage();
    }

    public function render()
    {
        $employee = EmployeeResolver::for(Auth::user());

        $documents = $employee
            ? EmployeeDocument::query()
                ->where('employee_id', $employee->id)
                ->when($this->search !== '', fn ($query) => $query->where('document_name', 'like', '%'.$this->search.'%'))
                ->latest()
                ->paginate($this->perPageCount())
            : null;

        return view('livewire.panel.documents', [
            'employee' => $employee,
            'documents' => $documents,
            'archiveTypes' => MasterEmployeeArchiveType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'documentTypes' => EmployeeDocument::getDocumentTypeOptions(),
            'deleting' => $this->deletingId !== null ? $this->findDocument($this->deletingId) : null,
        ]);
    }

    private function findDocument(int $id): EmployeeDocument
    {
        $employee = EmployeeResolver::for(Auth::user());
        abort_unless($employee, 403);

        $document = EmployeeDocument::query()->where('employee_id', $employee->id)->find($id);
        abort_unless($document, 404);

        return $document;
    }

    private function findEditableDocument(int $id): EmployeeDocument
    {
        $document = $this->findDocument($id);

        abort_unless($document->uploaded_by === 'employee' && (int) $document->users_id === (int) Auth::id(), 404);

        return $document;
    }

    private function resetDocumentForm(): void
    {
        $this->reset([
            'editingId',
            'document_name',
            'document_type',
            'archive_type_id',
            'document_number',
            'issue_date',
            'expiry_date',
            'notes',
            'file',
        ]);
        $this->resetValidation();
    }
}
