<x-app-layout>
    <div class="container py-5" style="max-width: 760px;">

        <div class="mb-4 pb-2 border-bottom border-secondary">
            <h1 class="h3 font-weight-bold text-white mb-1">{{ $modo === 'crear' ? 'Nuevo producto' : 'Editar producto' }}</h1>
            <a href="{{ route('admin.productos.index') }}" class="text-muted small"><i class="bi bi-arrow-left"></i> Volver a administración</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card bg-dark text-white border-secondary shadow-sm rounded-3">
            <div class="card-body p-4">
                <form method="POST"
                      action="{{ $modo === 'crear' ? route('admin.productos.store') : route('admin.productos.update', $producto) }}"
                      enctype="multipart/form-data">
                    @csrf
                    @if ($modo === 'editar')
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="nombre" class="form-label text-white-50 small">Nombre</label>
                        <input type="text" id="nombre" name="nombre" class="form-control bg-dark text-white border-secondary" value="{{ old('nombre', $producto->nombre) }}" required autofocus>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="categoria_id" class="form-label text-white-50 small">Categoría</label>
                            <select id="categoria_id" name="categoria_id" class="form-select bg-dark text-white border-secondary" required>
                                <option value="">Seleccionar...</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id }}" @selected(old('categoria_id', $producto->categoria_id) == $categoria->id)>
                                        {{ $categoria->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tipo_producto" class="form-label text-white-50 small">Tipo de producto</label>
                            <select id="tipo_producto" name="tipo_producto" class="form-select bg-dark text-white border-secondary" required>
                                @foreach (['sobre', 'caja', 'carta', 'accesorio', 'figura'] as $tipo)
                                    <option value="{{ $tipo }}" @selected(old('tipo_producto', $producto->tipo_producto) === $tipo)>
                                        {{ ucfirst($tipo) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="set" class="form-label text-white-50 small">Set (dejar vacío si no aplica)</label>
                            <input type="text" id="set" name="set" class="form-control bg-dark text-white border-secondary" value="{{ old('set', $producto->set) }}" placeholder="Ej. Prismatic Evolutions">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="rareza" class="form-label text-white-50 small">Rareza (dejar vacío si no aplica)</label>
                            <input type="text" id="rareza" name="rareza" class="form-control bg-dark text-white border-secondary" value="{{ old('rareza', $producto->rareza) }}" placeholder="Ej. Ultra Rara">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="anio" class="form-label text-white-50 small">Año</label>
                            <input type="number" id="anio" name="anio" class="form-control bg-dark text-white border-secondary" value="{{ old('anio', $producto->anio) }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="idioma" class="form-label text-white-50 small">Idioma</label>
                            <select id="idioma" name="idioma" class="form-select bg-dark text-white border-secondary" required>
                                @foreach (['español', 'inglés', 'japonés'] as $idioma)
                                    <option value="{{ $idioma }}" @selected(old('idioma', $producto->idioma ?? 'español') === $idioma)>
                                        {{ ucfirst($idioma) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="stock" class="form-label text-white-50 small">Stock</label>
                            <input type="number" id="stock" name="stock" class="form-control bg-dark text-white border-secondary" value="{{ old('stock', $producto->stock ?? 0) }}" min="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="precio" class="form-label text-white-50 small">Precio (₡)</label>
                        <input type="number" step="0.01" id="precio" name="precio" class="form-control bg-dark text-white border-secondary" value="{{ old('precio', $producto->precio) }}" min="0" required>
                    </div>

                    <div class="mb-3">
                        <label for="descripcion" class="form-label text-white-50 small">Descripción</label>
                        <textarea id="descripcion" name="descripcion" rows="3" class="form-control bg-dark text-white border-secondary">{{ old('descripcion', $producto->descripcion) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label for="imagen_archivo" class="form-label text-white-50 small">Imagen del producto</label>
                        <input type="file" id="imagen_archivo" name="imagen_archivo" class="form-control bg-dark text-white border-secondary" accept="image/*">
                        <div class="form-text text-muted">
                            @if ($modo === 'editar')
                                Dejalo vacío para mantener la imagen actual.
                            @else
                                Opcional. Si no subís una, se usará la búsqueda automática por carpeta de set (o un placeholder).
                            @endif
                        </div>
                        @if ($modo === 'editar')
                            <img src="{{ $producto->imagen_url }}" style="width:80px; height:80px; object-fit:cover; border-radius:0.4rem;" class="mt-2" alt="Imagen actual">
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <button type="submit" class="btn btn-primary px-4">
                            {{ $modo === 'crear' ? 'Crear producto' : 'Guardar cambios' }}
                        </button>
                        <a href="{{ route('admin.productos.index') }}" class="btn btn-secondary px-4">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
