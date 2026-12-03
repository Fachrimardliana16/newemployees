@props([
    'icon' => 'document',
    'label' => 'Aksi',
    'tone' => 'slate',
    'href' => null,
])

@php
    $tones = [
        'slate' => 'text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus:ring-slate-300',
        'brand' => 'text-brand-700 hover:bg-brand-50 hover:text-brand-800 focus:ring-brand-300',
        'emerald' => 'text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800 focus:ring-emerald-300',
        'rose' => 'text-rose-700 hover:bg-rose-50 hover:text-rose-800 focus:ring-rose-300',
        'amber' => 'text-amber-700 hover:bg-amber-50 hover:text-amber-800 focus:ring-amber-300',
        'sky' => 'text-sky-700 hover:bg-sky-50 hover:text-sky-800 focus:ring-sky-300',
        'indigo' => 'text-indigo-700 hover:bg-indigo-50 hover:text-indigo-800 focus:ring-indigo-300',
    ];

    $classes = 'inline-flex h-8 w-8 items-center justify-center rounded-lg transition focus:outline-none focus:ring-2 focus:ring-offset-1 '.($tones[$tone] ?? $tones['slate']);
@endphp

@if ($href)
    <a href="{{ $href }}" title="{{ $label }}" aria-label="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
        <x-panel.icon :name="$icon" class="h-4 w-4" />
    </a>
@else
    <button type="button" title="{{ $label }}" aria-label="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
        <x-panel.icon :name="$icon" class="h-4 w-4" />
    </button>
@endif
