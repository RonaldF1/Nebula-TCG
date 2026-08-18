<x-app-layout>
    <div class="container py-5">

        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary">
            <div>
                <h1 class="h3 font-weight-bold text-white mb-1">Ventas por cliente</h1>
                <p class="text-muted mb-0">Solo se cuentan pedidos pagados, en proceso o completados.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.reportes.ventas-mes') }}" class="btn btn-outline-light">Por mes</a>
                <a href="{{ route('admin.reportes.ventas-cliente.pdf') }}" class="btn btn-primary">
                    <i class="bi bi-file-earmark-pdf"></i> Descargar PDF
                </a>
            </div>
        </div>

        <div class="card bg-dark text-white border-secondary shadow-sm rounded-3">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-white-50">
                                <th>Cliente</th>
                                <th>Correo</th>
                                <th class="text-end">Pedidos</th>
                                <th class="text-end">Total gastado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($datos as $fila)
                                <tr>
                                    <td>{{ $fila->user->name ?? 'Usuario eliminado' }}</td>
                                    <td>{{ $fila->user->email ?? '—' }}</td>
                                    <td class="text-end">{{ $fila->cantidad_pedidos }}</td>
                                    <td class="text-end">₡{{ number_format($fila->total_gastado, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Todavía no hay ventas registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($datos->isNotEmpty())
                            <tfoot>
                                <tr class="fw-bold border-top border-secondary">
                                    <td colspan="2">Total general</td>
                                    <td class="text-end">{{ $datos->sum('cantidad_pedidos') }}</td>
                                    <td class="text-end">₡{{ number_format($datos->sum('total_gastado'), 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
