<section>
    <header class="mb-4">
        <h2 class="h5 text-white font-weight-bold mb-1">Información del Perfil</h2>
        <p class="text-muted small mb-0">Actualiza la información de tu cuenta y correo electrónico.</p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="mt-3">
        @csrf
        @method('patch')

        <!-- Nombre -->
        <div class="mb-3">
            <label for="name" class="form-label text-white-50 small">Nombre</label>
            <input type="text" id="name" name="name" class="form-control bg-dark text-white border-secondary" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
        </div>

        <!-- Correo Electrónico -->
        <div class="mb-3">
            <label for="email" class="form-label text-white-50 small">Correo Electrónico</label>
            <input type="email" id="email" name="email" class="form-control bg-dark text-white border-secondary" value="{{ old('email', $user->email) }}" required autocomplete="username">
        </div>

        <!-- Dirección -->
        <div class="mb-3">
            <label for="direccion" class="form-label text-white-50 small">Dirección</label>
            <input type="text" id="direccion" name="direccion" class="form-control bg-dark text-white border-secondary" value="{{ old('direccion', $user->direccion ?? 'Venecia') }}">
        </div>

        <!-- Teléfono -->
        <div class="mb-3">
            <label for="telefono" class="form-label text-white-50 small">Teléfono</label>
            <input type="text" id="telefono" name="telefono" class="form-control bg-dark text-white border-secondary" value="{{ old('telefono', $user->telefono ?? '81815453') }}">
        </div>

        <!-- Botón Guardar -->
        <div class="d-flex align-items-center gap-3 mt-4">
            <button type="submit" class="btn btn-nebula-accent fw-bold px-4 text-dark">Guardar Cambios</button>

            @if (session('status') === 'profile-updated')
                <span class="text-success small fw-bold"><i class="bi bi-check-circle me-1"></i>Actualizado</span>
            @endif
        </div>
    </form>
</section>