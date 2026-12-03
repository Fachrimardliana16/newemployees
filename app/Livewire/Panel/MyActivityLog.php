<?php

namespace App\Livewire\Panel;

use App\Livewire\Concerns\HasPerPage;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.panel')]
#[Title('Log Aktivitas Saya')]
class MyActivityLog extends Component
{
    use HasPerPage;
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.panel.my-activity-log', [
            'logs' => Activity::query()
                ->where('causer_id', Auth::id())
                ->where('causer_type', User::class)
                ->when($this->search !== '', function ($query): void {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($query) use ($term): void {
                        $query->where('description', 'like', $term)
                            ->orWhere('log_name', 'like', $term)
                            ->orWhere('subject_type', 'like', $term);
                    });
                })
                ->latest()
                ->paginate($this->perPageCount()),
        ]);
    }
}
