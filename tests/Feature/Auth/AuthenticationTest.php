<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    /** Sin URL "intended" pendiente, el login manda al home (nunca a /dashboard). */
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    /**
     * Si el login se originó al intentar visitar otra página protegida
     * (p. ej. /checkout tras presionar "Proceder al pago" como invitado),
     * debe continuar hacia esa URL en vez de ir al home por defecto.
     */
    public function test_iniciar_sesion_con_una_url_intended_pendiente_continua_hacia_esa_url(): void
    {
        $user = User::factory()->create();

        $response = $this->withSession(['url.intended' => route('checkout.index')])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('checkout.index'));
    }

    /** Un usuario ya autenticado que visita /login no debe terminar en /dashboard. */
    public function test_un_usuario_autenticado_que_visita_login_no_es_enviado_al_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
