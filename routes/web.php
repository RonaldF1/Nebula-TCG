<?php

use App\Http\Controllers\AdminPedidoController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// ===== Inicio y Dashboard =====
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// ===== Catálogo con filtros (Público) =====
Route::get('/catalogo', [ProductoController::class, 'index'])->name('catalogo.index');
Route::get('/catalogo/{producto:slug}', [ProductoController::class, 'show'])->name('catalogo.show');

// ===== Perfil de Usuario =====
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ===== Carrito de compras (Público / Sesión de visitante) =====
Route::prefix('carrito')->name('carrito.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/items/{producto:id}', [CartController::class, 'store'])->name('agregar');
    Route::patch('/items/{item}', [CartController::class, 'update'])->name('actualizar');
    Route::delete('/items/{item}', [CartController::class, 'destroy'])->name('eliminar');
    Route::delete('/', [CartController::class, 'clear'])->name('vaciar');
});

// ===== Checkout y Pagos (Requiere autenticación) =====
Route::middleware('auth')->prefix('checkout')->name('checkout.')->group(function () {
    Route::get('/', [CheckoutController::class, 'index'])->name('index');
    Route::post('/', [CheckoutController::class, 'process'])->name('process');
    Route::get('/exito', [PaymentController::class, 'success'])->name('exito');
    Route::get('/cancelado', [PaymentController::class, 'cancel'])->name('cancelado');
    Route::get('/confirmacion/{order}', [CheckoutController::class, 'confirmacion'])->name('confirmacion');
});

// ===== Webhooks (Llamadas servidor a servidor) =====
Route::post('/checkout/webhook/{proveedor}', [PaymentController::class, 'webhook'])->name('checkout.webhook');

// ===== Administración de Productos, Pedidos y Reportes (Solo Admins) =====
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Productos
    Route::get('/productos', [ProductoController::class, 'adminIndex'])->name('productos.index');
    Route::get('/productos/crear', [ProductoController::class, 'create'])->name('productos.create');
    Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::get('/productos/{producto:slug}/editar', [ProductoController::class, 'edit'])->name('productos.edit');
    Route::put('/productos/{producto:slug}', [ProductoController::class, 'update'])->name('productos.update');
    Route::delete('/productos/{producto:slug}', [ProductoController::class, 'destroy'])->name('productos.destroy');

    // Pedidos
    Route::get('/pedidos', [AdminPedidoController::class, 'index'])->name('pedidos.index');
    Route::get('/pedidos/{order}', [AdminPedidoController::class, 'show'])->name('pedidos.show');

    // Reportes de ventas
    Route::prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/ventas-por-mes', [ReportController::class, 'ventasPorMes'])->name('ventas-mes');
        Route::get('/ventas-por-mes/pdf', [ReportController::class, 'pdfVentasPorMes'])->name('ventas-mes.pdf');
        Route::get('/ventas-por-cliente', [ReportController::class, 'ventasPorCliente'])->name('ventas-cliente');
        Route::get('/ventas-por-cliente/pdf', [ReportController::class, 'pdfVentasPorCliente'])->name('ventas-cliente.pdf');
    });
});

require __DIR__.'/auth.php';