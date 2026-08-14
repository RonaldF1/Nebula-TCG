<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $producto->nombre }} - Nebula TCG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nebula-body">
    <!-- Header completo con buscador y menú -->
    <header class="sticky-top mb-4">
        <nav class="navbar navbar-expand-lg nebula-navbar">
            <div class="container-fluid">
                <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
                    <img src="{{ asset('images/logo-nebula.png') }}" alt="Nebula TCG" class="nebula-logo"
                         onerror="this.style.display='none'; document.getElementById('nebula-text-logo').style.display='inline';">
                    <span id="nebula-text-logo" class="fs-3 text-white fw-bold" style="display:none;">Nebula TCG</span>
                </a>
                <button class="navbar-toggler navbar-dark" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSets" aria-controls="navbarSets" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSets">
                    <!-- Menú de navegación por sets -->
                    <ul class="navbar-nav me-3 mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Base Set']) }}">Base Set</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Pokémon 151']) }}">Pokémon 151</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Prismatic Evolutions']) }}">Prismatic Evolutions</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Surging Sparks']) }}">Surging Sparks</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Mega Evolution']) }}">Mega Evolution</a></li>
                    </ul>

                    <!-- Formulario de búsqueda -->
                    <form class="d-flex nebula-search-form me-lg-5 my-3 my-lg-0" role="search" action="{{ route('catalogo.index') }}" method="GET">
                        <input class="form-control me-2 nebula-search-input" type="search" name="nombre" placeholder="Buscar productos, cartas, sets..." aria-label="Search">
                        <button class="btn btn-nebula-accent" type="submit">Buscar</button>
                    </form>

                    <!-- Accesos de Usuario y Carrito -->
                    <div class="d-flex align-items-center ms-auto ms-lg-0">
                        <a href="{{ route('profile.edit') }}" class="me-3 text-white" title="Mi cuenta"><i class="bi bi-person fs-4"></i></a>
                        <a href="/carrito" class="position-relative text-white" title="Carrito">
                            <i class="bi bi-cart fs-4"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill badge-red">0</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>
    </header>
    <div class="container mb-5">
        <div class="mb-3">
                </a>
                <a href="{{ route('catalogo.index') }}" class="btn btn-nebula-accent btn-sm ms-auto">
                <i class="bi bi-grid"></i> Volver al catálogo
                </a>
        </div>
    <div class="container mb-5">
        <div class="row ficha p-4">
            <div class="col-md-5">
                <img src="{{ $producto->imagen_url }}" class="w-100 rounded" alt="{{ $producto->nombre }}">
            </div>
            <div class="col-md-7">
                @if($producto->rareza)
                    <span class="badge badge-rareza mb-2">{{ $producto->rareza }}</span>
                @endif
                <h2>{{ $producto->nombre }}</h2>
                <p class="text-muted">{{ $producto->categoria->nombre }} @if($producto->set) · Set: {{ $producto->set }} @endif</p>

                <ul class="list-unstyled">
                    @if($producto->anio)<li><strong>Año:</strong> {{ $producto->anio }}</li>@endif
                    <li><strong>Idioma:</strong> {{ $producto->idioma }}</li>
                    <li><strong>Stock disponible:</strong> {{ $producto->stock }}</li>
                </ul>

                <p>{{ $producto->descripcion }}</p>

                <!-- Precio y formulario para agregar al carrito -->
                <div class="mb-4 mt-4">
                    <span class="fs-2 fw-bold text-white d-block mb-3">₡{{ number_format($producto->precio, 2) }}</span>

                    @if (Route::has('carrito.agregar') || Route::has('carrito.add'))
                        @php
                            $routeName = Route::has('carrito.agregar') ? 'carrito.agregar' : 'carrito.add';
                        @endphp
                        <form method="POST" action="{{ route($routeName, $producto) }}">
                            @csrf
                            <div class="d-flex align-items-center gap-2" style="max-width:340px;">
                                <input type="number" name="cantidad" value="1" min="1" max="{{ $producto->stock }}" class="form-control form-control-lg text-center" style="width: 80px;">
                                <button type="submit" class="btn btn-nebula-accent btn-lg fw-bold px-4 py-2 text-dark" {{ $producto->stock < 1 ? 'disabled' : '' }}>
                                    <i class="bi bi-cart-plus me-2"></i>Agregar al carrito
                                </button>
                            </div>
                        </form>
                    @else
                        <button class="btn btn-nebula-accent btn-lg fw-bold px-4 py-2 text-dark" disabled title="Disponible en la Fase 4">
                            <i class="bi bi-cart-plus me-2"></i>Agregar al carrito
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>


</html>