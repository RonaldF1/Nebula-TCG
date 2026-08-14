<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Producto;
use App\Models\User;
use App\Services\Payments\PayPalPaymentService;
use App\Services\Payments\StripePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakePaymentGateway;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ningún test de checkout/pago debe poder golpear una API real
        // por accidente: si algo intenta salir a internet sin pasar por
        // el fake de abajo, el test falla en vez de cobrar de verdad.
        Http::preventStrayRequests();
    }

    /**
     * Enlaza un doble de prueba de la pasarela en el contenedor — así
     * CheckoutController/CheckoutService funcionan exactamente igual
     * que en producción, solo que "Stripe"/"PayPal" son simulados.
     */
    private function usarPasarelaFalsa(bool $exitoso = true): void
    {
        $this->app->bind(StripePaymentService::class, fn () => new FakePaymentGateway('stripe', $exitoso));
        $this->app->bind(PayPalPaymentService::class, fn () => new FakePaymentGateway('paypal', $exitoso));
    }

    private function datosCheckoutValidos(array $overrides = []): array
    {
        return array_merge([
            'nombre_cliente' => 'Ana Pérez',
            'email_cliente' => 'ana@example.com',
            'telefono' => '8888-8888',
            'direccion' => 'Calle Falsa 123',
            'provincia' => 'San José',
            'canton' => 'Escazú',
            'codigo_postal' => '10203',
            'notas' => null,
            'metodo_pago' => 'tarjeta',
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
        ], $overrides);
    }

    private function agregarAlCarritoDe(User $user, Producto $producto, int $cantidad = 1): Cart
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        $cart->items()->create(['producto_id' => $producto->id, 'cantidad' => $cantidad]);

        return $cart;
    }

    /**
     * Completa el flujo real: POST /checkout (crea Order+Payment
     * "pendiente" y redirige a la pasarela falsa) -> sigue esa
     * redirección hasta /checkout/exito (confirma el pago). Devuelve la
     * respuesta final de /checkout/exito.
     */
    private function pagarYVolver(User $user, array $datos = [])
    {
        $respuestaProcess = $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos($datos));
        $urlRetorno = $respuestaProcess->headers->get('Location');

        return $this->actingAs($user)->get($urlRetorno);
    }

    /* ------------------------------------------------------------ */
    /* Acceso al checkout                                             */
    /* ------------------------------------------------------------ */

    /** 1-2. Invitado no accede al checkout: se le redirige a login. */
    public function test_un_invitado_no_accede_al_checkout_y_es_redirigido_a_login(): void
    {
        $response = $this->get(route('checkout.index'));

        $response->assertRedirect(route('login'));
    }

    /** 3. Usuario autenticado con carrito ve la pantalla real de checkout. */
    public function test_usuario_autenticado_con_carrito_ve_checkout(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 2);

        $response = $this->actingAs($user)->get(route('checkout.index'));

        $response->assertOk();
        $response->assertSee('Checkout');
    }

    /** 4. Carrito vacío: no se puede entrar al checkout, se redirige al carrito. */
    public function test_carrito_vacio_no_accede_al_checkout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('checkout.index'));

        $response->assertRedirect(route('carrito.index'));
    }

    /** 5. El checkout muestra los productos correctos del carrito. */
    public function test_checkout_muestra_los_productos_correctos(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['nombre' => 'Charizard Base Set', 'precio' => 5000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $response = $this->actingAs($user)->get(route('checkout.index'));

        $response->assertOk();
        $response->assertSee('Charizard Base Set');
    }

    /** 6-9. El checkout muestra subtotal, impuesto, envío y total EXACTAMENTE como CartService los calcula (no reimplementa la fórmula en la vista). */
    public function test_checkout_muestra_subtotal_impuesto_envio_y_total_correctos(): void
    {
        config(['cart.tax_rate' => 0.13, 'cart.shipping_flat' => 2500, 'cart.free_shipping_threshold' => 30000]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 3); // subtotal 3000

        $response = $this->actingAs($user)->get(route('checkout.index'));

        $response->assertOk();
        $response->assertSee(number_format(3000, 2)); // subtotal
        $response->assertSee(number_format(390, 2)); // impuesto (3000 * 0.13)
        $response->assertSee(number_format(2500, 2)); // envío (no llega al umbral gratis)
        $response->assertSee(number_format(5890, 2)); // total
    }

    /* ------------------------------------------------------------ */
    /* Validación de datos de entrega                                 */
    /* ------------------------------------------------------------ */

    /** 10. No acepta datos de envío inválidos (backend, no solo frontend). */
    public function test_checkout_no_acepta_datos_de_envio_invalidos(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $response = $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos([
            'direccion' => '',
            'provincia' => '',
            'canton' => '',
        ]));

        $response->assertSessionHasErrors(['direccion', 'provincia', 'canton']);
        $this->assertDatabaseCount('orders', 0);
    }

    /* ------------------------------------------------------------ */
    /* Revalidación de stock y precios en el servidor                 */
    /* ------------------------------------------------------------ */

    /** 11. Vuelve a comprobar el stock EN VIVO al pagar (no confía en el stock que había al agregar al carrito). */
    public function test_checkout_vuelve_a_comprobar_stock_antes_de_pagar(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 5]);
        $this->agregarAlCarritoDe($user, $producto, 5); // válido cuando se agregó

        // Alguien más agotó el stock mientras tanto.
        $producto->update(['stock' => 1]);

        $response = $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos());

        $response->assertRedirect(route('carrito.index'));
        $this->assertDatabaseCount('orders', 0);
    }

    /** 12. Ejemplo del enunciado: Usuario A agrega el último producto, Usuario B lo compra primero; A ya no puede pagar esa cantidad. */
    public function test_no_se_puede_pagar_una_cantidad_superior_al_stock_disponible(): void
    {
        $this->usarPasarelaFalsa();

        $usuarioA = User::factory()->create();
        $usuarioB = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 1]);

        $this->agregarAlCarritoDe($usuarioA, $producto, 1);

        // Usuario B compra el último antes de que A termine de pagar.
        $carritoB = $this->agregarAlCarritoDe($usuarioB, $producto, 1);
        $this->pagarYVolver($usuarioB);
        $this->assertEquals(0, $producto->fresh()->stock);

        $response = $this->actingAs($usuarioA)->post(route('checkout.process'), $this->datosCheckoutValidos());

        $response->assertRedirect(route('carrito.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 1); // solo la de B
    }

    /** 13. El checkout nunca confía en un precio/total enviado desde el cliente: siempre recalcula con CartService. */
    public function test_el_total_enviado_desde_el_cliente_es_ignorado(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos([
            'total' => 1, // no existe como campo del formulario; no debe tener ningún efecto
            'precio' => 1,
            'subtotal' => 1,
        ]));

        $order = Order::first();
        $this->assertEquals(1000.0, (float) $order->subtotal);
        $this->assertNotEquals(1.0, (float) $order->total);
    }

    /* ------------------------------------------------------------ */
    /* Creación de Order / OrderItem / Payment                        */
    /* ------------------------------------------------------------ */

    /** 14. Creación correcta de Order (datos mínimos requeridos). */
    public function test_se_crea_correctamente_el_order(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 2000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 2);

        $this->pagarYVolver($user);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals($user->id, $order->user_id);
        $this->assertEquals(4000.0, (float) $order->subtotal);
        $this->assertEquals(Order::ESTADO_PAGADO, $order->estado);
        $this->assertNotNull($order->numero_seguimiento);
        $this->assertEquals('Calle Falsa 123', $order->direccion);
    }

    /** 15-16. Creación correcta de OrderItems, con snapshot del precio pagado (no depende del precio actual del producto). */
    public function test_se_crean_correctamente_los_order_items_con_snapshot_de_precio(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 3000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 2);

        $this->pagarYVolver($user);

        $order = Order::with('items')->first();
        $this->assertCount(1, $order->items);
        $item = $order->items->first();
        $this->assertEquals($producto->id, $item->producto_id);
        $this->assertEquals(2, $item->cantidad);
        $this->assertEquals(3000.0, (float) $item->precio_unitario);

        // El precio del producto sube DESPUÉS de la compra: el pedido
        // histórico debe conservar lo que realmente se pagó.
        $producto->update(['precio' => 9999]);
        $item->refresh();
        $this->assertEquals(3000.0, (float) $item->precio_unitario);
    }

    /** 17. Creación correcta de Payment, sin datos sensibles de tarjeta. */
    public function test_se_crea_correctamente_el_payment(): void
    {
        $this->usarPasarelaFalsa();
        config(['cart.tax_rate' => 0.13, 'cart.shipping_flat' => 2500, 'cart.free_shipping_threshold' => 30000]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1500, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $this->pagarYVolver($user);

        $payment = Payment::first();
        $this->assertNotNull($payment);
        $this->assertEquals('tarjeta', $payment->metodo_pago);
        $this->assertEquals('stripe', $payment->proveedor);
        $this->assertEquals(Payment::ESTADO_EXITOSO, $payment->estado);
        // monto = TOTAL cobrado (subtotal 1500 + impuesto 195 + envío 2500), no solo el precio del producto.
        $this->assertEquals(4195.0, (float) $payment->monto);
        $this->assertEquals('CRC', $payment->moneda);
        $this->assertNotNull($payment->transaccion_id);
    }

    /**
     * La página "¡Compra realizada con éxito!" (confirmacion.blade.php)
     * realmente renderiza sin errores y muestra los datos correctos
     * -- número de pedido, tracking, productos, totales y método de
     * pago -- para el dueño del pedido.
     */
    public function test_la_confirmacion_muestra_los_datos_correctos_del_pedido(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['nombre' => 'Pikachu VMAX', 'precio' => 4000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $respuestaExito = $this->pagarYVolver($user);
        $respuestaExito->assertRedirect();

        $order = Order::first();
        $respuestaExito->assertRedirect(route('checkout.confirmacion', $order));

        $confirmacion = $this->actingAs($user)->get($respuestaExito->headers->get('Location'));

        $confirmacion->assertOk();
        $confirmacion->assertSee('¡Compra realizada con éxito!');
        $confirmacion->assertSee($order->numero_seguimiento);
        $confirmacion->assertSee('Pikachu VMAX');
        $confirmacion->assertSee('Tarjeta de crédito/débito');
    }

    /* ------------------------------------------------------------ */
    /* Stock y carrito según el resultado del pago                    */
    /* ------------------------------------------------------------ */

    /** 18. El stock se reduce SOLO después de una compra confirmada. */
    public function test_el_stock_se_reduce_despues_de_una_compra_confirmada(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 3);

        $this->pagarYVolver($user);

        $this->assertEquals(7, $producto->fresh()->stock);
    }

    /** 19. El carrito se vacía después de una compra exitosa. */
    public function test_el_carrito_se_vacia_despues_de_una_compra_exitosa(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $cart = $this->agregarAlCarritoDe($user, $producto, 1);

        $this->pagarYVolver($user);

        $this->assertTrue($cart->fresh()->items()->count() === 0);
    }

    /** 20. El carrito NO se vacía si el pago falla. */
    public function test_el_carrito_no_se_vacia_despues_de_un_pago_fallido(): void
    {
        $this->usarPasarelaFalsa(exitoso: false);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $cart = $this->agregarAlCarritoDe($user, $producto, 1);

        $this->pagarYVolver($user);

        $this->assertEquals(1, $cart->fresh()->items()->count());

        $order = Order::first();
        $this->assertEquals(Order::ESTADO_PAGO_FALLIDO, $order->estado);
        $this->assertEquals(Payment::ESTADO_FALLIDO, $order->payment->estado);
    }

    /** 21. El stock NO se descuenta si el pago falla. */
    public function test_el_stock_no_se_reduce_despues_de_un_pago_fallido(): void
    {
        $this->usarPasarelaFalsa(exitoso: false);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 3);

        $this->pagarYVolver($user);

        $this->assertEquals(10, $producto->fresh()->stock);
    }

    /**
     * Cancelar en la pasarela tampoco debe tocar carrito ni stock, y el
     * pedido pendiente se marca cancelado en vez de quedar flotando.
     */
    public function test_cancelar_en_la_pasarela_no_toca_carrito_ni_stock(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $cart = $this->agregarAlCarritoDe($user, $producto, 2);

        $respuestaProcess = $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos());
        $payment = Payment::first();

        $this->actingAs($user)->get(route('checkout.cancelado', ['token' => $payment->transaccion_id]));

        $this->assertEquals(2, $cart->fresh()->items()->sum('cantidad'));
        $this->assertEquals(10, $producto->fresh()->stock);
        $this->assertEquals(Order::ESTADO_CANCELADO, $payment->order->fresh()->estado);
    }

    /* ------------------------------------------------------------ */
    /* Tracking, autorización, idempotencia                           */
    /* ------------------------------------------------------------ */

    /** 22. Se genera un número de seguimiento único y legible (NEB-AÑO-XXXXXX). */
    public function test_genera_un_numero_de_seguimiento_unico(): void
    {
        $this->usarPasarelaFalsa();

        $usuarioA = User::factory()->create();
        $usuarioB = User::factory()->create();
        $productoA = Producto::factory()->create(['stock' => 10]);
        $productoB = Producto::factory()->create(['stock' => 10]);
        $this->agregarAlCarritoDe($usuarioA, $productoA, 1);
        $this->agregarAlCarritoDe($usuarioB, $productoB, 1);

        $this->pagarYVolver($usuarioA);
        $this->pagarYVolver($usuarioB);

        $tracking = Order::pluck('numero_seguimiento')->all();
        $this->assertCount(2, $tracking);
        $this->assertNotEquals($tracking[0], $tracking[1]);
        foreach ($tracking as $codigo) {
            $this->assertMatchesRegularExpression('/^NEB-\d{4}-[A-Z0-9]{6}$/', $codigo);
        }
    }

    /** 23. Un usuario no puede ver la confirmación de un pedido ajeno. */
    public function test_un_usuario_no_puede_acceder_a_un_pedido_ajeno(): void
    {
        $this->usarPasarelaFalsa();

        $dueño = User::factory()->create();
        $otro = User::factory()->create();
        $producto = Producto::factory()->create(['stock' => 10]);
        $this->agregarAlCarritoDe($dueño, $producto, 1);

        $this->pagarYVolver($dueño);
        $order = Order::first();

        $response = $this->actingAs($otro)->get(route('checkout.confirmacion', $order));

        $response->assertStatus(403);
    }

    /** 24. Doble clic / doble envío del formulario no genera dos pedidos. */
    public function test_el_doble_procesamiento_no_genera_pedidos_duplicados(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $datos = $this->datosCheckoutValidos(); // misma idempotency_key en ambos envíos

        $primero = $this->actingAs($user)->post(route('checkout.process'), $datos);
        $primero->assertRedirect();

        $segundo = $this->actingAs($user)->post(route('checkout.process'), $datos);

        $this->assertDatabaseCount('orders', 1);
        $segundo->assertRedirect(route('checkout.index'));
        $segundo->assertSessionHas('info');
    }

    /** 25. Tras loguearse con una URL "intended" de /checkout pendiente, el usuario vuelve exactamente ahí (nunca a /dashboard). */
    public function test_despues_de_iniciar_sesion_con_intended_pendiente_vuelve_al_checkout(): void
    {
        $user = User::factory()->create();

        // Un invitado que presiona "Proceder al pago" es enviado aquí,
        // y Laravel guarda /checkout como intended automáticamente.
        $intento = $this->get(route('checkout.index'));
        $intento->assertRedirect(route('login'));

        $login = $this->withSession(['url.intended' => route('checkout.index')])
            ->post('/login', ['email' => $user->email, 'password' => 'password']);

        $login->assertRedirect(route('checkout.index'));
    }

    /* ------------------------------------------------------------ */
    /* Honestidad sobre el estado de la pasarela (no fingir éxito)    */
    /* ------------------------------------------------------------ */

    /**
     * Sin credenciales de Stripe/PayPal configuradas (el caso real de
     * este proyecto todavía), el checkout debe avisarlo con claridad y
     * NO crear un pedido pagado — nunca fingir un "pago exitoso".
     */
    public function test_sin_credenciales_configuradas_el_checkout_no_finge_un_pago_exitoso(): void
    {
        config(['services.stripe.secret' => null, 'services.stripe.key' => null]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $response = $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos());

        $response->assertRedirect(route('checkout.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    /* ------------------------------------------------------------ */
    /* Corrección: "Ya estamos procesando tu pedido anterior" nunca   */
    /* debe bloquear para siempre — ni fingir éxito sin credenciales. */
    /* ------------------------------------------------------------ */

    /** A. Sin credenciales configuradas, nunca se crea un Payment "exitoso". */
    public function test_sin_credenciales_no_se_crea_ningun_pago_exitoso(): void
    {
        config(['services.stripe.secret' => null, 'services.stripe.key' => null]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos());

        $this->assertEquals(0, Payment::where('estado', Payment::ESTADO_EXITOSO)->count());
    }

    /** B. Sin credenciales configuradas, el carrito permanece intacto (no se vacía por un intento que nunca se cobró). */
    public function test_sin_credenciales_el_carrito_permanece_intacto(): void
    {
        config(['services.stripe.secret' => null, 'services.stripe.key' => null]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $cart = $this->agregarAlCarritoDe($user, $producto, 2);

        $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos());

        $this->assertEquals(2, $cart->fresh()->items()->sum('cantidad'));
    }

    /** C. Sin credenciales configuradas, el stock permanece intacto. */
    public function test_sin_credenciales_el_stock_permanece_intacto(): void
    {
        config(['services.stripe.secret' => null, 'services.stripe.key' => null]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 3);

        $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos());

        $this->assertEquals(10, $producto->fresh()->stock);
    }

    /**
     * D. Sin credenciales configuradas, un segundo intento sigue
     * permitido: NO debe aparecer "Ya estamos procesando tu pedido
     * anterior" — debe verse el mismo aviso claro de "pasarela no
     * configurada" tantas veces como el comprador reintente, incluso
     * reenviando la MISMA idempotency_key (p. ej. un formulario viejo
     * restaurado por el botón "atrás" del navegador).
     */
    public function test_sin_credenciales_un_segundo_intento_sigue_permitido(): void
    {
        config(['services.stripe.secret' => null, 'services.stripe.key' => null]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $datos = $this->datosCheckoutValidos(); // misma idempotency_key en ambos intentos

        $primero = $this->actingAs($user)->post(route('checkout.process'), $datos);
        $primero->assertRedirect(route('checkout.index'));
        $primero->assertSessionHas('error');
        $primero->assertSessionMissing('info');

        $segundo = $this->actingAs($user)->post(route('checkout.process'), $datos);
        $segundo->assertRedirect(route('checkout.index'));
        $segundo->assertSessionHas('error');
        $segundo->assertSessionMissing('info');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    /**
     * E. Si queda un Order "pendiente" abandonado de un intento anterior
     * (p. ej. de una prueba manual vieja, o cualquier otra causa) y ya
     * pasó la ventana de doble-clic, el siguiente intento con la MISMA
     * idempotency_key NO debe quedar bloqueado para siempre: el intento
     * viejo se cancela automáticamente y el pago nuevo puede completarse.
     */
    public function test_un_pedido_pendiente_abandonado_libera_el_bloqueo_para_reintentar(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $idempotencyKey = (string) \Illuminate\Support\Str::uuid();

        // Simula un Order "pendiente" abandonado hace rato (ya pasó la
        // ventana de doble clic) con esta misma idempotency_key — nunca
        // llegó a pagarse.
        $anterior = Order::create([
            'user_id' => $user->id,
            'subtotal' => 1000,
            'impuesto' => 0,
            'envio' => 0,
            'total' => 1000,
            'moneda' => 'CRC',
            'estado' => Order::ESTADO_PENDIENTE,
            'idempotency_key' => $idempotencyKey,
            'nombre_cliente' => 'Ana Pérez',
            'email_cliente' => 'ana@example.com',
        ]);
        $anterior->payment()->create([
            'metodo_pago' => 'tarjeta',
            'estado' => Payment::ESTADO_PENDIENTE,
            'monto' => 1000,
            'moneda' => 'CRC',
        ]);
        $anterior->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $respuesta = $this->actingAs($user)->post(route('checkout.process'), $this->datosCheckoutValidos([
            'idempotency_key' => $idempotencyKey,
        ]));

        // El intento nuevo se procesó (no quedó bloqueado): se redirige
        // a la pasarela falsa en vez de mostrar "ya estamos procesando".
        $respuesta->assertRedirect();
        $this->assertNotEquals(route('checkout.index'), $respuesta->headers->get('Location'));

        $this->assertEquals(Order::ESTADO_CANCELADO, $anterior->fresh()->estado);
        $this->assertNull($anterior->fresh()->idempotency_key);
        $this->assertDatabaseCount('orders', 2); // el viejo cancelado + el nuevo
    }

    /**
     * F. Un doble clic REAL (dos envíos casi simultáneos con la MISMA
     * idempotency_key, pasarela funcionando) nunca debe generar dos
     * pedidos ni dos pagos — el bloqueo de doble clic sigue funcionando.
     */
    public function test_doble_clic_real_con_pasarela_funcionando_no_duplica_pedidos_ni_pagos(): void
    {
        $this->usarPasarelaFalsa();

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $this->agregarAlCarritoDe($user, $producto, 1);

        $datos = $this->datosCheckoutValidos();

        $primero = $this->actingAs($user)->post(route('checkout.process'), $datos);
        $primero->assertRedirect();
        $this->assertNotEquals(route('checkout.index'), $primero->headers->get('Location'));

        $segundo = $this->actingAs($user)->post(route('checkout.process'), $datos);
        $segundo->assertRedirect(route('checkout.index'));
        $segundo->assertSessionHas('info');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
    }
}
