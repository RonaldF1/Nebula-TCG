<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    /** Sin URL "intended" pendiente, el registro manda al carrito (nunca a /dashboard). */
    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('carrito.index', absolute: false));
    }

    /**
     * Si el registro se originó al intentar visitar otra página protegida
     * (p. ej. /checkout tras presionar "Proceder al pago" como invitado),
     * debe continuar hacia esa URL en vez de ir al carrito por defecto.
     */
    public function test_registrarse_con_una_url_intended_pendiente_continua_hacia_esa_url(): void
    {
        $response = $this->withSession(['url.intended' => route('checkout.index')])
            ->post('/register', [
                'name' => 'Test User',
                'email' => 'test-intended@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('checkout.index'));
    }

    /** Un usuario ya autenticado que visita /register no debe terminar en /dashboard. */
    public function test_un_usuario_autenticado_que_visita_register_no_es_enviado_al_dashboard(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get('/register');

        $response->assertRedirect(route('home', absolute: false));
    }
}
