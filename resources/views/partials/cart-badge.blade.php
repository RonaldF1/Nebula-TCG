{{--
    Badge del carrito en el navbar. Se incluye en home, catalogo/index,
    catalogo/show y carrito/index para no duplicar el marcado en cada
    página. `$cantidadCarrito` la inyecta un View Composer
    (App\Providers\AppServiceProvider), así que este partial funciona
    tal cual se incluya, sin pasarle nada.

    `data-cart-badge` es el gancho que usa resources/js/cart.js para
    actualizar el número al vuelo (agregar/actualizar/eliminar) sin
    recargar la página.
--}}
<a href="{{ route('carrito.index') }}" class="position-relative text-white" title="Carrito">
    <i class="bi bi-cart fs-4"></i>
    <span
        data-cart-badge
        class="position-absolute top-0 start-100 translate-middle badge rounded-pill badge-red {{ $cantidadCarrito < 1 ? 'd-none' : '' }}"
    >{{ $cantidadCarrito }}</span>
</a>
