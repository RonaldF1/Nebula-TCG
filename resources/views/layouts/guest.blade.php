<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Nebula') }}</title>
        <!-- Ícono de la pestaña / Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('images/logo-nebula.png') }}?v=1">
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Bootstrap Icons -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

        <!-- Scripts -->
        @vite(['resources/css/auth.css', 'resources/js/app.js'])

        <style>
            /* Estilo FORZADO para la tarjeta del formulario */
            .card-login-solida {
                background-color: #1e293b !important;
                color: #ffffff !important;
                border: 1px solid #475569 !important;
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7) !important;
            }
        </style>

        <!-- Carga el fondo personalizado si existe, de lo contrario carga el de login -->
        @if(isset($style))
            {{ $style }}
        @else
            <style>
                .auth-bg {
                    background: linear-gradient(rgba(15, 23, 42, 0.55), rgba(15, 23, 42, 0.55)), url('{{ asset("images/fondo_logins.png") }}') no-repeat center center fixed !important;
                    background-size: cover !important;
                }
            </style>
        @endif
    </head>
    <body class="font-sans antialiased auth-bg relative min-h-screen">
        
        <!-- Contenedor Principal -->
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
            <div>
                <a href="{{ url('/') }}">
                    <x-application-logo class="w-20 h-20 fill-current text-white drop-shadow-md" />
                </a>
            </div>

            <!-- CUADRO: Formulario con color sólido -->
            <div class="card-login-solida w-full sm:max-w-md mt-6 px-6 py-6 overflow-hidden sm:rounded-xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>