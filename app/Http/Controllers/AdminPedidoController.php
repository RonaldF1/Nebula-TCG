<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPedidoController extends Controller
{
    /**
     * Listado de TODOS los pedidos de la tienda (de cualquier cliente).
     * Solo accesible por admins (protegido por el middleware 'admin').
     */
    public function index(Request $request): View
    {
        $query = Order::query()->with('user:id,name,email')->orderByDesc('created_at');

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('cliente')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->input('cliente').'%')
                    ->orWhere('email', 'like', '%'.$request->input('cliente').'%');
            });
        }

        $pedidos = $query->paginate(20)->withQueryString();

        // Para el <select> de filtro de estado
        $estados = [
            Order::ESTADO_PENDIENTE,
            Order::ESTADO_PAGADO,
            Order::ESTADO_PROCESANDO,
            Order::ESTADO_COMPLETADO,
            Order::ESTADO_CANCELADO,
            Order::ESTADO_PAGO_FALLIDO,
        ];

        return view('admin.pedidos.index', compact('pedidos', 'estados'));
    }

    /**
     * Detalle completo de UN pedido: items comprados, datos de entrega,
     * estado del pago. El admin puede ver el de cualquier cliente (a
     * diferencia de checkout.confirmacion, que solo lo puede ver el
     * dueño del pedido).
     */
    public function show(Order $order): View
    {
        $order->load(['items.producto', 'payment', 'user']);

        return view('admin.pedidos.show', compact('order'));
    }
}
