<?php

namespace App\Livewire\Panel\Employees;

use App\Support\EmployeeFamilyImport;
use App\Support\PanelContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class FamilyImport extends Component
{
    use WithFileUploads;

    public $file;

    public bool $showModal = false;

    public bool $showPreview = false;

    public bool $showProgress = false;

    public string $message = '';

    /** @var array<int, string> */
    public array $importErrors = [];

    /** @var array<int, string> */
    public array $warnings = [];

    /** @var array<string, int> */
    public array $summary = [];

    public ?string $status = null;

    public int $total = 0;

    public int $processed = 0;

    public int $created = 0;

    public int $updated = 0;

    public string $executionMessage = '';

    public function mount(): void
    {
        $user = Auth::user();

        abort_unless($user && PanelContext::allows($user, 'import_employee_data'), 403);

        $execution = EmployeeFamilyImport::getExecution((int) $user->id);

        if (in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
            $this->showProgress = true;
            $this->refreshStatus();
        }
    }

    #[On('open-family-import')]
    public function open(): void
    {
        $this->authorizeImport();

        $this->resetState();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetState();
    }

    public function generatePreview(): void
    {
        $this->authorizeImport();

        $this->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xls,xlsx', 'max:10240'],
        ], [
            'file.required' => 'Pilih file CSV, XLS, atau XLSX terlebih dahulu.',
            'file.mimes' => 'Format file harus CSV, XLS, atau XLSX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $extension = strtolower($this->file->getClientOriginalExtension() ?: 'csv');
        if ($extension === 'txt') {
            $extension = 'csv';
        }

        $storedPath = $this->file->storeAs('employee-family-imports', Str::uuid().'.'.$extension, 'local');

        if (! $storedPath) {
            $this->message = 'File gagal disimpan. Silakan coba lagi.';

            return;
        }

        try {
            $result = EmployeeFamilyImport::preparePreview(
                Storage::disk('local')->path($storedPath),
                (int) Auth::id()
            );
        } finally {
            Storage::disk('local')->delete($storedPath);
        }

        $this->message = $result['message'];
        $this->importErrors = $result['errors'];
        $this->warnings = $result['warnings'];
        $this->summary = [
            'total' => $result['total'],
            'new' => $result['new'],
            'update' => $result['update'],
        ];

        if ($result['ok']) {
            $this->showModal = false;
            $this->showPreview = true;
            $this->status = null;
            $this->reset('file');
        }
    }

    public function submit(): void
    {
        $this->authorizeImport();

        $userId = (int) Auth::id();
        $preview = EmployeeFamilyImport::getPreview($userId);
        $rows = $preview['processed_data'] ?? [];

        if ($rows === []) {
            $this->message = 'Preview import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.';

            return;
        }

        $execution = EmployeeFamilyImport::getExecution($userId);
        if (in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
            $this->message = 'Import sebelumnya masih diproses. Mohon tunggu hingga selesai.';

            return;
        }

        $totalRows = count($rows);

        EmployeeFamilyImport::setExecution([
            'status' => 'processing',
            'driver' => 'livewire',
            'queued_at' => now()->toIso8601String(),
            'started_at' => now()->toIso8601String(),
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'created' => 0,
            'updated' => 0,
            'offset' => 0,
        ], $userId);

        $this->showPreview = false;
        $this->showProgress = true;
        $this->status = 'processing';
        $this->message = '';

        $this->processChunk();
    }

    public function pollProgress(): void
    {
        $execution = EmployeeFamilyImport::getExecution((int) Auth::id());

        if (($execution['driver'] ?? null) === 'livewire' && in_array($execution['status'] ?? null, ['queued', 'processing'], true)) {
            $this->processChunk();

            return;
        }

        $this->refreshStatus();
    }

    public function processChunk(): void
    {
        $this->authorizeImport();

        $userId = (int) Auth::id();
        $execution = EmployeeFamilyImport::getExecution($userId);

        if (($execution['driver'] ?? null) !== 'livewire' || ($execution['status'] ?? null) !== 'processing') {
            $this->refreshStatus();

            return;
        }

        $preview = EmployeeFamilyImport::getPreview($userId);
        $rows = $preview['processed_data'] ?? [];

        if ($rows === []) {
            $this->fail('Data preview import keluarga tidak ditemukan atau sudah kedaluwarsa.');

            return;
        }

        $totalRows = count($rows);
        $offset = max(0, (int) ($execution['offset'] ?? 0));
        $chunk = array_slice($rows, $offset, 25);

        if ($chunk === []) {
            EmployeeFamilyImport::setExecution([
                'status' => 'completed',
                'driver' => 'livewire',
                'queued_at' => $execution['queued_at'] ?? null,
                'started_at' => $execution['started_at'] ?? null,
                'finished_at' => now()->toIso8601String(),
                'total_rows' => $totalRows,
                'processed_rows' => $totalRows,
                'created' => (int) ($execution['created'] ?? 0),
                'updated' => (int) ($execution['updated'] ?? 0),
                'offset' => $totalRows,
            ], $userId);

            EmployeeFamilyImport::forgetPreview($userId);
            $this->refreshStatus();

            return;
        }

        @set_time_limit(120);

        try {
            $stats = EmployeeFamilyImport::commit($chunk, $userId);
        } catch (\Throwable $e) {
            $this->fail($e->getMessage());

            return;
        }

        $processedRows = min($totalRows, $offset + count($chunk));
        $isDone = $processedRows >= $totalRows;

        EmployeeFamilyImport::setExecution([
            'status' => $isDone ? 'completed' : 'processing',
            'driver' => 'livewire',
            'queued_at' => $execution['queued_at'] ?? null,
            'started_at' => $execution['started_at'] ?? now()->toIso8601String(),
            'finished_at' => $isDone ? now()->toIso8601String() : null,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'created' => (int) ($execution['created'] ?? 0) + $stats['created'],
            'updated' => (int) ($execution['updated'] ?? 0) + $stats['updated'],
            'offset' => $processedRows,
        ], $userId);

        if ($isDone) {
            EmployeeFamilyImport::forgetPreview($userId);
        }

        $this->refreshStatus();
    }

    public function refreshStatus(): void
    {
        $execution = EmployeeFamilyImport::getExecution((int) Auth::id());

        $this->status = $execution['status'] ?? null;
        $this->total = (int) ($execution['total_rows'] ?? 0);
        $this->processed = (int) ($execution['processed_rows'] ?? 0);
        $this->created = (int) ($execution['created'] ?? 0);
        $this->updated = (int) ($execution['updated'] ?? 0);
        $this->executionMessage = (string) ($execution['error'] ?? '');

        if (in_array($this->status, ['queued', 'processing'], true)) {
            $this->showProgress = true;
        }

        if ($this->status === 'completed') {
            $this->message = 'Import data keluarga selesai diproses.';
        } elseif ($this->status === 'failed') {
            $this->message = $this->executionMessage !== ''
                ? $this->executionMessage
                : 'Import data keluarga gagal diproses.';
        }
    }

    public function dismissProgress(): void
    {
        $this->showProgress = false;
        $this->executionMessage = '';
    }

    public function closePreview(): void
    {
        $this->showPreview = false;
        $this->reset(['importErrors', 'warnings', 'summary', 'message']);
    }

    private function fail(string $message): void
    {
        $userId = (int) Auth::id();
        $execution = EmployeeFamilyImport::getExecution($userId);

        EmployeeFamilyImport::setExecution(array_merge($execution, [
            'status' => 'failed',
            'driver' => 'livewire',
            'finished_at' => now()->toIso8601String(),
            'error' => $message,
        ]), $userId);

        $this->refreshStatus();
    }

    private function resetState(): void
    {
        $this->reset([
            'file',
            'message',
            'importErrors',
            'warnings',
            'summary',
            'status',
            'total',
            'processed',
            'created',
            'updated',
            'executionMessage',
        ]);
    }

    private function authorizeImport(): void
    {
        abort_unless(PanelContext::allows(Auth::user(), 'import_employee_data'), 403);
    }

    public function render()
    {
        $this->authorizeImport();

        return view('livewire.panel.employees.family-import', [
            'preview' => $this->showPreview
                ? EmployeeFamilyImport::getPreview((int) Auth::id())
                : null,
        ]);
    }
}
