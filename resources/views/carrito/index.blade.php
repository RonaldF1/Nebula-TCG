<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tu carrito - Nebula TCG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nebula-body cart-page d-flex flex-column min-vh-100">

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
                    <ul class="navbar-nav me-3 mb-2 mb-lg-0">
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Base Set']) }}">Base Set</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Pokémon 151']) }}">Pokémon 151</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Prismatic Evolutions']) }}">Prismatic Evolutions</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Surging Sparks']) }}">Surging Sparks</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('catalogo.index', ['set' => 'Mega Evolution']) }}">Mega Evolution</a></li>
                    </ul>

                    <form class="d-flex nebula-search-form me-lg-5 my-3 my-lg-0" role="search" action="{{ route('catalogo.index') }}" method="GET">
                        <input class="form-control me-2 nebula-search-input" type="search" name="nombre" placeholder="Buscar productos, cartas, sets..." aria-label="Search">
                        <button class="btn btn-nebula-accent" type="submit">Buscar</button>
                    </form>

                    <div class="d-flex align-items-center ms-auto ms-lg-0">
                        <a href="{{ route('profile.edit') }}" class="me-3 text-white" title="Mi cuenta"><i class="bi bi-person fs-4"></i></a>
                        @include('partials.cart-badge')
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- Zona para toasts de feedback (JS los inyecta aquí) -->
    <div id="cart-toast-container" class="cart-toast-container" aria-live="polite" aria-atomic="true"></div>

    <main class="container mb-5 flex-grow-1" id="carrito-app" data-cart-app>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <h2 class="h3 fw-bold text-white mb-0">
                <i class="bi bi-cart3 me-2"></i>Tu carrito
            </h2>
            <a href="{{ route('catalogo.index') }}" class="text-decoration-none text-white-50 hover-white">
                <i class="bi bi-arrow-left me-1"></i>Seguir comprando
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($cart->items->isEmpty())
            <!-- Carrito vacío -->
            <div class="empty-cart text-center py-5" data-empty-state>
                <i class="bi bi-cart-x display-1 text-white-50"></i>
                <h3 class="text-white fw-bold mt-4">Tu carrito está vacío</h3>
                <p class="text-white-50 mb-4">Todavía no has agregado productos a tu carrito.</p>
                <a href="{{ route('catalogo.index') }}" class="btn btn-nebula-accent btn-lg fw-bold px-4">
                    <i class="bi bi-shop me-2"></i>Explorar productos
                </a>
            </div>
        @else
            <div class="row g-4">
                <!-- Columna izquierda: artículos -->
                <div class="col-lg-8">
                    <div class="d-flex flex-column gap-3" data-cart-items>
                        @foreach ($cart->items as $item)
                            <div class="card cart-item-card" data-cart-item data-item-id="{{ $item->id }}">
                                <div class="card-body">
                                    <div class="row g-3 align-items-center">
                                        <!-- Imagen -->
                                        <div class="col-4 col-md-2">
                                            <a href="{{ route('catalogo.show', $item->producto) }}">
                                                <img src="{{ $item->producto->imagen_url }}" alt="{{ $item->producto->nombre }}" class="cart-item-card__img">
                                            </a>
                                        </div>

                                        <!-- Info del producto -->
                                        <div class="col-8 col-md-4">
                                            <a href="{{ route('catalogo.show', $item->producto) }}" class="text-decoration-none">
                                                <h6 class="text-white fw-bold mb-1">{{ $item->producto->nombre }}</h6>
                                            </a>
                                            <p class="text-white-50 small mb-1">
                                                {{ $item->producto->categoria->nombre }}
                                                @if ($item->producto->set) &middot; {{ $item->producto->set }} @endif
                                            </p>
                                            <p class="text-white-50 small mb-0">Precio unitario: ₡{{ number_format($item->producto->precio, 2) }}</p>

                                            @if ($item->excede_stock)
                                                <p class="text-warning small mb-0 mt-1" data-stock-warning>
                                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                                    Solo quedan {{ $item->producto->stock }} disponibles.
                                                </p>
                                            @elseif ($item->producto->stock <= 5)
                                                <p class="text-white-50 small mb-0 mt-1">
                                                    Quedan {{ $item->producto->stock }} en stock.
                                                </p>
                                            @endif
                                        </div>

                                        <!-- Controles de cantidad -->
                                        <div class="col-6 col-md-3">
                                            <form method="POST" action="{{ route('carrito.actualizar', $item) }}" class="js-update-qty-form" data-producto-nombre="{{ $item->producto->nombre }}">
                                                @csrf
                                                @method('PATCH')
                                                <div class="qty-stepper js-qty-stepper">
                                                    <button type="button" class="qty-stepper__btn" data-qty-decrease aria-label="Disminuir cantidad">&minus;</button>
                                                    <input
                                                        type="number"
                                                        name="cantidad"
                                                        value="{{ $item->cantidad }}"
                                                        min="1"
                                                        max="{{ $item->producto->stock }}"
                                                        class="qty-stepper__input js-auto-submit"
                                                        data-qty-input
                                                        inputmode="numeric"
                                                    >
                                                    <button type="button" class="qty-stepper__btn" data-qty-increase aria-label="Aumentar cantidad">&plus;</button>
                                                </div>
                                            </form>
                                        </div>

                                        <!-- Subtotal -->
                                        <div class="col-4 col-md-2 text-md-end">
                                            <span class="text-white-50 small d-block d-md-none">Subtotal</span>
                                            <span class="fw-bold text-white fs-5" data-item-subtotal>₡{{ number_format($item->subtotal, 2) }}</span>
                                        </div>

                                        <!-- Eliminar -->
                                        <div class="col-2 col-md-1 text-end">
                                            <form method="POST" action="{{ route('carrito.eliminar', $item) }}" class="js-remove-form" data-producto-nombre="{{ $item->producto->nombre }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-remove-item" title="Eliminar producto" aria-label="Eliminar {{ $item->producto->nombre }} del carrito">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3">
                        <form method="POST" action="{{ route('carrito.vaciar') }}" class="js-clear-cart-form" onsubmit="return confirm('¿Vaciar todo el carrito?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-trash3 me-1"></i>Vaciar carrito
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Columna derecha: resumen -->
                <div class="col-lg-4">
                    <div class="card summary-card" data-cart-summary>
                        <div class="card-body">
                            <h5 class="text-white fw-bold mb-3">Resumen del pedido</h5>

                            <div class="d-flex justify-content-between text-white-50 mb-2">
                                <span>Subtotal</span>
                                <span data-summary-subtotal>₡{{ number_format($resumen['subtotal'], 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between text-white-50 mb-2">
                                <span>Impuestos ({{ number_format($resumen['tax_rate'] * 100, 0) }}%)</span>
                                <span data-summary-impuesto>₡{{ number_format($resumen['impuesto'], 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between text-white-50 mb-2">
                                <span>Envío</span>
                                <span data-summary-envio>
                                    {{ $resumen['envio'] > 0 ? '₡'.number_format($resumen['envio'], 2) : 'Gratis' }}
                                </span>
                            </div>

                            @if ($resumen['envio_gratis_restante'] > 0)
                                <p class="small text-nebula-blue mb-3" data-summary-envio-hint>
                                    <i class="bi bi-truck"></i>
                                    Agrega ₡{{ number_format($resumen['envio_gratis_restante'], 2) }} más para envío gratis.
                                </p>
                            @else
                                <p class="small text-nebula-blue mb-3" data-summary-envio-hint style="{{ $resumen['envio_gratis_restante'] > 0 ? '' : 'display:none;' }}"></p>
                            @endif

                            <hr class="border-secondary">

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <span class="fs-5 fw-bold text-white">Total</span>
                                <span class="cart-total" data-summary-total>₡{{ number_format($resumen['total'], 2) }}</span>
                            </div>

                            <a
                                href="{{ route('checkout.index') }}"
                                class="btn btn-nebula-accent btn-lg fw-bold w-100 mb-2"
                            >
                                <i class="bi bi-credit-card me-2"></i>Proceder al pago
                            </a>
                            <a href="{{ route('catalogo.index') }}" class="btn btn-outline-light w-100">
                                Seguir comprando
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </main>

    <!-- Footer -->
    <footer class="mt-auto py-4 border-top border-secondary text-white-50" style="background-color: #0f172a;">
        <div class="container">
            <div class="row align-items-center gy-3">
                <div class="col-md-4 text-center text-md-start">
                    <span class="fw-bold text-white fs-5">Nebula TCG</span>
                    <p class="mb-0 small text-muted">&copy; {{ date('Y') }} Todos los derechos reservados.</p>
                </div>
                <div class="col-md-4 text-center">
                    <a href="{{ route('home') }}" class="text-white-50 text-decoration-none me-3 hover-white">Inicio</a>
                    <a href="{{ route('catalogo.index') }}" class="text-white-50 text-decoration-none me-3 hover-white">Catálogo</a>
                    <a href="{{ route('carrito.index') }}" class="text-white-50 text-decoration-none hover-white">Carrito</a>
                </div>
                <div class="col-md-4 text-center text-md-end fs-5">
                    <a href="#" class="text-white-50 me-3"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="text-white-50 me-3"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="text-white-50"><i class="bi bi-discord"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
