<?php

namespace App\Http\Requests\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    /**
     * La propiedad del artículo (que pertenezca al carrito del usuario
     * autenticado) se valida aparte con CartItemPolicy en el controlador,
     * no aquí.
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
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.config('cart.max_quantity_per_item')],
        ];
    }

    public function messages(): array
    {
        return [
            'cantidad.required' => 'Indica una cantidad.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad mínima es 1. Usa el botón de eliminar para quitar el producto.',
            'cantidad.max' => 'Esa cantidad supera el máximo permitido por producto.',
        ];
    }
}
