<!DOCTYPE html>
<html lang="id" class="h-full bg-[var(--color-surface-canvas)]">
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
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SIMPEG PDAM">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="/images/icons/icon-192x192.png">
    <link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
    <title>Masuk — SIMPEG Perumda Air Minum Tirta Perwira</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="panel-app min-h-full bg-[var(--color-surface-canvas)] text-[var(--color-text-primary)] antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
