<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Url;

trait HasTableSort
{
    #[Url(except: '')]
    public string $sortField = '';

    #[Url(except: 'asc')]
    public string $sortDirection = 'asc';

    public function sortBy(string $field): void
    {
        $allowed = $this->sortableColumns();
        if (! in_array($field, $allowed, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->normalizedSortDirection() === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = $this->defaultSortDirection($field);
        }

        $this->resetPage();
    }

    /**
     * Strict allowlist of sortable column keys for the Livewire table component.
     *
     * @return array<int, string>
     */
    protected function sortableColumns(): array
    {
        return [];
    }

    protected function defaultSortDirection(string $field): string
    {
        return 'asc';
    }

    protected function normalizedSortDirection(string $fallback = 'asc'): string
    {
        $direction = strtolower($this->sortDirection);

        return in_array($direction, ['asc', 'desc'], true) ? $direction : $fallback;
    }

    protected function resolveSortField(): ?string
    {
        if ($this->sortField === '') {
            return null;
        }

        return in_array($this->sortField, $this->sortableColumns(), true) ? $this->sortField : null;
    }
}
