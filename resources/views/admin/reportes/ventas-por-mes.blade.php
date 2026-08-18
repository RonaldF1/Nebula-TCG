<x-app-layout>
    <div class="container py-5">

        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary">
            <div>
                <h1 class="h3 font-weight-bold text-white mb-1">Ventas por mes</h1>
                <p class="text-muted mb-0">Solo se cuentan pedidos pagados, en proceso o completados.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.reportes.ventas-cliente') }}" class="btn btn-outline-light">Por cliente</a>
                <a href="{{ route('admin.reportes.ventas-mes.pdf') }}" class="btn btn-primary">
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
                                <th>Mes</th>
                                <th class="text-end">Pedidos</th>
                                <th class="text-end">Total vendido</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($datos as $fila)
                                <tr>
                                    <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $fila->mes)->translatedFormat('F Y') }}</td>
                                    <td class="text-end">{{ $fila->cantidad_pedidos }}</td>
                                    <td class="text-end">₡{{ number_format($fila->total_ventas, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Todavía no hay ventas registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($datos->isNotEmpty())
                            <tfoot>
                                <tr class="fw-bold border-top border-secondary">
                                    <td>Total general</td>
                                    <td class="text-end">{{ $datos->sum('cantidad_pedidos') }}</td>
                                    <td class="text-end">₡{{ number_format($datos->sum('total_ventas'), 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
