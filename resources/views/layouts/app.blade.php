<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Nebula TCG - Tienda Pokémon') }}</title>

        <!-- Ícono de la pestaña / Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('images/logo-nebula.png') }}?v=1">

        <!-- Fuentes -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Bootstrap 5 CSS y Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

        <!-- Tu hoja de estilos personalizada -->
        <link rel="stylesheet" href="{{ asset('css/nebula.css') }}">

        <!-- Scripts de Vite (si los utilizas) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="nebula-body min-vh-100 d-flex flex-column">
        
        <!-- Navbar Superior de Bootstrap -->
        @include('layouts.navigation')

        <!-- Page Heading (Encabezado opcional) -->
        @isset($header)
            <header class="bg-dark text-white py-3 shadow-sm border-bottom border-secondary">
                <div class="container">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <!-- Page Content -->
        <main class="flex-grow-1">
            {{ $slot }}
        </main>

        <!-- Bootstrap 5 JS Bundle -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>