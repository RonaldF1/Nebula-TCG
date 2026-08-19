<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nebula TCG - Tienda Pokémon</title>
    <!-- Ícono de la pestaña / Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-nebula.png') }}?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nebula-body">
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
                    <!-- Menú de la izquierda sin me-auto para dar espacio al buscador -->
                    <ul class="navbar-nav me-3 mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Base Set']) }}">Base Set</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Pokémon 151']) }}">Pokémon 151</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Prismatic Evolutions']) }}">Prismatic Evolutions</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Surging Sparks']) }}">Surging Sparks</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Mega Evolution']) }}">Mega Evolution</a></li>
                    </ul>

                    <!-- Formulario de Búsqueda ampliado hacia la izquierda -->
                    <form class="d-flex nebula-search-form me-lg-5 my-3 my-lg-0" role="search" action="{{ route('catalogo.index') }}" method="GET">
                        <input class="form-control me-2 nebula-search-input" type="search" name="nombre" placeholder="Buscar productos, cartas, sets..." aria-label="Search">
                        <button class="btn btn-nebula-accent" type="submit">Buscar</button>
                    </form>

                    <!-- Accesos de Usuario y Carrito -->
                    <div class="d-flex align-items-center ms-auto ms-lg-0 gap-3">
                        
                        <!-- Menú Admin (Solo visible para administradores) -->
                        @auth
                            @if(auth()->user()->es_admin)
                                <div class="dropdown">
                                    <a class="text-warning fw-bold text-decoration-none dropdown-toggle d-flex align-items-center gap-1" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-shield-lock-fill fs-5"></i> <span class="d-none d-md-inline">Admin</span>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-dark shadow">
                                        <li><a class="dropdown-item py-2" href="{{ route('admin.productos.index') }}"><i class="bi bi-box-seam me-2 text-white-50"></i>Productos</a></li>
                                        <li><a class="dropdown-item py-2" href="{{ route('admin.productos.create') }}"><i class="bi bi-plus-circle me-2 text-white-50"></i>Crear Producto</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item py-2" href="{{ route('admin.reportes.ventas-mes') }}"><i class="bi bi-graph-up me-2 text-white-50"></i>Reportes</a></li>
                                        <li><a class="dropdown-item py-2" href="{{ route('admin.reportes.ventas-cliente') }}"><i class="bi bi-people me-2 text-white-50"></i>Reportes por Cliente</a></li>
                                    </ul>
                                </div>
                            @endif
                        @endauth

                        <!-- Acceso al perfil -->
                        <a href="{{ route('profile.edit') }}" class="text-white text-decoration-none" title="Mi cuenta">
                            <i class="bi bi-person fs-4"></i>
                        </a>
                        
                        <!-- Carrito -->
                        @include('partials.cart-badge')
                    </div>
                </div>
            </div>
        </nav>
    </header>


    <div class="row mt-1 mb-1">
        <div class="col-12 text-center">
            <a href="{{ route('catalogo.index') }}" class="btn btn-md btn-nebula-accent">Ver catálogo completo</a>
        </div>
    </div>


    <div class="container">

        <!-- Sección Cartas Destacadas -->
        <div class="row mb-3">
            <div class="col-12">
                <h2 class="h3 fw-bold text-white">Cartas destacadas</h2>
                <p class="text-muted">Las cartas ex más codiciadas de nuestras colecciones.</p>
            </div>
        </div>

        <div class="row g-4 justify-content-center mb-5">
            @php
                $cartasDestacadas = [
                    [
                        'nombre' => 'Leafeon ex',
                        'set' => 'Prismatic Evolutions',
                        'imagen' => 'leafeon-ex-prismatic-evolutions.png',
                        'badge' => 'Prismatic',
                        'badge_class' => 'badge-yellow'
                    ],
                    [
                        'nombre' => 'Pikachu ex',
                        'set' => 'Surging Sparks',
                        'imagen' => 'pikachu-ex-surging-sparks.png',
                        'badge' => 'Destacado',
                        'badge_class' => 'badge-yellow'
                    ],
                    [
                        'nombre' => 'Charizard ex',
                        'set' => 'Pokémon 151',
                        'imagen' => 'charizard-ex.png',
                        'badge' => 'Leyenda',
                        'badge_class' => 'badge-red'
                    ],
                    [
                        'nombre' => 'Lillie ex',
                        'set' => 'Mega Evolution',
                        'imagen' => 'lillie-ex-mega-evolution.png',
                        'badge' => 'Exclusivo',
                        'badge_class' => 'badge-blue'
                    ],
                    [
                        'nombre' => 'Mega Gengar ex',
                        'set' => 'Mega Evolution',
                        'imagen' => 'mega-gengar-ex-mega-evolution.png',
                        'badge' => 'Popular',
                        'badge_class' => 'badge-red'
                    ],
                ];
            @endphp

            @foreach($cartasDestacadas as $carta)
                @php
                    $nombreBase = pathinfo($carta['imagen'], PATHINFO_FILENAME);
                    $extensiones = ['png', 'jpg', 'jpeg', 'webp'];
                    $imgCartaUrl = null;

                    foreach ($extensiones as $ext) {
                        $rutaPrueba = public_path('images/productos/' . $carta['set'] . '/' . $nombreBase . '.' . $ext);
                        if (file_exists($rutaPrueba)) {
                            $imgCartaUrl = asset('images/productos/' . rawurlencode($carta['set']) . '/' . $nombreBase . '.' . $ext);
                            break;
                        }
                    }

                    if (!$imgCartaUrl) {
                        $imgCartaUrl = 'https://placehold.co/340x480/161b26/38bdf8?text=' . urlencode($carta['nombre']);
                    }
                @endphp
                <div class="col-6 col-sm-4 col-md-3 col-lg-2 d-flex justify-content-center">
                    <div class="card card-product h-100 shadow-sm w-100">
                        <a href="{{ route('catalogo.index', ['nombre' => $carta['nombre']]) }}" class="d-block p-2 text-center text-decoration-none">
                            <div class="position-relative mb-2">
                                <span class="badge {{ $carta['badge_class'] }} position-absolute top-0 start-0 m-1">{{ $carta['badge'] }}</span>
                                <img src="{{ $imgCartaUrl }}" 
                                     onerror="this.onerror=null; this.src='https://placehold.co/340x480/161b26/38bdf8?text={{ urlencode($carta['nombre']) }}';"
                                     class="img-fluid rounded" 
                                     style="height:240px; object-fit:contain;" 
                                     alt="{{ $carta['nombre'] }}">
                            </div>
                            <h5 class="card-title h6 fw-bold mb-1 text-white">{{ $carta['nombre'] }}</h5>
                            <p class="card-text small text-muted mb-0">{{ $carta['set'] }}</p>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div> 

   <!-- Video del home (100% Full Width) -->
