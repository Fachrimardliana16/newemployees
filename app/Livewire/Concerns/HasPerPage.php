<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Url;

trait HasPerPage
{
    public const MAX_ALL_PER_PAGE = 500;

    #[Url(except: '10')]
    public string $perPage = '10';

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, ['5', '10', '20', '50', '100', 'all'], true)) {
            $this->perPage = '10';
        }

        $this->resetPage();
    }

    public function perPageCap(): int
    {
        return self::MAX_ALL_PER_PAGE;
    }

    protected function perPageCount(): int
    {
        return $this->perPage === 'all'
            ? self::MAX_ALL_PER_PAGE
            : max(1, min(self::MAX_ALL_PER_PAGE, (int) $this->perPage));
    }
}
