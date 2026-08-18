<section>
    <header class="mb-3">
        <h2 class="h5 text-danger font-weight-bold mb-1">Eliminar Cuenta</h2>
        <p class="text-muted small mb-0">Una vez que tu cuenta sea eliminada, todos sus recursos y datos serán borrados permanentemente.</p>
    </header>

    <button type="button" class="btn btn-outline-danger mt-2" data-bs-toggle="modal" data-bs-target="#confirmUserDeletionModal">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> Eliminar Cuenta
    </button>

    <!-- Modal de confirmación de Bootstrap -->
    <div class="modal fade" id="confirmUserDeletionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-danger">
                <form method="post" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('delete')

                    <div class="modal-header" style="border-bottom: 1px solid #4a0f18;">
                        <h5 class="modal-title text-danger">¿Estás seguro de que deseas eliminar tu cuenta?</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <p class="text-muted small">
                            Por favor ingresa tu contraseña para confirmar que deseas eliminar tu cuenta de manera permanente.
                        </p>
                        <div class="mb-3">
                            <input type="password" name="password" class="form-control bg-dark text-white border-secondary" placeholder="Tu contraseña">
                        </div>
                    </div>

                    <div class="modal-footer" style="border-top: 1px solid #4a0f18;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger fw-bold">Eliminar Definitivamente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>