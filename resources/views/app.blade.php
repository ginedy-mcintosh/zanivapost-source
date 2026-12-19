@php($theme = data_get($page, 'props.auth.user.theme', 'light'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $htmlDir ?? 'ltr' }}" data-theme="{{ $theme }}" @class(['dark' => $theme === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @includeWhen(data_get($page, 'props.tracking'), 'partials.gtm')
        @include('partials.affonso')

        {{-- Resolves the "system" theme before the first paint and follows the
             OS setting while the page is open. Explicit themes are rendered by
             the server; resources/js/preferences.ts keeps both in step. --}}
        <script>
            (function () {
                var root = document.documentElement;
                var media = window.matchMedia('(prefers-color-scheme: dark)');
                var apply = function () {
                    if (root.dataset.theme === 'system') {
                        root.classList.toggle('dark', media.matches);
                    }
                };
                apply();
                media.addEventListener('change', apply);
            })();
        </script>

        {{-- Inline page-paint background. Matches `--background` so the
             first paint doesn't flash before CSS loads. --}}
        <style>
            html {
                background-color: #ffffff;
                color-scheme: light;
            }

            html.dark {
                background-color: #111111;
                color-scheme: dark;
            }
        </style>

        <title data-inertia>{{ config('app.name', 'ZanivaPost') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        {{-- ZanivaPost link preview (Open Graph), in the language of the page. Inline
             @php() only: a block @php here would be swallowed by the one on line 1. --}}
        @php($ogLanguage = in_array(substr(app()->getLocale(), 0, 2), ['es', 'pt'], true) ? substr(app()->getLocale(), 0, 2) : 'en')
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name', 'ZanivaPost') }}">
        <meta property="og:title" content="{{ config('app.name', 'ZanivaPost') }}">
        <meta property="og:image" content="{{ asset('images/zanivapost/og-'.$ogLanguage.'.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ asset('images/zanivapost/og-'.$ogLanguage.'.png') }}">

        <!-- Fonts: Inter (UI body), Outfit (headings), JetBrains Mono (code/tokens). -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&family=Outfit:wght@400;500;600;700&family=Roboto+Slab:wght@700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @includeWhen(data_get($page, 'props.tracking'), 'partials.gtm-noscript')
        @inertia
    </body>
</html>
