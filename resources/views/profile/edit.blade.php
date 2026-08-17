<x-app-layout>
    <div class="container py-5">
        
        <!-- Encabezado de la página -->
        <div class="mb-4 pb-2 border-bottom border-secondary">
            <h1 class="h3 font-weight-bold text-white mb-1">Perfil de Usuario</h1>
            <p class="text-muted">Administra la configuración de tu cuenta, seguridad y compras.</p>
        </div>

        <div class="row g-4">
            
            <!-- TARJETA 1: Información del Perfil -->
            <div class="col-lg-6">
                <div class="card bg-dark text-white border-secondary shadow-sm rounded-3 h-100">
                    <div class="card-body p-4">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>
            </div>

            <!-- TARJETA 2: Actualizar Contraseña -->
            <div class="col-lg-6">
                <div class="card bg-dark text-white border-secondary shadow-sm rounded-3 h-100">
                    <div class="card-body p-4">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            </div>

            <!-- TARJETA 3: Historial de Compras -->
            <div class="col-12">
                <div class="card bg-dark text-white border-secondary shadow-sm rounded-3">
                    <div class="card-body p-4">
                        <header class="mb-3">
                            <h2 class="h5 text-white font-weight-bold mb-1">Mis Compras</h2>
                            <p class="text-muted small mb-0">Aquí verás el historial de tus pedidos realizaciones en la tienda.</p>
                        </header>
                        
                        <div class="p-3 rounded border border-secondary text-center text-muted">
                            <i class="bi bi-bag-x fs-3 d-block mb-2"></i>
                            Todavía no tienes pedidos registrados.
                        </div>
                    </div>
                </div>
            </div>

            <!-- TARJETA 4: Zona de Peligro / Eliminar Cuenta -->
            <div class="col-12">
                <div class="card bg-dark text-white border-danger shadow-sm rounded-3">
                    <div class="card-body p-4">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>