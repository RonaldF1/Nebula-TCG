<x-app-layout>
    <div class="container py-5">

        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary">
            <div>
                <h1 class="h3 font-weight-bold text-white mb-1">Administración de productos</h1>
                <p class="text-muted mb-0">Crea, edita o elimina productos del catálogo.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.pedidos.index') }}" class="btn btn-outline-light">
                    <i class="bi bi-receipt"></i> Pedidos
                </a>
                <a href="{{ route('admin.reportes.ventas-mes') }}" class="btn btn-outline-light">
                    <i class="bi bi-graph-up"></i> Reportes
                </a>
                <a href="{{ route('admin.productos.create') }}" class="btn btn-primary px-4">
                    <i class="bi bi-plus-circle"></i> Nuevo producto
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="card bg-dark text-white border-secondary shadow-sm rounded-3">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-white-50">
                                <th>Imagen</th>
                                <th>Nombre</th>
                                <th>Categoría</th>
                                <th>Set</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($productos as $producto)
                                <tr>
                                    <td><img src="{{ $producto->imagen_url }}" style="width:48px; height:48px; object-fit:cover; border-radius:0.4rem;" alt="{{ $producto->nombre }}"></td>
                                    <td>{{ $producto->nombre }}</td>
                                    <td>{{ $producto->categoria->nombre }}</td>
                                    <td>{{ $producto->set ?? '—' }}</td>
                                    <td>₡{{ number_format($producto->precio, 2) }}</td>
                                    <td>
                                        @if ($producto->stock < 1)
                                            <span class="badge bg-danger">Sin stock</span>
                                        @else
                                            {{ $producto->stock }}
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('catalogo.show', $producto) }}" class="btn btn-sm btn-outline-light" title="Ver en el catálogo">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.productos.edit', $producto) }}" class="btn btn-sm btn-primary" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Eliminar"
                                                data-bs-toggle="modal" data-bs-target="#eliminarModal{{ $producto->id }}">
                                            <i class="bi bi-trash"></i>
                                        </button>

                                        <!-- Modal de confirmación (mismo patrón que "Eliminar cuenta") -->
                                        <div class="modal fade" id="eliminarModal{{ $producto->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content bg-dark text-white border-secondary">
                                                    <form method="POST" action="{{ route('admin.productos.destroy', $producto) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <div class="modal-header border-secondary">
                                                            <h5 class="modal-title text-white">¿Eliminar "{{ $producto->nombre }}"?</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p class="text-muted small mb-0">Esta acción no se puede deshacer.</p>
                                                        </div>
                                                        <div class="modal-footer border-secondary">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                            <button type="submit" class="btn btn-danger">Eliminar Definitivamente</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No hay productos todavía.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-3">
            {{ $productos->links('pagination::bootstrap-5') }}
        </div>
    </div>
</x-app-layout>
