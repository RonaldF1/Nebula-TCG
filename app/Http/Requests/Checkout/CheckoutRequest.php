<?php

namespace App\Http\Requests\Checkout;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los datos de entrega y el método de pago del checkout. Nunca
 * valida ni recibe precios/totales: esos siempre se recalculan en el
 * servidor (CheckoutService) a partir del carrito real.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La ruta ya exige `auth`; no hay una regla de autorización
        // adicional para "puede hacer checkout" más allá de estar logueado.
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_cliente' => ['required', 'string', 'max:255'],
            'email_cliente' => ['required', 'email', 'max:255'],
            'telefono' => ['required', 'string', 'max:20'],
            'direccion' => ['required', 'string', 'max:255'],
            'provincia' => ['required', 'string', 'max:100'],
            'canton' => ['required', 'string', 'max:100'],
            'codigo_postal' => ['nullable', 'string', 'max:20'],
            'notas' => ['nullable', 'string', 'max:500'],
            'metodo_pago' => ['required', 'string', 'in:'.Payment::METODO_TARJETA.','.Payment::METODO_PAYPAL],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_cliente.required' => 'Ingresa el nombre de quien recibe el pedido.',
            'email_cliente.required' => 'Ingresa un correo de contacto.',
            'email_cliente.email' => 'Ingresa un correo válido.',
            'telefono.required' => 'Ingresa un teléfono de contacto para la entrega.',
            'direccion.required' => 'Ingresa la dirección de entrega.',
            'provincia.required' => 'Ingresa la provincia.',
            'canton.required' => 'Ingresa el cantón o ciudad.',
            'metodo_pago.required' => 'Selecciona un método de pago.',
            'metodo_pago.in' => 'El método de pago seleccionado no es válido.',
        ];
    }

    /**
     * Solo los campos que se guardan como snapshot de entrega en la
     * Order — separado de metodo_pago/idempotency_key, que el
     * controlador usa para otra cosa.
     */
    public function datosEntrega(): array
    {
        return $this->only([
            'nombre_cliente', 'email_cliente', 'telefono',
            'direccion', 'provincia', 'canton', 'codigo_postal', 'notas',
        ]);
    }
}
