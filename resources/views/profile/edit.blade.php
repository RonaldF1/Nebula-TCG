<x-app-layout>
    <div class="container py-5" style="max-width: 900px;">
        
        <!-- Encabezado de la página -->
        <div class="mb-4 pb-3 border-bottom border-secondary">
            <h1 class="h3 font-weight-bold text-white mb-1">Perfil de Usuario</h1>
            <p class="text-muted mb-0">Administra la configuración de tu cuenta, seguridad y compras.</p>
        </div>

        <div class="row g-4">
            
            <!-- TARJETA 1: Información del Perfil -->
            <div class="col-lg-6">
                <div class="card bg-dark text-white shadow rounded-4 h-100" style="border: 1px solid #1e293b;">
                    <div class="card-body p-4">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>
            </div>

            <!-- TARJETA 2: Actualizar Contraseña -->
            <div class="col-lg-6">
                <div class="card bg-dark text-white shadow rounded-4 h-100" style="border: 1px solid #1e293b;">
                    <div class="card-body p-4">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            </div>

            <!-- TARJETA 3: Historial de Compras -->
<div class="col-12">
    <div class="card bg-dark text-white border-secondary shadow-sm rounded-3">
        <div class="card-body p-4">
            <header class="mb-4 d-flex align-items-center gap-2">
                <div>
                    <h2 class="h5 text-white font-weight-bold mb-0">Mis Compras</h2>
                    <p class="text-muted small mb-0">Historial de tus pedidos realizados en la tienda.</p>
                </div>
            </header>

            @if(isset($compras) && $compras->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-white-50 border-secondary">
                                <th># Pedido</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Total</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($compras as $compra)
                                <tr class="border-secondary">
                                    <td class="fw-bold text-white">#{{ $compra->id }}</td>
                                    <td class="text-white-50">{{ $compra->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @php
                                            $badgeClass = match($compra->estado) {
                                                'pagado', 'completado' => 'bg-success',
                                                'procesando', 'pendiente' => 'bg-warning text-dark',
                                                'cancelado', 'pago_fallido' => 'bg-danger',
                                                default => 'bg-secondary'
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">
                                            {{ ucfirst($compra->estado) }}
                                        </span>
                                    </td>
                                    <td class="fw-bold text-warning">
                                        ₡{{ number_format($compra->total, 2) }}
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="collapse" data-bs-target="#pedido-{{ $compra->id }}">
                                            <i class="bi bi-chevron-down me-1"></i> Ver productos
                                        </button>
                                    </td>
                                </tr>
                                <tr class="collapse" id="pedido-{{ $compra->id }}">
                                    <td colspan="5" class="bg-black bg-opacity-50 p-3">
                                        <div class="small">
                                            <span class="text-muted d-block mb-2 fw-bold">Productos en este pedido:</span>
                                            <ul class="list-unstyled mb-0 gap-2 d-flex flex-column">
                                                @foreach($compra->items as $item)
                                                    <li class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-25 text-white-50">
                                                        <div>
                                                            <strong class="text-white">{{ $item->producto->nombre ?? 'Producto sin nombre' }}</strong>
                                                            <span class="ms-2 badge bg-secondary">x{{ $item->cantidad }}</span>
                                                        </div>
                                                        <span class="text-warning font-monospace">₡{{ number_format($item->precio_unitario * $item->cantidad, 2) }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-4 rounded text-center text-muted border border-secondary" style="background-color: #111622;">
                    <i class="bi bi-bag-x fs-2 d-block mb-2 text-white-50"></i>
                    <span>Todavía no tienes pedidos registrados.</span>
                </div>
            @endif
        </div>
    </div>
</div>

            <!-- TARJETA 4: Zona de Peligro / Eliminar Cuenta -->
            <div class="col-12">
                <div class="card shadow rounded-4" style="background-color: #1a1014; border: 1px solid #4a0f18;">
                    <div class="card-body p-4">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>