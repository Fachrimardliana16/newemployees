<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Url;

trait HasPerPage
{
    #[Url(except: '10')]
    public string $perPage = '10';

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, ['5', '10', '20', '50', '100', 'all'], true)) {
            $this->perPage = '10';
        }

        $this->resetPage();
    }

    protected function perPageCount(): int
    {
        return $this->perPage === 'all' ? 100000 : max(1, (int) $this->perPage);
    }
}
