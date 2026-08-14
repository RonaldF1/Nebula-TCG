<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido confirmado - Nebula TCG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nebula-body checkout-page d-flex flex-column min-vh-100">

    <!-- Header / Navbar (igual que el resto del sitio) -->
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

    <main class="container mb-5 flex-grow-1">
        <ol class="checkout-steps mb-4" aria-label="Progreso de la compra">
            <li class="checkout-steps__item is-done"><i class="bi bi-cart3"></i> Carrito</li>
            <li class="checkout-steps__item is-done"><i class="bi bi-truck"></i> Entrega y pago</li>
            <li class="checkout-steps__item is-current"><i class="bi bi-check-circle"></i> Confirmación</li>
        </ol>

        <div class="confirmation-banner text-center mb-4">
            <i class="bi bi-check-circle-fill display-3 text-success"></i>
            <h2 class="text-white fw-bold mt-3 mb-1">¡Compra realizada con éxito!</h2>
            <p class="text-white-50 mb-0">Gracias por tu compra, {{ $order->nombre_cliente }}. Te enviamos los detalles a {{ $order->email_cliente }}.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card checkout-card mb-4">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                            <div>
                                <p class="text-white-50 small mb-0">Número de pedido</p>
                                <p class="text-white fw-bold mb-0">#{{ $order->id }}</p>
                            </div>
                            <div>
                                <p class="text-white-50 small mb-0">Número de seguimiento</p>
                                <p class="text-white fw-bold mb-0 tracking-code">{{ $order->numero_seguimiento }}</p>
                            </div>
                            <div>
                                <p class="text-white-50 small mb-0">Fecha</p>
                                <p class="text-white fw-bold mb-0">{{ $order->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                            <div>
                                <p class="text-white-50 small mb-0">Estado</p>
                                <span class="badge bg-success">Pagado</span>
                            </div>
                        </div>

                        <hr class="border-secondary">

                        <h6 class="text-white fw-bold mb-2"><i class="bi bi-geo-alt me-1"></i>Datos de entrega</h6>
                        <p class="text-white-50 small mb-1">{{ $order->nombre_cliente }} &middot; {{ $order->telefono }}</p>
                        <p class="text-white-50 small mb-1">{{ $order->direccion }}, {{ $order->canton }}, {{ $order->provincia }}{{ $order->codigo_postal ? ' ('.$order->codigo_postal.')' : '' }}</p>
                        @if ($order->notas)
                            <p class="text-white-50 small mb-0"><em>Notas: {{ $order->notas }}</em></p>
                        @endif

                        <hr class="border-secondary">

                        <h6 class="text-white fw-bold mb-2"><i class="bi bi-wallet2 me-1"></i>Pago</h6>
                        <p class="text-white-50 small mb-0">
                            Método: {{ $order->payment->metodo_pago === 'paypal' ? 'PayPal' : 'Tarjeta de crédito/débito' }}
                            &middot; Estado: <span class="text-success fw-semibold">{{ $order->payment->estado }}</span>
                            @if ($order->payment->transaccion_id)
                                &middot; Referencia: <code class="text-white-50">{{ $order->payment->transaccion_id }}</code>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="{{ route('catalogo.index') }}" class="btn btn-nebula-accent btn-lg fw-bold">
                    <i class="bi bi-shop me-2"></i>Volver al catálogo
                </a>
            </div>

            <div class="col-lg-5">
                <div class="card summary-card">
                    <div class="card-body">
                        <h5 class="text-white fw-bold mb-3">Productos comprados</h5>

                        <div class="d-flex flex-column gap-3 mb-3 checkout-summary-items">
                            @foreach ($order->items as $item)
                                <div class="d-flex align-items-center gap-3">
                                    <img src="{{ $item->producto?->imagen_url ?? 'https://placehold.co/64x64/1e293b/f8fafc?text=%3F' }}" alt="{{ $item->producto?->nombre }}" class="checkout-summary-items__img">
                                    <div class="flex-grow-1">
                                        <p class="text-white mb-0 small fw-semibold">{{ $item->producto?->nombre ?? 'Producto ya no disponible' }}</p>
                                        <p class="text-white-50 mb-0 small">Cantidad: {{ $item->cantidad }} &times; ₡{{ number_format($item->precio_unitario, 2) }}</p>
                                    </div>
                                    <span class="text-white small fw-bold">₡{{ number_format($item->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <hr class="border-secondary">

                        <div class="d-flex justify-content-between text-white-50 mb-2">
                            <span>Subtotal</span>
                            <span>₡{{ number_format($order->subtotal, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between text-white-50 mb-2">
                            <span>Impuestos</span>
                            <span>₡{{ number_format($order->impuesto, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between text-white-50 mb-2">
                            <span>Envío</span>
                            <span>{{ $order->envio > 0 ? '₡'.number_format($order->envio, 2) : 'Gratis' }}</span>
                        </div>

                        <hr class="border-secondary">

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fs-5 fw-bold text-white">Total</span>
                            <span class="cart-total">₡{{ number_format($order->total, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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
