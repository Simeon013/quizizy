<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#FCFDFF" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#121834" media="(prefers-color-scheme: dark)">
        {{-- Ce que montre un lien collé dans WhatsApp, Facebook ou un SMS (lu sur le HTML, sans JavaScript). --}}
        @php($partage ??= \App\Partage\Partage::accueil())
        <title inertia>{{ $partage->titre }}</title>
        <meta name="description" content="{{ $partage->description }}">
        <meta property="og:site_name" content="Eurêka">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="fr_FR">
        <meta property="og:title" content="{{ $partage->titre }}">
        <meta property="og:description" content="{{ $partage->description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ \App\Partage\Partage::url($partage) }}">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $partage->titreImage }}, sur une page de cahier, avec Gribouille">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        {{-- Thème choisi posé avant le premier rendu : pas d'éclair blanc en cahier de nuit. --}}
        <script>
            try { var t = localStorage.getItem('eureka:theme'); if (t === 'clair' || t === 'sombre') document.documentElement.dataset.theme = t; } catch (e) {}
        </script>
        @vite(['resources/js/app.js'])
        <x-inertia::head />
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
