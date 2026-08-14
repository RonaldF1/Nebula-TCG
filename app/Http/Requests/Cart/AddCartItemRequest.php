<?php

namespace App\Http\Requests\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    /**
     * El middleware `auth` en las rutas del carrito ya exige sesión
     * iniciada; aquí no hay reglas de autorización adicionales por
     * artículo (cualquier usuario autenticado puede agregar productos
     * al SUYO, que es lo único que este request maneja).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Nunca se acepta precio, subtotal ni total desde el cliente:
            // solo la cantidad. El precio real se busca en el servidor.
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:'.config('cart.max_quantity_per_item')],
        ];
    }

    public function messages(): array
    {
        return [
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad mínima es 1.',
            'cantidad.max' => 'Esa cantidad supera el máximo permitido por producto.',
        ];
    }

    public function cantidadSolicitada(): int
    {
        return (int) ($this->validated('cantidad') ?? 1);
    }
}
