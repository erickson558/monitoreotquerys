// assets/js/app.js

document.addEventListener('DOMContentLoaded', function() {
    // Configuración inicial
    const config = {
        apiUrl: 'api/monitor.php',
        refreshInterval: 5000,
        autoCloseDelay: 60,
        isMonitoring: false,
        tqueriesData: [],
        charts: {}
    };

    // Elementos del DOM
    const elements = {
        startBtn: document.getElementById('startMonitorBtn'),
        stopBtn: document.getElementById('stopMonitorBtn'),
        refreshBtn: document.getElementById('refreshBtn'),
        saveConfigBtn: document.getElementById('saveConfigBtn'),
        autoStartSwitch: document.getElementById('autoStartSwitch'),
        autoCloseSwitch: document.getElementById('autoCloseSwitch'),
        closeDelayInput: document.getElementById('closeDelayInput'),
        closeDelayContainer: document.getElementById('closeDelayContainer'),
        darkModeSwitch: document.getElementById('darkModeSwitch'),
        aboutBtn: document.getElementById('aboutBtn'),
        activeTqueries: document.getElementById('activeTqueries'),
        lastCheck: document.getElementById('lastCheck'),
        monitorStatus: document.getElementById('monitorStatus'),
        serverStatus: document.getElementById('serverStatus'),
        statusBar: document.getElementById('statusBar'),
        countdownTimer: document.getElementById('countdownTimer'),
        alertBanner: document.getElementById('alertBanner'),
        alertMessage: document.getElementById('alertMessage'),
        logContent: document.getElementById('logContent'),
        tqueriesTable: document.getElementById('tqueriesTable').querySelector('tbody')
    };

    // Inicialización
    function init() {
        loadConfig();
        setupEventListeners();
        initCharts();
        checkServerStatus();
        
        // Verificar si debe auto-iniciar
        if (config.autoStart) {
            startMonitoring();
        }
    }

    // Cargar configuración
    function loadConfig() {
        fetch(`${config.apiUrl}?action=getConfig`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Actualizar UI con configuración
                    elements.autoStartSwitch.checked = data.config.autoStart;
                    elements.autoCloseSwitch.checked = data.config.autoClose;
                    elements.closeDelayInput.value = data.config.autoCloseDelay;
                    
                    // Actualizar variables
                    config.autoStart = data.config.autoStart;
                    config.autoCloseDelay = data.config.autoCloseDelay;
                    
                    // Mostrar/ocultar contador de cierre
                    toggleCloseDelayContainer();
                }
            })
            .catch(error => {
                console.error('Error loading config:', error);
                showError('No se pudo cargar la configuración');
            });
    }

    // Guardar configuración
    function saveConfig() {
        const newConfig = {
            autoStart: elements.autoStartSwitch.checked,
            autoClose: elements.autoCloseSwitch.checked,
            autoCloseDelay: parseInt(elements.closeDelayInput.value)
        };
        
        fetch(`${config.apiUrl}?action=saveConfig`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(newConfig)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccess('Configuración guardada correctamente');
                
                // Actualizar variables
                config.autoStart = newConfig.autoStart;
                config.autoCloseDelay = newConfig.autoCloseDelay;
                
                // Si está monitoreando y cambió el auto-close, reiniciar contador
                if (config.isMonitoring && newConfig.autoClose) {
                    startAutoCloseCountdown();
                }
            } else {
                showError('Error al guardar configuración');
            }
        })
        .catch(error => {
            console.error('Error saving config:', error);
            showError('Error al guardar configuración');
        });
    }

    // Iniciar monitoreo
    function startMonitoring() {
        fetch(`${config.apiUrl}?action=start`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    config.isMonitoring = true;
                    updateUI();
                    fetchData();
                    startAutoCloseCountdown();
                    showSuccess('Monitoreo iniciado correctamente');
                } else {
                    showError('Error al iniciar monitoreo');
                }
            })
            .catch(error => {
                console.error('Error starting monitor:', error);
                showError('Error al iniciar monitoreo');
            });
    }

    // Detener monitoreo
    function stopMonitoring() {
        fetch(`${config.apiUrl}?action=stop`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    config.isMonitoring = false;
                    updateUI();
                    stopAutoCloseCountdown();
                    showSuccess('Monitoreo detenido correctamente');
                } else {
                    showError('Error al detener monitoreo');
                }
            })
            .catch(error => {
                console.error('Error stopping monitor:', error);
                showError('Error al detener monitoreo');
            });
    }

    // Obtener datos
    function fetchData() {
        if (!config.isMonitoring) return;
        
        fetch(`${config.apiUrl}?action=getData`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    processData(data.data);
                    updateLastCheck();
                    
                    // Programar próxima actualización
                    setTimeout(fetchData, config.refreshInterval);
                }
            })
            .catch(error => {
                console.error('Error fetching data:', error);
                setTimeout(fetchData, config.refreshInterval);
            });
    }

    // Procesar datos recibidos
    function processData(data) {
        // Actualizar estadísticas
        elements.activeTqueries.textContent = data.tqueries.length;
        
        // Actualizar tabla
        updateTable(data.tqueries);
        
        // Actualizar gráficos
        updateCharts(data);
        
        // Actualizar logs
        updateLogs(data.logs);
        
        // Mostrar alerta si hay nuevas TQuery's
        if (data.newTqueries && data.newTqueries.length > 0) {
            showAlert(`Se detectaron ${data.newTqueries.length} nuevas TQuery's`);
        }
    }

    // Actualizar tabla
    function updateTable(tqueries) {
        elements.tqueriesTable.innerHTML = '';
        
        tqueries.forEach(query => {
            const row = document.createElement('tr');
            row.className = 'animate__animated animate__fadeIn';
            row.innerHTML = `
                <td>${query.tiempo}</td>
                <td>${query.usuario}</td>
                <td>${query.maquina}</td>
                <td>${query.programa}</td>
                <td>${query.timestamp}</td>
                <td>
                    <button class="btn btn-sm btn-outline-info" title="Detalles">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
            `;
            elements.tqueriesTable.appendChild(row);
        });
    }

    // Actualizar logs
    function updateLogs(logs) {
        elements.logContent.innerHTML = '';
        
        logs.forEach(log => {
            const logEntry = document.createElement('div');
            logEntry.className = `log-entry ${log.level.toLowerCase()}`;
            logEntry.textContent = `[${log.timestamp}] ${log.message}`;
            elements.logContent.appendChild(logEntry);
        });
        
        // Auto-scroll al final
        elements.logContent.scrollTop = elements.logContent.scrollHeight;
    }

    // Inicializar gráficos
    function initCharts() {
        // Gráfico de TQuery's por hora
        const ctx1 = document.getElementById('tqueriesChart').getContext('2d');
        config.charts.tqueriesChart = new Chart(ctx1, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'TQuery\'s por Hora',
                    data: [],
                    backgroundColor: 'rgba(52, 152, 219, 0.2)',
                    borderColor: 'rgba(52, 152, 219, 1)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        
        // Gráfico de duración
        const ctx2 = document.getElementById('durationChart').getContext('2d');
        config.charts.durationChart = new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'Duración (min)',
                    data: [],
                    backgroundColor: 'rgba(46, 204, 113, 0.5)',
                    borderColor: 'rgba(46, 204, 113, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // Actualizar gráficos
    function updateCharts(data) {
        // Actualizar gráfico de TQuery's por hora
        config.charts.tqueriesChart.data.labels = data.hourlyLabels;
        config.charts.tqueriesChart.data.datasets[0].data = data.hourlyCounts;
        config.charts.tqueriesChart.update();
        
        // Actualizar gráfico de duración
        config.charts.durationChart.data.labels = data.durationLabels;
        config.charts.durationChart.data.datasets[0].data = data.durationValues;
        config.charts.durationChart.update();
    }

    // Contador para cierre automático
    function startAutoCloseCountdown() {
        if (!elements.autoCloseSwitch.checked) return;
        
        let seconds = config.autoCloseDelay;
        elements.countdownTimer.textContent = `Cierre en: ${seconds}s`;
        
        const countdown = setInterval(() => {
            seconds--;
            elements.countdownTimer.textContent = `Cierre en: ${seconds}s`;
            
            if (seconds <= 0) {
                clearInterval(countdown);
                stopMonitoring();
                setTimeout(() => {
                    // Cerrar la ventana (si está en modo app)
                    if (window.close) {
                        window.close();
                    }
                }, 1000);
            }
        }, 1000);
        
        config.autoCloseInterval = countdown;
    }

    function stopAutoCloseCountdown() {
        if (config.autoCloseInterval) {
            clearInterval(config.autoCloseInterval);
            elements.countdownTimer.textContent = '';
        }
    }

    // Verificar estado del servidor
    function checkServerStatus() {
        fetch(`${config.apiUrl}?action=status`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    elements.serverStatus.textContent = 'Conectado';
                    elements.serverStatus.className = 'badge bg-success';
                } else {
                    elements.serverStatus.textContent = 'Desconectado';
                    elements.serverStatus.className = 'badge bg-danger';
                }
            })
            .catch(error => {
                console.error('Error checking server status:', error);
                elements.serverStatus.textContent = 'Error';
                elements.serverStatus.className = 'badge bg-warning text-dark';
            });
    }

    // Actualizar UI según estado
    function updateUI() {
        if (config.isMonitoring) {
            elements.startBtn.disabled = true;
            elements.stopBtn.disabled = false;
            elements.monitorStatus.textContent = 'Activo';
            elements.monitorStatus.className = 'badge bg-success';
            elements.statusBar.textContent = 'Monitoreo en progreso...';
        } else {
            elements.startBtn.disabled = false;
            elements.stopBtn.disabled = true;
            elements.monitorStatus.textContent = 'Inactivo';
            elements.monitorStatus.className = 'badge bg-secondary';
            elements.statusBar.textContent = 'Listo';
        }
    }

    // Actualizar última verificación
    function updateLastCheck() {
        const now = new Date();
        elements.lastCheck.textContent = now.toLocaleTimeString();
    }

    // Mostrar/ocultar contador de cierre
    function toggleCloseDelayContainer() {
        if (elements.autoCloseSwitch.checked) {
            elements.closeDelayContainer.style.display = 'block';
        } else {
            elements.closeDelayContainer.style.display = 'none';
        }
    }

    // Mostrar alerta
    function showAlert(message) {
        elements.alertMessage.textContent = message;
        elements.alertBanner.classList.remove('d-none');
        elements.alertBanner.classList.add('animate__animated', 'animate__shakeX');
        
        // Reproducir sonido de notificación
        const audio = new Audio('assets/sounds/notification.mp3');
        audio.play().catch(e => console.error('Error playing sound:', e));
        
        // Eliminar animación después de que termine
        setTimeout(() => {
            elements.alertBanner.classList.remove('animate__shakeX');
        }, 1000);
    }

    // Mostrar notificación de éxito
    function showSuccess(message) {
        Swal.fire({
            icon: 'success',
            title: 'Éxito',
            text: message,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }

    // Mostrar notificación de error
    function showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }

    // Configurar event listeners
    function setupEventListeners() {
        // Botones
        elements.startBtn.addEventListener('click', startMonitoring);
        elements.stopBtn.addEventListener('click', stopMonitoring);
        elements.refreshBtn.addEventListener('click', fetchData);
        elements.saveConfigBtn.addEventListener('click', saveConfig);
        elements.aboutBtn.addEventListener('click', () => {
            new bootstrap.Modal(document.getElementById('aboutModal')).show();
        });
        
        // Switches
        elements.autoCloseSwitch.addEventListener('change', toggleCloseDelayContainer);
        elements.darkModeSwitch.addEventListener('change', toggleDarkMode);
        
        // Cerrar alerta
        elements.alertBanner.querySelector('.btn-close').addEventListener('click', () => {
            elements.alertBanner.classList.add('d-none');
        });
        
        // Atajos de teclado
        document.addEventListener('keydown', (e) => {
            // Ctrl+Enter para iniciar/detener
            if (e.ctrlKey && e.key === 'Enter') {
                if (config.isMonitoring) {
                    stopMonitoring();
                } else {
                    startMonitoring();
                }
            }
            
            // F5 para actualizar
            if (e.key === 'F5') {
                e.preventDefault();
                fetchData();
            }
        });
    }

    // Alternar modo oscuro/claro
    function toggleDarkMode() {
        if (elements.darkModeSwitch.checked) {
            document.body.classList.add('dark-mode');
            document.body.classList.remove('light-mode');
        } else {
            document.body.classList.add('light-mode');
            document.body.classList.remove('dark-mode');
        }
    }

    // Iniciar la aplicación
    init();
});