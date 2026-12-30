<?php

namespace App\Livewire\Panel\Letters;

use App\Models\Employee;
use App\Support\EmployeeResolver;
use App\Support\LetterRegistry;
use App\Support\PanelFiles;
use App\Support\UploadLimiter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
 * Daftar surat resmi milik pegawai: surat tugas dan perjalanan dinas.
 * Hanya surat yang sudah ditandatangani yang ditampilkan, sama seperti
 * layar Filament pasangannya.
 */
#[Layout('layouts.panel')]
#[Title('Surat Resmi')]
class Index extends Component
{
    use WithFileUploads;
    use HasPerPage;
    use WithPagination;

    public string $type = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $uploadingId = null;

    public $visitFile;

    public function mount(string $type): void
    {
        $this->type = $type;
        $this->meta();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openUpload(int $id): void
    {
        $this->findRecord($id);

        $this->uploadingId = $id;
        $this->visitFile = null;
        $this->resetValidation();
    }

    public function cancelUpload(): void
    {
        $this->reset(['uploadingId', 'visitFile']);
        $this->resetValidation();
    }

    public function saveUpload(): void
    {
        abort_unless($this->uploadingId !== null, 404);

        if (! UploadLimiter::allow('letter-visit-files', 20)) {
            $this->addError('visitFile', 'Terlalu banyak upload file. Coba lagi nanti.');

            return;
        }

        $this->validate([
            'visitFile' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'visitFile.required' => 'File scan cap kunjungan wajib dipilih.',
            'visitFile.mimes' => 'File harus berformat PDF.',
            'visitFile.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $record = $this->findRecord($this->uploadingId);
        $oldPath = $record->visit_file_path;
        $path = $this->visitFile->store($this->meta()['upload_directory'], 'local');

        $record->update([
            'visit_file_path' => $path,
            'status' => 'selesai',
        ]);

        if ($oldPath && $oldPath !== $path) {
            PanelFiles::delete($oldPath);
        }

        $this->cancelUpload();
        session()->flash('success', 'Arsip kunjungan berhasil diunggah. Surat ditandai selesai.');
    }

    public function render(): View
    {
        $meta = $this->meta();

        return view('livewire.panel.letters.index', [
            'meta' => $meta,
            'employee' => $this->employee(),
            'items' => $this->listQuery()
                ->orderByDesc('start_date')
                ->paginate($this->perPageCount()),
            'uploading' => $this->uploadingId !== null ? $this->findRecord($this->uploadingId) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $meta = LetterRegistry::get($this->type);

        abort_unless($meta, 404);

        return $meta;
    }

    private function employee(): ?Employee
    {
        return EmployeeResolver::for(Auth::user());
    }

    private function baseQuery(): Builder
    {
        $meta = $this->meta();
        /** @var class-string<Model> $model */
        $model = $meta['model'];

        $query = $model::query()->whereNotNull('signed_file_path');
        $employee = $this->employee();

        if (! $employee) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($meta, $employee): void {
            $query->where($meta['owner_column'], $employee->id)
                ->orWhereJsonContains($meta['json_column'], $employee->id)
                ->orWhereJsonContains($meta['json_column'], (string) $employee->id);
        });
    }

    private function listQuery(): Builder
    {
        $meta = $this->meta();

        return $this->baseQuery()
            ->when($this->search !== '', function (Builder $query) use ($meta): void {
                $term = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($meta, $term): void {
                    foreach ($meta['search'] as $field) {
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
