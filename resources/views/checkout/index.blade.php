<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Nebula TCG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="nebula-body checkout-page d-flex flex-column min-vh-100">

    <!-- Header / Navbar (igual que el resto del sitio: mismas rutas, mismo markup) -->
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
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <h2 class="h3 fw-bold text-white mb-0">
                <i class="bi bi-credit-card me-2"></i>Checkout
            </h2>
            <a href="{{ route('carrito.index') }}" class="text-decoration-none text-white-50 hover-white">
                <i class="bi bi-arrow-left me-1"></i>Volver al carrito
            </a>
        </div>

        <!-- Progreso simple: dónde está el comprador en el flujo -->
        <ol class="checkout-steps mb-4" aria-label="Progreso de la compra">
            <li class="checkout-steps__item is-done"><i class="bi bi-cart3"></i> Carrito</li>
            <li class="checkout-steps__item is-current"><i class="bi bi-truck"></i> Entrega y pago</li>
            <li class="checkout-steps__item"><i class="bi bi-check-circle"></i> Confirmación</li>
        </ol>

        @if (session('success'))
            <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><span>{{ session('success') }}</span></div>
        @endif
        @if (session('info'))
            <div class="alert alert-info"><i class="bi bi-info-circle-fill"></i><span>{{ session('info') }}</span></div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i><span>{{ session('error') }}</span></div>
        @endif

        @unless ($stripeConfigurado && $paypalConfigurado)
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>
                    Modo de prueba: {{ $stripeConfigurado ? '' : 'el pago con tarjeta (Stripe) ' }}
                    {{ (! $stripeConfigurado && ! $paypalConfigurado) ? 'y ' : '' }}
                    {{ $paypalConfigurado ? '' : 'PayPal ' }}
                    todavía {{ (! $stripeConfigurado && ! $paypalConfigurado) ? 'no están configurados' : 'no está configurado' }}
                    con credenciales sandbox. Puedes llenar el formulario, pero al confirmar se mostrará un aviso en vez de procesar un pago real.
                </span>
            </div>
        @endunless

        <form method="POST" action="{{ route('checkout.process') }}" class="checkout-form" data-checkout-form novalidate>
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

            <div class="row g-4">
                <!-- Columna izquierda: datos del cliente + entrega + método de pago -->
                <div class="col-lg-7">
                    <div class="card checkout-card mb-4">
                        <div class="card-body">
                            <h5 class="text-white fw-bold mb-3"><i class="bi bi-person-circle me-2"></i>Información del cliente</h5>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="nombre_cliente" class="form-label text-white-50">Nombre completo</label>
                                    <input
                                        type="text" id="nombre_cliente" name="nombre_cliente"
                                        value="{{ old('nombre_cliente', $user->name) }}"
                                        class="form-control checkout-input @error('nombre_cliente') is-invalid @enderror"
                                        required maxlength="255"
                                    >
                                    @error('nombre_cliente') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="email_cliente" class="form-label text-white-50">Correo electrónico</label>
                                    <input
                                        type="email" id="email_cliente" name="email_cliente"
                                        value="{{ old('email_cliente', $user->email) }}"
                                        class="form-control checkout-input @error('email_cliente') is-invalid @enderror"
                                        required maxlength="255"
                                    >
                                    @error('email_cliente') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="telefono" class="form-label text-white-50">Teléfono</label>
                                    <input
                                        type="tel" id="telefono" name="telefono"
                                        value="{{ old('telefono', $user->telefono) }}"
                                        class="form-control checkout-input @error('telefono') is-invalid @enderror"
                                        required maxlength="20" placeholder="8888-8888"
                                    >
                                    @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="codigo_postal" class="form-label text-white-50">Código postal <span class="text-white-50">(opcional)</span></label>
                                    <input
                                        type="text" id="codigo_postal" name="codigo_postal"
                                        value="{{ old('codigo_postal') }}"
                                        class="form-control checkout-input @error('codigo_postal') is-invalid @enderror"
                                        maxlength="20"
                                    >
                                    @error('codigo_postal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card checkout-card mb-4">
                        <div class="card-body">
                            <h5 class="text-white fw-bold mb-3"><i class="bi bi-geo-alt me-2"></i>Dirección de entrega</h5>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="direccion" class="form-label text-white-50">Dirección exacta</label>
                                    <input
                                        type="text" id="direccion" name="direccion"
                                        value="{{ old('direccion', $user->direccion) }}"
                                        class="form-control checkout-input @error('direccion') is-invalid @enderror"
                                        required maxlength="255" placeholder="Calle, número de casa, señas..."
                                    >
                                    @error('direccion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="provincia" class="form-label text-white-50">Provincia</label>
                                    <input
                                        type="text" id="provincia" name="provincia"
                                        value="{{ old('provincia') }}"
                                        class="form-control checkout-input @error('provincia') is-invalid @enderror"
                                        required maxlength="100"
                                    >
                                    @error('provincia') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="canton" class="form-label text-white-50">Cantón / ciudad</label>
                                    <input
                                        type="text" id="canton" name="canton"
                                        value="{{ old('canton') }}"
                                        class="form-control checkout-input @error('canton') is-invalid @enderror"
                                        required maxlength="100"
                                    >
                                    @error('canton') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12">
                                    <label for="notas" class="form-label text-white-50">Notas para la entrega <span class="text-white-50">(opcional)</span></label>
                                    <textarea
                                        id="notas" name="notas" rows="2" maxlength="500"
                                        class="form-control checkout-input @error('notas') is-invalid @enderror"
                                        placeholder="Punto de referencia, horario de entrega, etc."
                                    >{{ old('notas') }}</textarea>
                                    @error('notas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card checkout-card mb-4">
                        <div class="card-body">
                            <h5 class="text-white fw-bold mb-3"><i class="bi bi-wallet2 me-2"></i>Método de pago</h5>

                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <input type="radio" name="metodo_pago" id="metodo_tarjeta" value="tarjeta" class="payment-option__input" {{ old('metodo_pago', 'tarjeta') === 'tarjeta' ? 'checked' : '' }} required>
                                    <label for="metodo_tarjeta" class="payment-option">
                                        <i class="bi bi-credit-card-2-front fs-3"></i>
                                        <span class="fw-bold">Tarjeta de crédito/débito</span>
                                        <span class="small text-white-50">Vía Stripe (modo prueba)</span>
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <input type="radio" name="metodo_pago" id="metodo_paypal" value="paypal" class="payment-option__input" {{ old('metodo_pago') === 'paypal' ? 'checked' : '' }} required>
                                    <label for="metodo_paypal" class="payment-option">
                                        <i class="bi bi-paypal fs-3"></i>
                                        <span class="fw-bold">PayPal</span>
                                        <span class="small text-white-50">Sandbox</span>
                                    </label>
                                </div>
                            </div>
                            @error('metodo_pago') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

                            <p class="small text-white-50 mt-3 mb-0">
                                <i class="bi bi-shield-lock me-1"></i>
                                Pagas en la página segura del proveedor: nunca guardamos el número de tarjeta, CVV ni datos sensibles en nuestros servidores.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Columna derecha: resumen del pedido (los números vienen de CartService, no se recalculan aquí) -->
                <div class="col-lg-5">
                    <div class="card summary-card">
                        <div class="card-body">
                            <h5 class="text-white fw-bold mb-3">Resumen del pedido</h5>

                            <div class="d-flex flex-column gap-3 mb-3 checkout-summary-items">
                                @foreach ($cart->items as $item)
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ $item->producto->imagen_url }}" alt="{{ $item->producto->nombre }}" class="checkout-summary-items__img">
                                        <div class="flex-grow-1">
                                            <p class="text-white mb-0 small fw-semibold">{{ $item->producto->nombre }}</p>
                                            <p class="text-white-50 mb-0 small">Cantidad: {{ $item->cantidad }} &times; ₡{{ number_format($item->producto->precio, 2) }}</p>
                                        </div>
                                        <span class="text-white small fw-bold">₡{{ number_format($item->subtotal, 2) }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <hr class="border-secondary">

                            <div class="d-flex justify-content-between text-white-50 mb-2">
                                <span>Subtotal</span>
                                <span>₡{{ number_format($resumen['subtotal'], 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between text-white-50 mb-2">
                                <span>Impuestos ({{ number_format($resumen['tax_rate'] * 100, 0) }}%)</span>
                                <span>₡{{ number_format($resumen['impuesto'], 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between text-white-50 mb-2">
                                <span>Envío</span>
                                <span>{{ $resumen['envio'] > 0 ? '₡'.number_format($resumen['envio'], 2) : 'Gratis' }}</span>
                            </div>

                            <hr class="border-secondary">

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <span class="fs-5 fw-bold text-white">Total</span>
                                <span class="cart-total">₡{{ number_format($resumen['total'], 2) }}</span>
                            </div>

                            <button type="submit" class="btn btn-nebula-accent btn-lg fw-bold w-100" data-checkout-submit>
                                <span data-checkout-submit-label><i class="bi bi-lock-fill me-2"></i>Confirmar pedido y pagar</span>
                                <span class="d-none" data-checkout-submit-loading>
                                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                                    Procesando...
                                </span>
                            </button>
                            <p class="small text-white-50 text-center mt-2 mb-0">Se te redirigirá a la página segura del proveedor para completar el pago.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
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
