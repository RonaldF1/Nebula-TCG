<nav class="navbar navbar-expand-lg nebula-navbar navbar-dark shadow-sm">
    <div class="container">
        <!-- Logo / Marca en el Navbar -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
            <img src="{{ asset('images/logo-nebula.png') }}" alt="Nebula TCG" class="nebula-logo" style="height: 50px; width: auto; object-fit: contain;"
                 onerror="this.style.display='none'; document.getElementById('nebula-text-nav').style.display='inline';">
            <span id="nebula-text-nav" class="fs-4 text-white fw-bold" style="display:none;">Nebula TCG</span>
        </a>

        <!-- Botón Menú Hamburguesa para Celulares -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nebulaNavbarCollapse" aria-controls="nebulaNavbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Enlaces y Menú desplegable -->
        <div class="collapse navbar-collapse" id="nebulaNavbarCollapse">
            <!-- Enlaces Principales (Izquierda) -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-2">
                <!-- Botón Inicio -->
                <li class="nav-item">
                    <a class="nav-link text-white d-flex align-items-center gap-1 {{ request()->is('/') ? 'active font-weight-bold text-warning' : '' }}" href="{{ url('/') }}">
                        <i class="bi bi-house-door-fill"></i> {{ __('Inicio') }}
                    </a>
                </li>

                <!-- Botón Catálogo -->
                <li class="nav-item">
                    <a class="nav-link text-white d-flex align-items-center gap-1 {{ request()->routeIs('catalogo.*') ? 'active font-weight-bold text-warning' : '' }}" href="{{ route('catalogo.index') }}">
                        <i class="bi bi-grid-fill"></i> {{ __('Catálogo') }}
                    </a>
                </li>
            </ul>

            <!-- Menú de Admin y del Usuario (Derecha) -->
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-3">
                @auth
                    <!-- Menú desplegable de Administrador (Solo visible para admin) -->
                    @if(auth()->user()->es_admin)
                        <li class="nav-item dropdown">
                            <a class="text-warning fw-bold text-decoration-none dropdown-toggle d-flex align-items-center gap-1" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-shield-lock-fill fs-5"></i> <span>Admin</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end bg-dark border-secondary shadow-lg">
                                <li><a class="dropdown-item text-white py-2" href="{{ route('admin.productos.index') }}"><i class="bi bi-box-seam me-2 text-white-50"></i>Productos</a></li>
                                <li><a class="dropdown-item text-white py-2" href="{{ route('admin.productos.create') }}"><i class="bi bi-plus-circle me-2 text-white-50"></i>Crear Producto</a></li>
                                <li><hr class="dropdown-divider border-secondary my-1"></li>
                                <li><a class="dropdown-item text-white py-2" href="{{ route('admin.reportes.ventas-mes') }}"><i class="bi bi-graph-up me-2 text-white-50"></i>Reportes</a></li>
                            </ul>
                        </li>
                    @endif

                    <!-- Menú del Usuario -->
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
                                <a class="dropdown-item text-white py-2 d-flex align-items-center gap-2" href="{{ route('profile.edit') }}">
                                    <i class="bi bi-person text-white-50"></i> {{ __('Mi Perfil') }}
                                </a>
                            </li>
                            
                            <li><hr class="dropdown-divider border-secondary my-1"></li>
                            
                            <!-- Cerrar Sesión -->
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger font-weight-bold py-2 d-flex align-items-center gap-2">
                                        <i class="bi bi-box-arrow-right"></i> {{ __('Log Out') }}
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>