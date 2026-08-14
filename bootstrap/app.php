<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Los webhooks de Stripe/PayPal son llamadas servidor-a-servidor
        // del proveedor: no traen sesión de Laravel ni token CSRF (no
        // hay forma de que lo traigan). Su autenticidad se valida con
        // la firma criptográfica del payload dentro de PaymentController,
        // no con CSRF. Se excluye solo esta URL, nada más.
        $middleware->validateCsrfTokens(except: [
            'checkout/webhook/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
