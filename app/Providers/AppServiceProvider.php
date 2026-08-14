<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // El badge del carrito aparece en varias páginas (home, catálogo,
        // detalle, carrito). Un View Composer centraliza el cálculo del
        // conteo de artículos para que ninguna vista/controlador tenga
        // que repetirlo.
        View::composer('partials.cart-badge', function ($view) {
            $view->with(
                'cantidadCarrito',
                app(CartService::class)->contarArticulos(auth()->user())
            );
        });

        // Nebula-TCG no usa /dashboard. Sin esto, el middleware 'guest'
        // de Breeze manda a cualquier usuario YA autenticado que visite
        // /login o /register directamente a /dashboard (su valor por
        // defecto de fábrica), reintroduciendo esa página al flujo
        // normal por la puerta de atrás. Se deja la ruta /dashboard en
        // sí sin tocar (la sigue usando internamente la navegación de
        // /profile), solo se cambia adónde manda este caso puntual.
        RedirectIfAuthenticated::redirectUsing(fn () => route('home'));
    }
}
