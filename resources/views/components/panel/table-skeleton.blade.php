@props([
    'rows' => 6,
    'cols' => 6,
    'targets' => 'perPage,search,gotoPage,nextPage,previousPage',
    'cards' => true,
    'desktopOnly' => false,
    'mobileOnly' => false,
])

<div
    wire:loading.delay.short
    wire:target="{{ $targets }}"
    role="status"
    aria-live="polite"
    aria-label="Memuat data tabel..."
    {{ $attributes->merge(['class' => 'w-full']) }}
>
    @if ($cards && ! $desktopOnly)
        <div class="space-y-3 lg:hidden" aria-hidden="true">
            @for ($i = 0; $i < min(4, max(2, (int) $rows)); $i++)
                <div class="rounded-2xl border border-[var(--color-border-subtle)] bg-[var(--color-surface-card)] p-4 shadow-sm">
                    <div class="flex items-start gap-3">
                        <div class="h-10 w-10 shrink-0 animate-pulse rounded-full bg-slate-200/80 dark:bg-slate-700/70"></div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="h-3.5 w-2/3 animate-pulse rounded-full bg-slate-200/80 dark:bg-slate-700/70"></div>
                            <div class="h-3 w-1/2 animate-pulse rounded-full bg-slate-200/60 dark:bg-slate-700/50"></div>
                        </div>
                        <div class="h-5 w-16 shrink-0 animate-pulse rounded-full bg-slate-200/70 dark:bg-slate-700/60"></div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-[var(--color-border-subtle)] pt-3">
                        <div class="h-3 w-3/4 animate-pulse rounded-full bg-slate-200/60 dark:bg-slate-700/50"></div>
                        <div class="h-3 w-2/3 animate-pulse rounded-full bg-slate-200/60 dark:bg-slate-700/50"></div>
                    </div>
                </div>
            @endfor
        </div>
    @endif

    @if (! $mobileOnly)
        <div @class(['panel-card overflow-hidden', 'hidden lg:block' => $cards && ! $desktopOnly]) aria-hidden="true">
            <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] px-5 py-3">
                <div class="flex items-center gap-2 text-xs font-semibold text-[var(--color-text-muted)]">
                    <svg class="h-3.5 w-3.5 animate-spin text-brand-600 dark:text-brand-400" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                    Memuat data…
                </div>
                <div class="h-2.5 w-24 animate-pulse rounded-full bg-slate-200/80 dark:bg-slate-700/70"></div>
            </div>
            <div class="divide-y divide-[var(--color-border-subtle)]">
                @for ($r = 0; $r < max(3, (int) $rows); $r++)
                    <div class="grid items-center gap-4 px-5 py-3.5" style="grid-template-columns: repeat({{ max(2, (int) $cols) }}, minmax(0, 1fr));">
                        @for ($c = 0; $c < max(2, (int) $cols); $c++)
                            @if ($c === 0)
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 shrink-0 animate-pulse rounded-full bg-slate-200/80 dark:bg-slate-700/70"></div>
                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <div class="h-3 w-4/5 animate-pulse rounded-full bg-slate-200/80 dark:bg-slate-700/70"></div>
                                        <div class="h-2.5 w-3/5 animate-pulse rounded-full bg-slate-200/60 dark:bg-slate-700/50"></div>
                                    </div>
                                </div>
                            @elseif ($c === max(2, (int) $cols) - 1)
                                <div class="ml-auto h-6 w-16 animate-pulse rounded-lg bg-slate-200/70 dark:bg-slate-700/60"></div>
                            @else
                                <div class="h-3 animate-pulse rounded-full bg-slate-200/70 dark:bg-slate-700/60" style="width: {{ 55 + (($r * 13 + $c * 19) % 35) }}%;"></div>
                            @endif
                        @endfor
                    </div>
                @endfor
            </div>
        </div>
    @endif
</div>
