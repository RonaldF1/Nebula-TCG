<nav class="navbar navbar-expand-lg nebula-navbar navbar-dark shadow-sm">
    <div class="container">
        <!-- Logo / Marca -->
        <a class="navbar-brand d-flex align-items-center" href="{{ route('dashboard') }}">
            <x-application-logo class="nebula-logo" style="height: 38px; width: auto;" />
        </a>

        <!-- Botón Menú Hamburguesa para Celulares -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nebulaNavbarCollapse" aria-controls="nebulaNavbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Enlaces y Menú desplegable -->
        <div class="collapse navbar-collapse" id="nebulaNavbarCollapse">
            <!-- Enlaces Principales (Izquierda) -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-2">
                <!-- Botón Inicio / Home -->
                <li class="nav-item">
                    <a class="nav-link text-white d-flex align-items-center gap-1 {{ request()->is('/') ? 'active font-weight-bold text-warning' : '' }}" href="{{ url('/') }}">
                        <i class="bi bi-house-door-fill"></i> {{ __('Inicio') }}
                    </a>
                </li>

                <!-- Botón Dashboard -->
                <li class="nav-item">
                    <a class="nav-link text-white d-flex align-items-center gap-1 {{ request()->routeIs('dashboard') ? 'active font-weight-bold text-warning' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-speedometer2"></i> {{ __('Dashboard') }}
                    </a>
                </li>
            </ul>

            <!-- Menú del Usuario (Derecha) -->
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white font-weight-bold" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ Auth::user()->name }}
                    </a>
                    
                    <ul class="dropdown-menu dropdown-menu-end bg-dark border-secondary shadow-lg">
                        <!-- Información rápida del usuario -->
                        <li>
                            <div class="px-3 py-2 border-bottom border-secondary">
                                <div class="text-white font-weight-bold small">{{ Auth::user()->name }}</div>
                                <div class="text-muted small text-truncate" style="max-width: 200px;">{{ Auth::user()->email }}</div>
                            </div>
                        </li>
                        
                        <!-- Opción Mi Perfil -->
                        <li>
                            <a class="dropdown-item text-white py-2" href="{{ route('profile.edit') }}">
                                {{ __('Profile') }}
                            </a>
                        </li>
                        
                        <li><hr class="dropdown-divider border-secondary my-1"></li>
                        
                        <!-- Cerrar Sesión -->
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger font-weight-bold py-2">
                                    {{ __('Log Out') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>