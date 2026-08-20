<x-app-layout>
    <div class="container py-5">

        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary">
            <div>
                <h1 class="h3 font-weight-bold text-white mb-1">Pedidos</h1>
                <p class="text-muted mb-0">Todas las compras de todos los clientes.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.reportes.ventas-mes') }}" class="btn btn-outline-light">
                    <i class="bi bi-graph-up"></i> Reportes
                </a>
                <a href="{{ route('admin.productos.index') }}" class="btn btn-outline-light">
                    <i class="bi bi-box-seam"></i> Productos
                </a>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-5">
                <input type="text" name="cliente" class="form-control bg-dark text-white border-secondary" placeholder="Buscar por nombre o correo del cliente" value="{{ request('cliente') }}">
            </div>
            <div class="col-md-4">
                <select name="estado" class="form-select bg-dark text-white border-secondary">
                    <option value="">Todos los estados</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ ucfirst(str_replace('_', ' ', $estado)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Filtrar</button>
                <a href="{{ route('admin.pedidos.index') }}" class="btn btn-outline-secondary flex-fill">Limpiar</a>
            </div>
        </form>

        <div class="card bg-dark text-white border-secondary shadow-sm rounded-3">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-white-50">
                                <th>N.º seguimiento</th>
                                <th>Cliente</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pedidos as $pedido)
                                <tr>
                                    <td><code>{{ $pedido->numero_seguimiento ?? '—' }}</code></td>
                                    <td>
                                        {{ $pedido->user->name ?? 'Usuario eliminado' }}
                                        <br><span class="text-muted small">{{ $pedido->user->email ?? '' }}</span>
                                    </td>
                                    <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @php
                                            $colores = [
                                                'pendiente' => 'secondary',
                                                'pagado' => 'success',
                                                'procesando' => 'info',
                                                'completado' => 'success',
                                                'cancelado' => 'dark',
                                                'pago_fallido' => 'danger',
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $colores[$pedido->estado] ?? 'secondary' }}">
                                            {{ ucfirst(str_replace('_', ' ', $pedido->estado)) }}
                                        </span>
                                    </td>
                                    <td class="text-end">₡{{ number_format($pedido->total, 2) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.pedidos.show', $pedido) }}" class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye"></i> Ver
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No hay pedidos que coincidan con el filtro.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-3">
            {{ $pedidos->links('pagination::bootstrap-5') }}
        </div>
    </div>
</x-app-layout>
