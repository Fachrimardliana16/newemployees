<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('color-scheme');
                var valid = saved === 'light' || saved === 'dark' ? saved : 'light dark';
                document.querySelector('meta[name="color-scheme"]').content = valid;
                var sysDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var resolved = valid === 'dark' || (valid === 'light dark' && sysDark) ? 'dark' : 'light';
                document.documentElement.dataset.theme = valid === 'light dark' ? 'system' : valid;
                document.documentElement.dataset.resolvedTheme = resolved;
            } catch (e) {}
        })();
    </script>
    <meta name="theme-color" content="#1D4ED8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/icons/icon-192x192.png">
    <link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">

    <title>{{ $title ?? config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="panel-app h-full bg-[var(--color-surface-canvas)] text-[var(--color-text-primary)] antialiased font-sans">
    <div class="h-full">
        {{ $slot }}
    </div>

    @stack('scripts')
</body>
</html>
