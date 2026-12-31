@props([
    'field',
    'label',
    'sortField' => '',
    'sortDirection' => 'asc',
    'align' => 'left',
])

@php
    $isActive = $sortField === $field;
    $isAsc = $isActive && strtolower($sortDirection) === 'asc';
    $isDesc = $isActive && strtolower($sortDirection) === 'desc';
    $alignClass = match ($align) {
        'right' => 'justify-end text-right',
        'center' => 'justify-center text-center',
        default => 'justify-start text-left',
    };
@endphp

<button
    type="button"
    wire:click="sortBy('{{ $field }}')"
    aria-label="Urutkan berdasarkan {{ $label }}"
    {{ $attributes->merge([
        'class' => "group inline-flex w-full cursor-pointer items-center gap-1.5 font-semibold uppercase tracking-wide transition hover:text-brand-700 dark:hover:text-brand-300 {$alignClass}",
    ]) }}
>
    <span @class(['text-brand-700 dark:text-brand-300' => $isActive])>{{ $label }}</span>
    <span class="inline-flex shrink-0 flex-col items-center justify-center" aria-hidden="true">
        @if ($isAsc)
            <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 4a.75.75 0 0 1 .55.24l4.25 4.5a.75.75 0 1 1-1.1 1.02L10 5.85 6.3 9.76a.75.75 0 1 1-1.1-1.02l4.25-4.5A.75.75 0 0 1 10 4Z" clip-rule="evenodd" />
            </svg>
        @elseif ($isDesc)
            <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 16a.75.75 0 0 1-.55-.24l-4.25-4.5a.75.75 0 1 1 1.1-1.02L10 14.15l3.7-3.91a.75.75 0 1 1 1.1 1.02l-4.25 4.5A.75.75 0 0 1 10 16Z" clip-rule="evenodd" />
            </svg>
        @else
            <svg class="h-3.5 w-3.5 text-slate-300 transition group-hover:text-brand-500 dark:text-slate-600 dark:group-hover:text-brand-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 3.75a.75.75 0 0 1 .55.24l2.75 3a.75.75 0 1 1-1.1 1.02L10 5.61 7.8 8.01a.75.75 0 0 1-1.1-1.02l2.75-3A.75.75 0 0 1 10 3.75Zm0 12.5a.75.75 0 0 1-.55-.24l-2.75-3a.75.75 0 1 1 1.1-1.02L10 14.39l2.2-2.4a.75.75 0 1 1 1.1 1.02l-2.75 3a.75.75 0 0 1-.55.24Z" clip-rule="evenodd" />
            </svg>
        @endif
    </span>
</button>
