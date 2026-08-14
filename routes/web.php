<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Catálogo con filtros (público, no requiere login)
Route::get('/catalogo', [ProductoController::class, 'index'])->name('catalogo.index');
Route::get('/catalogo/{producto:slug}', [ProductoController::class, 'show'])->name('catalogo.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Carrito de compras: público. Cualquier visitante (invitado) puede ver
// su carrito y agregar/actualizar/eliminar productos — se guarda en su
// sesión (CartService/CartItemPolicy). El login solo se pide más
// adelante, al intentar pagar (ver /checkout abajo).
Route::prefix('carrito')->name('carrito.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    // Nombre "agregar" a propósito: catalogo/show.blade.php ya busca esta ruta.
    Route::post('/items/{producto:id}', [CartController::class, 'store'])->name('agregar');
    Route::patch('/items/{item}', [CartController::class, 'update'])->name('actualizar');
    Route::delete('/items/{item}', [CartController::class, 'destroy'])->name('eliminar');
    Route::delete('/', [CartController::class, 'clear'])->name('vaciar');
});

// Checkout y pago: acá sí se exige sesión iniciada. Un invitado que
// presiona "Proceder al pago" es enviado a /login y, gracias al
// redirect "intended" de Laravel, vuelve aquí automáticamente tras
// autenticarse (su carrito de invitado ya se fusionó al loguearse, ver
// CartService::resolverCarritoActual).
Route::middleware('auth')->prefix('checkout')->name('checkout.')->group(function () {
    Route::get('/', [CheckoutController::class, 'index'])->name('index');
    Route::post('/', [CheckoutController::class, 'process'])->name('process');
    Route::get('/exito', [PaymentController::class, 'success'])->name('exito');
    Route::get('/cancelado', [PaymentController::class, 'cancel'])->name('cancelado');
    Route::get('/confirmacion/{order}', [CheckoutController::class, 'confirmacion'])->name('confirmacion');
});

// Webhooks de Stripe/PayPal: llamadas servidor-a-servidor del proveedor
// (no las hace el navegador del comprador), así que van SIN el
// middleware `auth` — su propia firma criptográfica es la
// autenticación (ver PaymentController + bootstrap/app.php, que excluye
// esta URL de la verificación CSRF por la misma razón: no hay sesión
// de Laravel ni token CSRF en una llamada de Stripe/PayPal).
Route::post('/checkout/webhook/{proveedor}', [PaymentController::class, 'webhook'])->name('checkout.webhook');

require __DIR__.'/auth.php';
