<x-app-layout>
    <div class="container py-5">

        <div class="mb-4 pb-2 border-bottom border-secondary">
            <h1 class="h3 font-weight-bold text-white mb-1">Pedido {{ $order->numero_seguimiento ?? '#'.$order->id }}</h1>
            <a href="{{ route('admin.pedidos.index') }}" class="text-muted small"><i class="bi bi-arrow-left"></i> Volver a pedidos</a>
        </div>

        <div class="row g-4">
            <!-- Datos del cliente y entrega -->
            <div class="col-lg-6">
                <div class="card bg-dark text-white border-secondary shadow-sm rounded-3 h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Cliente y entrega</h2>
                        <ul class="list-unstyled small mb-0">
                            <li class="mb-2"><span class="text-muted">Cliente:</span> {{ $order->user->name ?? 'Usuario eliminado' }}</li>
                            <li class="mb-2"><span class="text-muted">Correo cuenta:</span> {{ $order->user->email ?? '—' }}</li>
                            <li class="mb-2"><span class="text-muted">Nombre de entrega:</span> {{ $order->nombre_cliente ?? '—' }}</li>
                            <li class="mb-2"><span class="text-muted">Correo de entrega:</span> {{ $order->email_cliente ?? '—' }}</li>
                            <li class="mb-2"><span class="text-muted">Teléfono:</span> {{ $order->telefono ?? '—' }}</li>
                            <li class="mb-2"><span class="text-muted">Dirección:</span> {{ $order->direccion ?? '—' }}</li>
                            <li class="mb-2"><span class="text-muted">Provincia / Cantón:</span> {{ $order->provincia ?? '—' }} / {{ $order->canton ?? '—' }}</li>
                            <li class="mb-2"><span class="text-muted">Código postal:</span> {{ $order->codigo_postal ?? '—' }}</li>
                            @if ($order->notas)
                                <li class="mb-2"><span class="text-muted">Notas:</span> {{ $order->notas }}</li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Estado del pedido y del pago -->
            <div class="col-lg-6">
                <div class="card bg-dark text-white border-secondary shadow-sm rounded-3 h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Estado</h2>
                        <ul class="list-unstyled small mb-0">
                            <li class="mb-2"><span class="text-muted">Fecha del pedido:</span> {{ $order->created_at->format('d/m/Y H:i') }}</li>
                            <li class="mb-2"><span class="text-muted">Estado del pedido:</span> {{ ucfirst(str_replace('_', ' ', $order->estado)) }}</li>
                            <li class="mb-2"><span class="text-muted">N.º de seguimiento:</span> <code>{{ $order->numero_seguimiento ?? '—' }}</code></li>

                            @if ($order->payment)
                                <li class="mb-2"><span class="text-muted">Método de pago:</span> {{ ucfirst($order->payment->metodo_pago) }}</li>
                                <li class="mb-2"><span class="text-muted">Proveedor:</span> {{ $order->payment->proveedor ?? '—' }}</li>
                                <li class="mb-2"><span class="text-muted">Estado del pago:</span> {{ ucfirst($order->payment->estado) }}</li>
                                <li class="mb-2"><span class="text-muted">Monto cobrado:</span> ₡{{ number_format($order->payment->monto, 2) }}</li>
                                <li class="mb-2"><span class="text-muted">ID de transacción:</span> <code class="small">{{ $order->payment->transaccion_id ?? '—' }}</code></li>
                            @else
                                <li class="mb-2 text-muted">Sin registro de pago asociado.</li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Productos comprados -->
            <div class="col-12">
                <div class="card bg-dark text-white border-secondary shadow-sm rounded-3">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Productos</h2>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0">
                                <thead>
                                    <tr class="text-white-50">
                                        <th>Producto</th>
                                        <th class="text-end">Cantidad</th>
                                        <th class="text-end">Precio unitario</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td>{{ $item->producto->nombre ?? 'Producto eliminado' }}</td>
                                            <td class="text-end">{{ $item->cantidad }}</td>
                                            <td class="text-end">₡{{ number_format($item->precio_unitario, 2) }}</td>
                                            <td class="text-end">₡{{ number_format($item->subtotal, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end text-muted">Subtotal</td>
                                        <td class="text-end">₡{{ number_format($order->subtotal, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end text-muted">Impuesto</td>
                                        <td class="text-end">₡{{ number_format($order->impuesto, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end text-muted">Envío</td>
                                        <td class="text-end">₡{{ number_format($order->envio, 2) }}</td>
                                    </tr>
                                    <tr class="fw-bold border-top border-secondary">
                                        <td colspan="3" class="text-end">Total</td>
                                        <td class="text-end">₡{{ number_format($order->total, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
