<?php

namespace App\Livewire\Panel\Logs;

use App\Support\PanelContext;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\HasTableSort;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Facades\Activity as ActivityLogger;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.panel')]
#[Title('Log')]
class Index extends Component
{
    use HasPerPage;
    use HasTableSort;
    use WithPagination;

    public string $type = 'activity';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public bool $confirmClear = false;

    #[Url(except: '')]
    public string $event = '';

    #[Url(except: '')]
    public string $level = '';

    #[Url(except: '')]
    public string $causer = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    public function mount(string $type): void
    {
        abort_unless(in_array($type, ['activity', 'system'], true), 404);

        $this->type = $type;
        $this->authorizeLogAccess();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedEvent(): void
    {
        $this->resetPage();
    }

    public function updatedLevel(): void
    {
        $this->resetPage();
    }

    public function updatedCauser(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'event', 'level', 'causer', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function download()
    {
        $this->authorizeSystemManager();
        $path = $this->resolveActiveLogFile();

        abort_unless($path !== null && File::exists($path), 404);

        return response()->download($path);
    }

    public function clear(): void
    {
        $this->authorizeSystemManager();
        $path = $this->resolveActiveLogFile();

        if ($path !== null && File::exists($path)) {
            File::put($path, '');
        }

        $this->confirmClear = false;
        ActivityLogger::causedBy(Auth::user())->log('Membersihkan file system log.');
        session()->flash('success', 'File log berhasil dibersihkan.');
    }

    protected function sortableColumns(): array
    {
        return ['created_at', 'log_name', 'description', 'event'];
    }

    protected function defaultSortDirection(string $field): string
    {
        return $field === 'created_at' ? 'desc' : 'asc';
    }

    public function render(): View
    {
        $this->authorizeLogAccess();

        if ($this->type === 'system') {
            $logs = collect($this->readSystemLogs())
                ->when($this->search !== '', fn ($logs) => $logs->filter(
                    fn (array $row): bool => str_contains(mb_strtolower($row['message']), mb_strtolower($this->search))
                        || str_contains(mb_strtolower($row['level']), mb_strtolower($this->search)),
                ))
                ->when($this->level !== '', fn ($logs) => $logs->filter(
                    fn (array $row): bool => strcasecmp($row['level'], $this->level) === 0,
                ))
                ->when($this->dateFrom !== '', fn ($logs) => $logs->filter(
                    fn (array $row): bool => substr($row['date'], 0, 10) >= $this->dateFrom,
                ))
                ->when($this->dateTo !== '', fn ($logs) => $logs->filter(
                    fn (array $row): bool => substr($row['date'], 0, 10) <= $this->dateTo,
                ))
                ->values();

            $page = $this->getPage();

            return view('livewire.panel.logs.index', [
                'system' => true,
                'canManageSystem' => PanelContext::allows(Auth::user(), 'view_any_system_log'),
                'logs' => new LengthAwarePaginator(
                    $logs->forPage($page, 20)->values(),
                    $logs->count(),
                    20,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()],
                ),
            ]);
        }

        return view('livewire.panel.logs.index', [
            'system' => false,
            'canManageSystem' => false,
            'logs' => Activity::query()
                ->with('causer')
                ->when($this->search !== '', function ($query): void {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($query) use ($term): void {
                        $query->where('description', 'like', $term)
                            ->orWhere('log_name', 'like', $term)
                            ->orWhere('subject_type', 'like', $term);
                    });
                })
                ->when($this->event !== '', fn ($query) => $query->where('event', $this->event))
                ->when($this->causer !== '', fn ($query) => $query->whereHas(
                    'causer',
                    fn ($causer) => $causer->where('name', 'like', '%'.$this->causer.'%'),
                ))
                ->when($this->dateFrom !== '', fn ($query) => $query->where('created_at', '>=', Carbon::parse($this->dateFrom)->startOfDay()))
                ->when($this->dateTo !== '', fn ($query) => $query->where('created_at', '<=', Carbon::parse($this->dateTo)->endOfDay()))
                ->when(
                    $this->resolveSortField(),
                    fn ($query, string $field) => $query->orderBy($field, $this->normalizedSortDirection($this->defaultSortDirection($field))),
                    fn ($query) => $query->latest()
                )
                ->paginate($this->perPageCount()),
        ]);
    }

    private function authorizeLogAccess(): void
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $permission = $this->type === 'system' ? 'view_any_system_log' : 'view_any_activity_log';
        abort_unless(PanelContext::allows($user, $permission), 403);
    }

    private function authorizeSystemManager(): void
    {
        $user = Auth::user();
        abort_unless($user, 403);
        abort_unless(PanelContext::allows($user, 'view_any_system_log'), 403);
    }

    private function resolveActiveLogFile(): ?string
    {
        $defaultPath = storage_path('logs/laravel.log');

        if (File::exists($defaultPath) && is_readable($defaultPath)) {
            return $defaultPath;
        }

        $dailyFiles = glob(storage_path('logs/laravel-*.log')) ?: [];

        if ($dailyFiles === []) {
            return null;
        }

        usort($dailyFiles, fn (string $a, string $b): int => (filemtime($b) ?: 0) <=> (filemtime($a) ?: 0));

        return $dailyFiles[0];
    }

    /**
     * @return array<int, array{date: string, level: string, message: string}>
     */
    private function readSystemLogs(): array
    {
        $path = $this->resolveActiveLogFile();

        if ($path === null || ! File::exists($path) || ! is_readable($path)) {
            return [];
        }

        $lines = 2000;
        $handle = fopen($path, 'r');
        $lineCounter = $lines;
        $pos = -2;
        $beginning = false;

        while ($lineCounter > 0) {
            while (true) {
                if (fseek($handle, $pos, SEEK_END) === -1) {
                    $beginning = true;
                    break;
                }

                $char = fgetc($handle);

                if ($char === "\n") {
                    break;
                }

                $pos--;
            }

            $lineCounter--;

            if ($beginning) {
                break;
            }

            $pos--;
        }

        if (! $beginning) {
            fseek($handle, $pos + 2, SEEK_END);
        } else {
            rewind($handle);
        }

        $contents = fread($handle, abs($pos) + 2) ?: '';
        fclose($handle);

        preg_match_all(
            '/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (\w+)\.(\w+): (.*?)(?=\n\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]|$)/s',
            $contents,
            $matches,
            PREG_SET_ORDER,
        );

        $rows = [];

        foreach (array_reverse($matches) as $match) {
            $level = strtolower($match[3]);

            if ($level === 'debug') {
                continue;
            }

            $rows[] = [
                'date' => $match[1],
                'level' => $match[3],
                'message' => trim($match[4]),
            ];
        }

        return $rows;
    }
}
