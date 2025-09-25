<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor de TQuery's v0.0.2 funcional</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="dark-mode">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="assets/img/logo.png" alt="Logo" height="30" class="me-2">
                <span class="fw-bold">TQuery Monitor</span>
                <span class="badge bg-light text-dark ms-2">v0.0.2</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="#dashboard">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#config">
                            <i class="fas fa-cog me-1"></i> Configuración
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#logs">
                            <i class="fas fa-clipboard-list me-1"></i> Logs
                        </a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center">
                    <div class="form-check form-switch me-3">
                        <input class="form-check-input" type="checkbox" id="darkModeSwitch" checked>
                        <label class="form-check-label" for="darkModeSwitch">
                            <i class="fas fa-moon"></i>
                        </label>
                    </div>
                    
                    <button class="btn btn-outline-light me-2" id="refreshBtn">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    
                    <div class="dropdown">
                        <button class="btn btn-outline-light dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i> Admin
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i> Perfil</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i> Ajustes</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#" id="aboutBtn"><i class="fas fa-info-circle me-2"></i> Acerca de</a></li>
                            <li><a class="dropdown-item text-danger" href="#"><i class="fas fa-sign-out-alt me-2"></i> Salir</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2">
                <div class="card sidebar-card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-sliders-h me-2"></i> Controles
                    </div>
                    <div class="card-body">
                        <button class="btn btn-success w-100 mb-3" id="startMonitorBtn">
                            <i class="fas fa-play-circle me-2"></i> Iniciar
                        </button>
                        <button class="btn btn-danger w-100 mb-3" id="stopMonitorBtn" disabled>
                            <i class="fas fa-stop-circle me-2"></i> Detener
                        </button>
                        
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="autoStartSwitch">
                            <label class="form-check-label" for="autoStartSwitch">Auto-Iniciar</label>
                        </div>
                        
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="autoCloseSwitch">
                            <label class="form-check-label" for="autoCloseSwitch">Auto-Cerrar</label>
                        </div>
                        
                        <div class="mb-3" id="closeDelayContainer">
                            <label for="closeDelayInput" class="form-label">Tiempo (seg):</label>
                            <input type="number" class="form-control" id="closeDelayInput" value="60" min="10">
                        </div>
                        
                        <button class="btn btn-outline-primary w-100" id="saveConfigBtn">
                            <i class="fas fa-save me-2"></i> Guardar
                        </button>
                    </div>
                </div>
                
                <div class="card sidebar-card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-chart-bar me-2"></i> Estadísticas
                    </div>
                    <div class="card-body">
                        <div class="stat-item">
                            <span class="stat-label">TQuery's Activas:</span>
                            <span class="stat-value" id="activeTqueries">0</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Última Verificación:</span>
                            <span class="stat-value" id="lastCheck">Nunca</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Estado:</span>
                            <span class="stat-value badge bg-secondary" id="monitorStatus">Inactivo</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Panel -->
            <div class="col-lg-10">
                <div class="card main-panel shadow-sm">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</h5>
                        <div class="status-indicator">
                            <span class="me-2">Servidor:</span>
                            <span class="badge bg-success" id="serverStatus">Conectado</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Alertas -->
                        <div class="alert alert-warning animate__animated animate__fadeIn d-none" id="alertBanner">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <span id="alertMessage">Se detectaron nuevas TQuery's!</span>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        </div>
                        
                        <!-- Gráficos -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="chart-container">
                                    <canvas id="tqueriesChart"></canvas>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="chart-container">
                                    <canvas id="durationChart"></canvas>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tabla de TQuery's -->
                        <div class="table-responsive">
                            <table class="table table-hover table-striped" id="tqueriesTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Tiempo</th>
                                        <th>Usuario</th>
                                        <th>Máquina</th>
                                        <th>Programa</th>
                                        <th>Detectado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Datos se cargarán dinámicamente -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Sección de Logs -->
                <div class="card main-panel shadow-sm mt-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i> Registro de Actividad</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="log-container" id="logContent">
                            <!-- Logs se cargarán dinámicamente -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer mt-auto py-3 bg-dark text-white">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <span id="statusBar">Listo</span>
                </div>
                <div class="col-md-6 text-end">
                    <span id="countdownTimer" class="me-3"></span>
                    <span>Monitor de TQuery's v0.0.2 &copy; 2023 Synyster Rick</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Modal About -->
    <div class="modal fade" id="aboutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-info-circle me-2"></i> Acerca de
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <img src="assets/img/logo.png" alt="Logo" height="80" class="mb-3">
                        <h4>Monitor de TQuery's</h4>
                        <p class="version-badge">Versión 0.0.2</p>
                    </div>
                    <p class="text-center">
                        Aplicación desarrollada para monitorear consultas de larga duración en bases de datos.
                    </p>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <div>
                            <p><strong>Desarrollador:</strong></p>
                            <p>Synyster Rick</p>
                        </div>
                        <div>
                            <p><strong>Contacto:</strong></p>
                            <p>contacto@synysterrick.com</p>
                        </div>
                    </div>
                    <hr>
                    <p class="text-center text-muted small">
                        &copy; 2023 Todos los derechos reservados
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/app.js"></script>
<script>
    // Simular clic en el botón Iniciar cuando la página se carga
    document.addEventListener('DOMContentLoaded', function() {
        const startButton = document.getElementById('startMonitorBtn');
        if (startButton) {
            setTimeout(() => {
                startButton.click();
            }, 500);
        }
    });
</script>
</body>
</html>