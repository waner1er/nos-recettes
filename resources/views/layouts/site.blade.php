<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />

        <title>{{ filled($title ?? null) ? $title.' – La Boîte à Recettes' : 'La Boîte à Recettes' }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        @vite(['resources/css/site.css', 'resources/js/site.js'])
    </head>
    <body class="min-h-screen">
        @if (auth()->check() && ! config('site.static_export'))
            <livewire:publish-site-button />
        @endif

        {{ $slot }}
    </body>
</html>
