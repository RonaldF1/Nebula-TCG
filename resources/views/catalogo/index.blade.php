<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo - Nebula TCG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nebula-body d-flex flex-column min-vh-100">

    <!-- Header / Navbar -->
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
                    <!-- Menú de la izquierda -->
                    <ul class="navbar-nav me-3 mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Base Set']) }}">Base Set</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Pokémon 151']) }}">Pokémon 151</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Prismatic Evolutions']) }}">Prismatic Evolutions</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Surging Sparks']) }}">Surging Sparks</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Mega Evolution']) }}">Mega Evolution</a></li>
                        <li class="nav-item"><a class="nav-link text-warning fw-bold" href="{{ route('catalogo.index', ['nombre' => 'PSA']) }}"><i class="bi bi-patch-check-fill me-1"></i>Cartas PSA</a></li>
                    </ul>

                    <!-- Formulario de Búsqueda -->
                    <form class="d-flex nebula-search-form me-lg-5 my-3 my-lg-0" role="search" action="{{ route('catalogo.index') }}" method="GET">
                        <input class="form-control me-2 nebula-search-input" type="search" name="nombre" placeholder="Buscar productos, cartas, sets..." aria-label="Search">
                        <button class="btn btn-nebula-accent" type="submit">Buscar</button>
                    </form>

                    <!-- Accesos de Usuario y Carrito -->
                    <div class="d-flex align-items-center ms-auto ms-lg-0">
                        <a href="{{ route('profile.edit') }}" class="me-3 text-white" title="Mi cuenta"><i class="bi bi-person fs-4"></i></a>
                        @include('partials.cart-badge')
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="container mb-5 flex-grow-1">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h2 class="h3 fw-bold text-white m-0">Catálogo</h2>
        <a href="{{ route('home') }}" class="btn btn-nebula-accent btn-md">
            <i class="bi bi-grid"></i> Volver al inicio
        </a>
    </div>

    <!-- Fila principal con espaciado g-4 -->
    <div class="row g-4">

        {{-- Productos vistos recientemente (Fase 6) --}}
        @include('partials.recently-viewed')

        <div class="row">
            <!-- 1. Botón para abrir filtros (SOLO VISIBLE EN MÓVILES) -->
            <div class="col-12 d-lg-none mb-3">
                <button class="btn btn-nebula-accent w-100 fw-bold d-flex align-items-center justify-content-center gap-2" 
                        type="button" 
                        data-bs-toggle="collapse" 
                        data-bs-target="#filtrosCollapse" 
                        aria-expanded="false" 
                        aria-controls="filtrosCollapse">
                    <i class="bi bi-funnel-fill"></i> Filtrar productos
                </button>
            </div>

            <!-- 2. Columna / Panel de Filtros -->
            <div class="col-lg-3">
                <div class="collapse d-lg-block mb-4" id="filtrosCollapse">
                    <div class="p-3 rounded style-filtros-box" style="background-color: #111622; border: 1px solid #1e293b;">
                        <h5 class="fw-bold text-white mb-3">Filtros</h5>
                        
                        <form method="GET" action="{{ route('catalogo.index') }}">
                            <!-- Nombre -->
                            <div class="mb-3">
                                <label class="form-label text-white-50">Nombre</label>
                                <input type="text" name="nombre" class="form-control bg-dark text-white border-secondary" placeholder="Ej. Charizard" value="{{ request('nombre') }}">
                            </div>

                            <!-- Categoría -->
                            <div class="mb-3">
                                <label class="form-label text-white-50">Categoría</label>
                                <select name="categoria_id" class="form-select bg-dark text-white border-secondary">
                                    <option value="">Todas</option>
                                    @foreach($categorias as $categoria)
                                        <option value="{{ $categoria->id }}" @selected(request('categoria_id') == $categoria->id)>
                                            {{ $categoria->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Set -->
                            <div class="mb-3">
                                <label class="form-label text-white-50">Set</label>
                                <select name="set" class="form-select bg-dark text-white border-secondary">
                                    <option value="">Todos</option>
                                    @foreach($sets as $set)
                                        <option value="{{ $set }}" @selected(request('set') == $set)>{{ $set }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Rareza -->
                            <div class="mb-3">
                                <label class="form-label text-white-50">Rareza</label>
                                <select name="rareza" class="form-select bg-dark text-white border-secondary">
                                    <option value="">Todas</option>
                                    @foreach($rarezas as $rareza)
                                        <option value="{{ $rareza }}" @selected(request('rareza') == $rareza)>{{ $rareza }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Precio Mínimo -->
                            <div class="mb-3">
                                <label class="form-label text-white-50">Precio mínimo (₡)</label>
                                <input type="number" name="precio_min" class="form-control bg-dark text-white border-secondary" value="{{ request('precio_min') }}">
                            </div>

                            <!-- Precio Máximo -->
                            <div class="mb-3">
                                <label class="form-label text-white-50">Precio máximo (₡)</label>
                                <input type="number" name="precio_max" class="form-control bg-dark text-white border-secondary" value="{{ request('precio_max') }}">
                            </div>

                            <!-- Botones -->
                            <button type="submit" class="btn btn-nebula-accent w-100 fw-bold">Aplicar filtros</button>
                            <a href="{{ route('catalogo.index') }}" class="btn btn-outline-secondary w-100 mt-2">Limpiar</a>
                        </form>
                    </div>
                </div>
            </div>

            <!-- 3. Columna de Resultados / Productos -->
            <div class="col-lg-9">
                <p class="text-white-50 mb-3">{{ $productos->total() }} producto(s) encontrado(s).</p>

                <div class="row g-4">
                    @forelse($productos as $producto)
                        <div class="col-sm-6 col-md-4">
                            <div class="card card-product h-100">
                                <a href="{{ route('catalogo.show', $producto) }}">
                                    <img src="{{ $producto->imagen_url }}" class="w-100" style="height:220px; object-fit:cover;" alt="{{ $producto->nombre }}">
                                </a>
                                <div class="card-body">
                                    @if($producto->rareza)
                                        <span class="badge badge-rareza mb-2">{{ $producto->rareza }}</span>
                                    @endif
                                    <h6 class="card-title">{{ $producto->nombre }}</h6>
                                    <p class="card-text small text-muted mb-1">{{ $producto->categoria->nombre }} @if($producto->set) · {{ $producto->set }} @endif</p>
                                    <p class="card-text fw-bold">₡{{ number_format($producto->precio, 2) }}</p>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-sm btn-nebula-primary flex-fill">Ver detalle</a>
                                        <form method="POST" action="{{ route('carrito.agregar', $producto) }}" class="js-add-to-cart-form flex-fill" data-producto-nombre="{{ $producto->nombre }}">
                                            @csrf
                                            <input type="hidden" name="cantidad" value="1">
                                            <button type="submit" class="btn btn-sm btn-nebula-accent w-100" {{ $producto->stock < 1 ? 'disabled' : '' }} title="Agregar al carrito">
                                                <i class="bi bi-cart-plus"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-warning">No se encontraron productos con esos filtros.</div>
                        </div>
                    @endforelse
                </div>

                <div class="mt-4">
                    {{ $productos->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="mt-auto py-4 border-top border-secondary text-white-50" style="background-color: #0f172a;">
        <div class="container">
            <div class="row align-items-center gy-3">
                <!-- Nombre y Copyright -->
                <div class="col-md-4 text-center text-md-start">
                    <span class="fw-bold text-white fs-5">Nebula TCG</span>
                    <p class="mb-0 small text-muted">&copy; {{ date('Y') }} Todos los derechos reservados.</p>
                </div>

                <!-- Navegación rápida -->
                <div class="col-md-4 text-center">
                    <a href="{{ route('home') }}" class="text-white-50 text-decoration-none me-3 hover-white">Inicio</a>
                    <a href="{{ route('catalogo.index') }}" class="text-white-50 text-decoration-none me-3 hover-white">Catálogo</a>
                    <a href="/carrito" class="text-white-50 text-decoration-none hover-white">Carrito</a>
                </div>

                <!-- Redes sociales / Iconos -->
                <div class="col-md-4 text-center text-md-end fs-5">
                    <a href="#" class="text-white-50 me-3"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="text-white-50 me-3"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="text-white-50"><i class="bi bi-discord"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
