<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private function jsonHeaders(): array
    {
        return ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];
    }

    /** 1. Agregar producto */
    public function test_un_usuario_puede_agregar_un_producto_al_carrito(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);

        $response = $this->actingAs($user)
            ->postJson(route('carrito.agregar', $producto), ['cantidad' => 2], $this->jsonHeaders());

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        $this->assertDatabaseHas('cart_items', [
            'producto_id' => $producto->id,
            'cantidad' => 2,
        ]);
    }

    /** 2. Agregar producto que ya está en el carrito incrementa la cantidad */
    public function test_agregar_un_producto_existente_incrementa_la_cantidad(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);

        $this->actingAs($user)->postJson(route('carrito.agregar', $producto), ['cantidad' => 2], $this->jsonHeaders());
        $this->actingAs($user)->postJson(route('carrito.agregar', $producto), ['cantidad' => 3], $this->jsonHeaders());

        $this->assertDatabaseHas('cart_items', [
            'producto_id' => $producto->id,
            'cantidad' => 5,
        ]);
        $this->assertDatabaseCount('cart_items', 1);
    }

    /** 3. Actualizar cantidad */
    public function test_un_usuario_puede_actualizar_la_cantidad_de_un_articulo(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $cart = Cart::create(['user_id' => $user->id]);
        $item = $cart->items()->create(['producto_id' => $producto->id, 'cantidad' => 1]);

        $response = $this->actingAs($user)
            ->patchJson(route('carrito.actualizar', $item), ['cantidad' => 4], $this->jsonHeaders());

        $response->assertOk();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'cantidad' => 4]);
    }

    /** 4. Eliminar producto */
    public function test_un_usuario_puede_eliminar_un_articulo_del_carrito(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create();
        $cart = Cart::create(['user_id' => $user->id]);
        $item = $cart->items()->create(['producto_id' => $producto->id, 'cantidad' => 1]);

        $response = $this->actingAs($user)
            ->deleteJson(route('carrito.eliminar', $item), [], $this->jsonHeaders());

        $response->assertOk();
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    /** 5. Cantidad 0 rechazada al agregar */
    public function test_cantidad_cero_es_rechazada_al_agregar(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['stock' => 10]);

        $response = $this->actingAs($user)
            ->postJson(route('carrito.agregar', $producto), ['cantidad' => 0], $this->jsonHeaders());

        $response->assertStatus(422);
        $this->assertDatabaseMissing('cart_items', ['producto_id' => $producto->id]);
    }

    /** 6. Cantidad negativa rechazada al actualizar */
    public function test_cantidad_negativa_es_rechazada_al_actualizar(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['stock' => 10]);
        $cart = Cart::create(['user_id' => $user->id]);
        $item = $cart->items()->create(['producto_id' => $producto->id, 'cantidad' => 2]);

        $response = $this->actingAs($user)
            ->patchJson(route('carrito.actualizar', $item), ['cantidad' => -3], $this->jsonHeaders());

        $response->assertStatus(422);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'cantidad' => 2]);
    }

    /** 7. Producto inexistente rechazado (404 de route model binding) */
    public function test_agregar_un_producto_inexistente_devuelve_404(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/carrito/items/999999', ['cantidad' => 1], $this->jsonHeaders());

        $response->assertStatus(404);
    }

    /** 8. Precio manipulado desde el frontend se ignora */
    public function test_el_precio_enviado_desde_el_cliente_es_ignorado(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1500, 'stock' => 10]);

        $this->actingAs($user)->postJson(
            route('carrito.agregar', $producto),
            ['cantidad' => 1, 'precio' => 1, 'precio_unitario' => 1, 'total' => 1],
            $this->jsonHeaders()
        );

        $cart = Cart::where('user_id', $user->id)->first();
        $item = $cart->items()->first();

        // El subtotal se calcula del lado del servidor con el precio real.
        $this->assertEquals(1500.0, $item->subtotal);
    }

    /** 9. Subtotal correcto */
    public function test_el_subtotal_general_se_calcula_correctamente(): void
    {
        $user = User::factory()->create();
        $productoA = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $productoB = Producto::factory()->create(['precio' => 2500, 'stock' => 10]);

        $this->actingAs($user)->postJson(route('carrito.agregar', $productoA), ['cantidad' => 2], $this->jsonHeaders());
        $this->actingAs($user)->postJson(route('carrito.agregar', $productoB), ['cantidad' => 1], $this->jsonHeaders());

        $response = $this->actingAs($user)->getJson(route('carrito.index'), $this->jsonHeaders());
        $response->assertOk();

        // 2*1000 + 1*2500 = 4500
        $cart = Cart::where('user_id', $user->id)->first();
        $resumen = app(\App\Services\CartService::class)->resumen($cart);
        $this->assertEquals(4500.0, $resumen['subtotal']);
    }

    /** 10 y 11. Impuesto y envío correctos */
    public function test_impuesto_y_envio_se_calculan_segun_configuracion(): void
    {
        config(['cart.tax_rate' => 0.13, 'cart.shipping_flat' => 2500, 'cart.free_shipping_threshold' => 30000]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['producto_id' => $producto->id, 'cantidad' => 3]); // subtotal 3000

        $resumen = app(\App\Services\CartService::class)->resumen($cart);

        $this->assertEquals(3000.0, $resumen['subtotal']);
        $this->assertEquals(390.0, $resumen['impuesto']); // 3000 * 0.13
        $this->assertEquals(2500.0, $resumen['envio']); // no llega al umbral de envío gratis
    }

    /** 12. Total correcto */
    public function test_el_total_suma_subtotal_impuesto_y_envio(): void
    {
        config(['cart.tax_rate' => 0.13, 'cart.shipping_flat' => 2500, 'cart.free_shipping_threshold' => 30000]);

        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['producto_id' => $producto->id, 'cantidad' => 3]); // subtotal 3000

        $resumen = app(\App\Services\CartService::class)->resumen($cart);

        // 3000 + 390 + 2500 = 5890
        $this->assertEquals(5890.0, $resumen['total']);
    }

    /** 13. Aislamiento entre usuarios */
    public function test_un_usuario_no_puede_modificar_el_carrito_de_otro(): void
    {
        $dueño = User::factory()->create();
        $otro = User::factory()->create();
        $producto = Producto::factory()->create(['stock' => 10]);

        $cart = Cart::create(['user_id' => $dueño->id]);
        $item = $cart->items()->create(['producto_id' => $producto->id, 'cantidad' => 1]);

        $response = $this->actingAs($otro)
            ->patchJson(route('carrito.actualizar', $item), ['cantidad' => 5], $this->jsonHeaders());

        $response->assertStatus(403);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'cantidad' => 1]);
    }

    public function test_los_carritos_de_distintos_usuarios_no_se_mezclan(): void
    {
        $usuarioA = User::factory()->create();
        $usuarioB = User::factory()->create();
        $producto = Producto::factory()->create(['stock' => 10]);

        $this->actingAs($usuarioA)->postJson(route('carrito.agregar', $producto), ['cantidad' => 2], $this->jsonHeaders());
        $this->actingAs($usuarioB)->postJson(route('carrito.agregar', $producto), ['cantidad' => 5], $this->jsonHeaders());

        $carritoA = Cart::where('user_id', $usuarioA->id)->first();
        $carritoB = Cart::where('user_id', $usuarioB->id)->first();

        $this->assertEquals(2, $carritoA->items()->first()->cantidad);
        $this->assertEquals(5, $carritoB->items()->first()->cantidad);
    }

    /** 14. Stock respetado */
    public function test_no_se_puede_agregar_mas_cantidad_que_el_stock_disponible(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 3]);

        $response = $this->actingAs($user)
            ->postJson(route('carrito.agregar', $producto), ['cantidad' => 10], $this->jsonHeaders());

        $response->assertOk();
        $this->assertDatabaseHas('cart_items', ['producto_id' => $producto->id, 'cantidad' => 3]);
    }

    public function test_agregar_un_producto_sin_stock_es_rechazado(): void
    {
        $user = User::factory()->create();
        $producto = Producto::factory()->sinStock()->create();

        $response = $this->actingAs($user)
            ->postJson(route('carrito.agregar', $producto), ['cantidad' => 1], $this->jsonHeaders());

        $response->assertStatus(422);
        $this->assertDatabaseMissing('cart_items', ['producto_id' => $producto->id]);
    }

    /* ------------------------------------------------------------ */
    /* Carrito de invitado (sin iniciar sesión)                      */
    /* ------------------------------------------------------------ */

    /** 15. Un invitado puede abrir /carrito sin iniciar sesión */
    public function test_un_invitado_puede_ver_su_carrito_sin_iniciar_sesion(): void
    {
        $response = $this->get(route('carrito.index'));

        $response->assertOk();
        $response->assertSee('Tu carrito está vacío');
    }

    /** 16. Un invitado puede agregar productos sin iniciar sesión */
    public function test_un_invitado_puede_agregar_un_producto_al_carrito(): void
    {
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $carritoInvitado = Cart::create(['guest_token' => 'guest-token-agregar']);

        $response = $this->withSession(['cart_guest_token' => 'guest-token-agregar'])
            ->postJson(route('carrito.agregar', $producto), ['cantidad' => 2], $this->jsonHeaders());

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $carritoInvitado->id,
            'producto_id' => $producto->id,
            'cantidad' => 2,
        ]);
    }

    /** 17. Un invitado puede actualizar la cantidad de su carrito */
    public function test_un_invitado_puede_actualizar_la_cantidad_de_un_articulo(): void
    {
        $producto = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $carritoInvitado = Cart::create(['guest_token' => 'guest-token-actualizar']);
        $item = $carritoInvitado->items()->create(['producto_id' => $producto->id, 'cantidad' => 1]);

        $response = $this->withSession(['cart_guest_token' => 'guest-token-actualizar'])
            ->patchJson(route('carrito.actualizar', $item), ['cantidad' => 4], $this->jsonHeaders());

        $response->assertOk();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'cantidad' => 4]);
    }

    /** 18. Un invitado puede eliminar un artículo de su carrito */
    public function test_un_invitado_puede_eliminar_un_articulo_del_carrito(): void
    {
        $producto = Producto::factory()->create();
        $carritoInvitado = Cart::create(['guest_token' => 'guest-token-eliminar']);
        $item = $carritoInvitado->items()->create(['producto_id' => $producto->id, 'cantidad' => 1]);

        $response = $this->withSession(['cart_guest_token' => 'guest-token-eliminar'])
            ->deleteJson(route('carrito.eliminar', $item), [], $this->jsonHeaders());

        $response->assertOk();
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    /** 19. Los carritos de distintos invitados no se mezclan */
    public function test_los_carritos_de_distintos_invitados_no_se_mezclan(): void
    {
        $producto = Producto::factory()->create(['stock' => 10]);
        Cart::create(['guest_token' => 'guest-aislado-a']);
        Cart::create(['guest_token' => 'guest-aislado-b']);

        $this->withSession(['cart_guest_token' => 'guest-aislado-a'])
            ->postJson(route('carrito.agregar', $producto), ['cantidad' => 2], $this->jsonHeaders());

        $this->withSession(['cart_guest_token' => 'guest-aislado-b'])
            ->postJson(route('carrito.agregar', $producto), ['cantidad' => 5], $this->jsonHeaders());

        $carritoA = Cart::where('guest_token', 'guest-aislado-a')->first();
        $carritoB = Cart::where('guest_token', 'guest-aislado-b')->first();

        $this->assertEquals(2, $carritoA->items()->first()->cantidad);
        $this->assertEquals(5, $carritoB->items()->first()->cantidad);
    }

    /** 20. Un invitado no puede modificar el carrito de otro invitado */
    public function test_un_invitado_no_puede_modificar_el_carrito_de_otro_invitado(): void
    {
        $producto = Producto::factory()->create(['stock' => 10]);
        $carritoDueño = Cart::create(['guest_token' => 'guest-dueño']);
        $item = $carritoDueño->items()->create(['producto_id' => $producto->id, 'cantidad' => 1]);

        $response = $this->withSession(['cart_guest_token' => 'guest-intruso'])
            ->patchJson(route('carrito.actualizar', $item), ['cantidad' => 5], $this->jsonHeaders());

        $response->assertStatus(403);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'cantidad' => 1]);
    }

    /** 21. Al iniciar sesión, el carrito de invitado se fusiona con el del usuario (sin duplicar) */
    public function test_el_carrito_de_invitado_se_fusiona_con_el_carrito_al_iniciar_sesion(): void
    {
        $user = User::factory()->create();
        $productoComun = Producto::factory()->create(['precio' => 1000, 'stock' => 10]);
        $productoSoloInvitado = Producto::factory()->create(['precio' => 500, 'stock' => 10]);

        // El usuario ya tenía 2 unidades de $productoComun en su carrito persistido.
        $carritoUsuario = Cart::create(['user_id' => $user->id]);
        $carritoUsuario->items()->create(['producto_id' => $productoComun->id, 'cantidad' => 2]);

        // Como invitado (antes de iniciar sesión) agregó más de ese mismo
        // producto y uno distinto.
        $carritoInvitado = Cart::create(['guest_token' => 'guest-a-fusionar']);
        $carritoInvitado->items()->create(['producto_id' => $productoComun->id, 'cantidad' => 3]);
        $carritoInvitado->items()->create(['producto_id' => $productoSoloInvitado->id, 'cantidad' => 1]);

        // Inicia sesión con ese token de invitado todavía en su sesión y
        // toca el carrito (lo abre) — ahí se dispara la fusión.
        $response = $this->withSession(['cart_guest_token' => 'guest-a-fusionar'])
            ->actingAs($user)
            ->get(route('carrito.index'));

        $response->assertOk();

        // Cantidades sumadas, sin duplicar la línea del producto común.
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $carritoUsuario->id,
            'producto_id' => $productoComun->id,
            'cantidad' => 5,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $carritoUsuario->id,
            'producto_id' => $productoSoloInvitado->id,
            'cantidad' => 1,
        ]);
        $this->assertDatabaseCount('cart_items', 2);

        // El carrito de invitado se eliminó tras la fusión.
        $this->assertDatabaseMissing('carts', ['guest_token' => 'guest-a-fusionar']);
    }

    /* ------------------------------------------------------------ */
    /* Checkout: único punto donde se exige iniciar sesión            */
    /* ------------------------------------------------------------ */

    /** 22. Un invitado que presiona "Proceder al pago" debe iniciar sesión */
    public function test_un_invitado_es_redirigido_a_login_al_intentar_ir_al_checkout(): void
    {
        $response = $this->get(route('checkout.index'));

        $response->assertRedirect(route('login'));
    }

    /** 23. Un usuario autenticado sí puede llegar al checkout (placeholder) */
    public function test_un_usuario_autenticado_puede_acceder_al_checkout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('checkout.index'));

        $response->assertRedirect(route('carrito.index'));
    }

    /**
     * 24. El botón "Proceder al pago" debe ser un enlace real hacia
     * checkout.index (no un <button disabled> inerte), tanto para
     * invitados como para usuarios autenticados — la protección de
     * a quién se le permite pagar vive en la ruta (middleware `auth`
     * + redirect intended), no en la vista.
     */
    public function test_el_carrito_muestra_un_enlace_funcional_para_proceder_al_pago(): void
    {
        $producto = Producto::factory()->create(['stock' => 10]);
        $carritoInvitado = Cart::create(['guest_token' => 'guest-checkout-link']);
        $carritoInvitado->items()->create(['producto_id' => $producto->id, 'cantidad' => 1]);

        $response = $this->withSession(['cart_guest_token' => 'guest-checkout-link'])
            ->get(route('carrito.index'));

        $response->assertOk();
        $response->assertSee('href="'.route('checkout.index').'"', false);
        $response->assertDontSee('disabled', false);
    }

    public function test_la_pagina_del_carrito_muestra_el_estado_vacio(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('carrito.index'));

        $response->assertOk();
        $response->assertSee('Tu carrito está vacío');
    }

    public function test_vaciar_el_carrito_elimina_todos_los_articulos(): void
    {
        $user = User::factory()->create();
        $productoA = Producto::factory()->create();
        $productoB = Producto::factory()->create();
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['producto_id' => $productoA->id, 'cantidad' => 1]);
        $cart->items()->create(['producto_id' => $productoB->id, 'cantidad' => 2]);

        $response = $this->actingAs($user)
            ->deleteJson(route('carrito.vaciar'), [], $this->jsonHeaders());

        $response->assertOk();
        $this->assertDatabaseCount('cart_items', 0);
    }
}
