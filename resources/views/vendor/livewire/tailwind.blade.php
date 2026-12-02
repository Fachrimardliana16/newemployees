@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = $scrollTo !== false
        ? "(\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()"
        : '';

    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $pageWindow = [];

    if ($lastPage <= 7) {
        $pageWindow = range(1, $lastPage);
    } else {
        $pageWindow[] = 1;

        $windowStart = max(2, $currentPage - 1);
        $windowEnd = min($lastPage - 1, $currentPage + 1);

        if ($windowStart > 2) {
            $pageWindow[] = '...';
        }

        for ($page = $windowStart; $page <= $windowEnd; $page++) {
            $pageWindow[] = $page;
        }

        if ($windowEnd < $lastPage - 1) {
            $pageWindow[] = '...';
        }

        $pageWindow[] = $lastPage;
    }
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center gap-3">
        <p class="text-center text-sm text-slate-500">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ $paginator->firstItem() }}</span>
            –
            <span class="font-semibold text-slate-700">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-semibold text-slate-700">{{ $paginator->total() }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                    <x-panel.icon name="chevron-left" class="h-4 w-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <button
                    type="button"
                    wire:click="previousPage('{{ $paginator->getPageName() }}')"
                    x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60"
                >
                    <x-panel.icon name="chevron-left" class="h-4 w-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                </button>
            @endif

            @foreach ($pageWindow as $page)
                @if ($page === '...')
                    <span class="inline-flex h-9 min-w-9 items-center justify-center px-1 text-sm text-slate-400" aria-hidden="true">…</span>
                @elseif ($page == $currentPage)
                    <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-brand-600 px-2 text-xs font-bold text-white">
                        {{ $page }}
                    </span>
                @else
                    <button
                        type="button"
                        wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                        class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        {{ $page }}
                    </button>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <button
                    type="button"
                    wire:click="nextPage('{{ $paginator->getPageName() }}')"
                    x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-brand-700 disabled:opacity-60"
                >
                    <span class="hidden sm:inline">Berikutnya</span>
                    <x-panel.icon name="chevron-right" class="h-4 w-4" />
                </button>
            @else
                <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <x-panel.icon name="chevron-right" class="h-4 w-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
