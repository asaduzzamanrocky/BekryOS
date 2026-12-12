<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Point of Sale - {{ config('app.name', 'BakeryOS') }}</title>
        <script>
            (function () {
                if (
                    @json($appearance ?? 'system') === 'system' &&
                    window.matchMedia('(prefers-color-scheme: dark)').matches
                ) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>
        @fonts
        @viteReactRefresh
        @vite('resources/js/pos/main.tsx')
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        <div id="pos-root"></div>
    </body>
</html>
