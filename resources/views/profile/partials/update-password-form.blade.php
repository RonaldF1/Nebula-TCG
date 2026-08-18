<section>
    <header class="mb-4">
        <h2 class="h5 text-white font-weight-bold mb-1">Actualizar Contraseña</h2>
        <p class="text-muted small mb-0">Asegúrate de que tu cuenta utilice una contraseña larga y segura.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-3">
        @csrf
        @method('put')

        <!-- Contraseña Actual -->
        <div class="mb-3">
            <label for="update_password_current_password" class="form-label text-white-50 small">Contraseña Actual</label>
            <input type="password" id="update_password_current_password" name="current_password" class="form-control bg-dark text-white border-secondary" autocomplete="current-password">
        </div>

        <!-- Nueva Contraseña -->
        <div class="mb-3">
            <label for="update_password_password" class="form-label text-white-50 small">Nueva Contraseña</label>
            <input type="password" id="update_password_password" name="password" class="form-control bg-dark text-white border-secondary" autocomplete="new-password">
        </div>

        <!-- Confirmar Contraseña -->
        <div class="mb-3">
            <label for="update_password_password_confirmation" class="form-label text-white-50 small">Confirmar Contraseña</label>
            <input type="password" id="update_password_password_confirmation" name="password_confirmation" class="form-control bg-dark text-white border-secondary" autocomplete="new-password">
        </div>

        <!-- Botón Guardar -->
        <div class="d-flex align-items-center gap-3 mt-4">
            <button type="submit" class="btn btn-nebula-accent fw-bold px-4 text-dark">Actualizar Contraseña</button>

            @if (session('status') === 'password-updated')
                <span class="text-success small fw-bold"><i class="bi bi-check-circle me-1"></i>Actualizada</span>
            @endif
        </div>
    </form>
</section>