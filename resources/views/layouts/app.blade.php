<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b1020">

    <title>{{ config('app.name', 'Cortalezzi Visión') }} — Acceso Clínico</title>
    <link rel="icon" type="image/png" href="{{ asset('images/cortalezzi-pwa-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/cortalezzi-pwa-192.png') }}">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Scripts & Styles -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body style="margin: 0; padding: 0; background-color: #090d1a;">
    <div id="app">
        @auth
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/home') }}">
                    Cortalezzi Visión
                </a>
            </div>
        </nav>
        @endauth

        <main class="@auth py-4 @else p-0 m-0 @endauth">
            @yield('content')
        </main>
    </div>
</body>
</html>
