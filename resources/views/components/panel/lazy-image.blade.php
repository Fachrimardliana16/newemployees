@props([
    'src' => null,
    'alt' => '',
    'class' => 'h-9 w-9 rounded-full object-cover',
    'wrapperClass' => '',
    'fallback' => null,
    'fallbackClass' => 'flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700 dark:bg-brand-900/40 dark:text-brand-200',
])

@if (filled($src))
    <div
        x-data="{ loaded: false, failed: false }"
        x-init="if ($refs.img && $refs.img.complete && $refs.img.naturalWidth > 0) { loaded = true }"
        class="relative shrink-0 overflow-hidden {{ $wrapperClass !== '' ? $wrapperClass : $class }}"
    >
        <div
            x-show="! loaded && ! failed"
            aria-hidden="true"
            class="absolute inset-0 animate-pulse bg-slate-200/80 dark:bg-slate-700/70"
        ></div>

        <img
            x-ref="img"
            x-show="! failed"
            x-on:load="loaded = true"
            x-on:error="failed = true"
            src="{{ $src }}"
            alt="{{ $alt }}"
            loading="lazy"
            decoding="async"
            fetchpriority="low"
            :class="loaded ? 'opacity-100' : 'opacity-0'"
            class="h-full w-full object-cover transition-opacity duration-300"
        >

        <template x-if="failed">
            <div class="{{ $fallbackClass }} h-full w-full">
                {{ $fallback ?? \App\Support\PanelFormat::initial($alt) }}
            </div>
        </template>
    </div>
@else
    <div class="{{ $fallbackClass }}">
        {{ $fallback ?? \App\Support\PanelFormat::initial($alt) }}
    </div>
@endif
