<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark']) data-appearance="{{ $appearance ?? 'system' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Point of sale') }} - {{ config('app.name', 'BakeryOS') }}</title>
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
        <link rel="icon" href="{{ $favicon }}">
        @fonts
        @viteReactRefresh
        @vite('resources/js/pos/main.tsx')
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        <div id="pos-root"></div>
        <script type="application/json" id="pos-config">@json($config)</script>
    </body>
</html>