<!-- Video del home sin controles al pasar el mouse -->
<div class="container-fluid px-0 my-5">
    <div class="ratio ratio-21x9 shadow-lg overflow-hidden">
        <video autoplay muted loop playsinline class="h-90 start-50 translate-middle-x" style="width: 95%; object-fit: cover; pointer-events: none;">
            <source src="{{ asset('videos/banner-home.mp4') }}" type="video/mp4">
            Tu navegador no soporta la reproducción de video.
        </video>
    </div>
</div>

    <div class="container"> <!-- Abrimos de nuevo el container -->

        <!-- Sección Sets Destacados -->
        <div class="row mb-3">
            <div class="col-12">
                <h2 class="h3 fw-bold text-white">Sets destacados</h2>
                <p class="text-muted">Haz clic en un set para ver sus productos.</p>
            </div>
        </div>

        <div class="row g-4 justify-content-center">
            @php
                $portadasSets = [
                    'Base Set'             => 'caja-base-set',
                    'Pokémon 151'          => 'caja-pokemon-151',
                    'Prismatic Evolutions' => 'caja-prismatic-evolutions',
                    'Surging Sparks'       => 'caja-surging-sparks',
                    'Mega Evolution'       => 'caja-mega-evolution',
                ];
            @endphp

            @foreach($portadasSets as $setName => $nombreBase)
                @php
                    $extensiones = ['png', 'jpg', 'jpeg', 'webp'];
                    $imgUrl = null;

                    foreach ($extensiones as $ext) {
                        $rutaPrueba = public_path('images/productos/' . $setName . '/' . $nombreBase . '.' . $ext);
                        if (file_exists($rutaPrueba)) {
                            $imgUrl = asset('images/productos/' . rawurlencode($setName) . '/' . $nombreBase . '.' . $ext);
                            break;
                        }
                    }

                    if (!$imgUrl) {
                        $imgUrl = 'https://placehold.co/400x220/161b26/facc15?text=' . urlencode($setName);
                    }
                @endphp
                <div class="col-6 col-sm-4 col-md-3 col-lg-2 d-flex justify-content-center">
                    <div class="card h-100 card-product" style="width:340px;">
                        <a href="{{ route('catalogo.index', ['set' => $setName]) }}" class="d-block h-100">
                            <img src="{{ $imgUrl }}" 
                                 onerror="this.onerror=null; this.src='https://placehold.co/400x220/161b26/facc15?text={{ urlencode($setName) }}';"
                                 class="w-100 h-100" 
                                 style="object-fit:cover; height:340px; border-radius:0.75rem; display:block; margin:0 auto;" 
                                 alt="{{ $setName }}">
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Categorías destacadas -->
        <div class="row mb-4 mt-5">
            <div class="col-12">
                <h2 class="h3 fw-bold text-white">Categorías destacadas</h2>
            </div>
        </div>

        <div class="row g-4">
            @php
                // Se verifica si $categorias existe en esta vista antes de intentar buscar (por si no se pasa desde HomeController)
                $cartas = isset($categorias) ? $categorias->firstWhere('slug', 'cartas-individuales') : null;
                $sobres = isset($categorias) ? $categorias->firstWhere('slug', 'sobres') : null;
                $cajas = isset($categorias) ? $categorias->firstWhere('slug', 'cajas') : null;
                $accesorios = isset($categorias) ? $categorias->firstWhere('slug', 'accesorios') : null;
            @endphp

            <div class="col-md-6 col-xl-3">
                <div class="card card-product h-100 shadow-sm">
                    <div class="card-body">
                        <span class="badge badge-yellow mb-3">Más vendidos</span>
                        <h5 class="card-title">Cartas Pokémon</h5>
                        <p class="card-text text-muted">Cartas individuales, ediciones especiales y piezas raras.</p>
                        <a href="{{ $cartas ? route('catalogo.index', ['categoria' => $cartas->slug]) : route('catalogo.index') }}" class="btn btn-nebula-primary">Ver colección</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card card-product h-100 shadow-sm">
                    <div class="card-body">
                        <span class="badge badge-blue mb-3">Nuevo</span>
                        <h5 class="card-title">Sobres de boosters</h5>
                        <p class="card-text text-muted">Sobres para abrir y descubrir cartas de tus sets favoritos.</p>
                        <a href="{{ $sobres ? route('catalogo.index', ['categoria' => $sobres->slug]) : route('catalogo.index') }}" class="btn btn-nebula-primary">Explorar sobres</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card card-product h-100 shadow-sm">
                    <div class="card-body">
                        <span class="badge badge-red mb-3">Colección</span>
                        <h5 class="card-title">Cajas de colección</h5>
                        <p class="card-text text-muted">Cajas premium ideales para coleccionistas y fanáticos.</p>
                        <a href="{{ $cajas ? route('catalogo.index', ['categoria' => $cajas->slug]) : route('catalogo.index') }}" class="btn btn-nebula-primary">Ver cajas</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card card-product h-100 shadow-sm">
                    <div class="card-body">
                        <span class="badge badge-yellow mb-3">Exclusivo</span>
                        <h5 class="card-title">Accesorios</h5>
                        <p class="card-text text-muted">Fundas, carpetas y dados para tu colección.</p>
                        <a href="{{ $accesorios ? route('catalogo.index', ['categoria' => $accesorios->slug]) : route('catalogo.index') }}" class="btn btn-nebula-primary">Ver accesorios</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-5 mb-5">
            <div class="col-12 text-center">
                <a href="{{ route('catalogo.index') }}" class="btn btn-lg btn-nebula-accent">Ver catálogo completo</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

<!-- Footer sencillo -->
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

</html>