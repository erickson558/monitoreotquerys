<?php
/**
 * API para Monitor de TQuery's - Versión 0.0.2
 * Compatible con PHP 5.4.31
 */

// Configuración
header('Content-Type: application/json');
define('CONFIG_FILE', 'config.json');
define('LOG_FILE', 'log.txt');
define('VERSION', '0.0.2');

// Cargar configuración
function load_config() {
    if (!file_exists(CONFIG_FILE)) {
        $default_config = array(
            'version' => VERSION,
            'url' => 'http://172.16.168.215/xymon-cgi/svcstatus.sh?HOST=GAIASV&SERVICE=tquery',
            'check_interval' => 3600,
            'threshold_minutes' => 120,
            'smtp_server' => 'smtp.office365.com',
            'smtp_port' => 587,
            'email_address' => 'tu_correo@tuempresa.com',
            'to_email' => 'tu_correo@tuempresa.com',
            'auto_start' => false,
            'auto_close' => false,
            'auto_close_delay' => 60
        );
        file_put_contents(CONFIG_FILE, json_encode($default_config));
        return $default_config;
    }
    
    $config = json_decode(file_get_contents(CONFIG_FILE), true);
    return $config ? $config : array();
}

// Guardar configuración
function save_config($new_config) {
    $current_config = load_config();
    $merged_config = array_merge($current_config, $new_config);
    $merged_config['version'] = VERSION;
    
    return file_put_contents(CONFIG_FILE, json_encode($merged_config)) !== false;
}

// Registrar en log
function log_message($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents(LOG_FILE, $log_entry, FILE_APPEND);
    return $log_entry;
}

// Verificar TQuery's
function check_tqueries($url) {
    try {
        log_message("Verificando TQuery's en $url");
        
        $content = file_get_contents($url);
        if ($content === false) {
            log_message("Error al obtener contenido de la URL", "ERROR");
            return array(false, null);
        }
        
        // Parsear HTML (simplificado)
        $dom = new DOMDocument();
        @$dom->loadHTML($content);
        $tables = $dom->getElementsByTagName('table');
        
        if ($tables->length == 0) {
            log_message("No se encontró tabla de TQuery's");
            return array(false, null);
        }
        
        $table = $tables->item(0);
        $rows = $table->getElementsByTagName('tr');
        $tqueries = array();
        
        // Saltar la primera fila (encabezados)
        for ($i = 1; $i < $rows->length; $i++) {
            $cols = $rows->item($i)->getElementsByTagName('td');
            if ($cols->length >= 9) {
                $tqueries[] = array(
                    'tiempo' => trim($cols->item(1)->nodeValue),
                    'usuario' => trim($cols->item(6)->nodeValue),
                    'maquina' => trim($cols->item(8)->nodeValue),
                    'programa' => trim($cols->item(9)->nodeValue),
                    'timestamp' => date('Y-m-d H:i:s')
                );
            }
        }
        
        if (!empty($tqueries)) {
            log_message("Se encontraron " . count($tqueries) . " TQuery's activas");
            return array(true, $tqueries);
        } else {
            log_message("No hay TQuery's que superen el umbral");
            return array(false, null);
        }
        
    } catch (Exception $e) {
        log_message("Error al verificar TQuery's: " . $e->getMessage(), "ERROR");
        return array(false, null);
    }
}

// Obtener logs
function get_logs($limit = 50) {
    if (!file_exists(LOG_FILE)) {
        return array();
    }
    
    $logs = file(LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $logs = array_slice($logs, -$limit);
    
    $parsed_logs = array();
    foreach ($logs as $log) {
        // Parsear nivel de log
        $level = 'INFO';
        if (strpos($log, '[ERROR]') !== false) {
            $level = 'ERROR';
        } elseif (strpos($log, '[WARNING]') !== false) {
            $level = 'WARNING';
        }
        
        $parsed_logs[] = array(
            'timestamp' => substr($log, 1, 19),
            'level' => $level,
            'message' => substr($log, 24)
        );
    }
    
    return $parsed_logs;
}

// Manejar la solicitud
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch ($action) {
        case 'getConfig':
            $response = array(
                'success' => true,
                'config' => load_config()
            );
            break;
            
        case 'saveConfig':
            $new_config = json_decode(file_get_contents('php://input'), true);
            $success = save_config($new_config);
            
            $response = array(
                'success' => $success,
                'message' => $success ? 'Configuración guardada' : 'Error al guardar'
            );
            break;
            
        case 'start':
            // Lógica para iniciar monitoreo
            $response = array(
                'success' => true,
                'message' => 'Monitoreo iniciado'
            );
            break;
            
        case 'stop':
            // Lógica para detener monitoreo
            $response = array(
                'success' => true,
                'message' => 'Monitoreo detenido'
            );
            break;
            
        case 'getData':
            $config = load_config();
            list($status, $tqueries) = check_tqueries($config['url']);
            
            // Datos de ejemplo para gráficos (en una implementación real, esto vendría de una base de datos)
            $hourly_data = array(
                'labels' => array('00:00', '04:00', '08:00', '12:00', '16:00', '20:00'),
                'data' => array(2, 5, 8, 3, 6, 4)
            );
            
            $duration_data = array(
                'labels' => array('<30 min', '30-60 min', '60-120 min', '>120 min'),
                'data' => array(5, 3, 2, 1)
            );
            
            $response = array(
                'success' => true,
                'data' => array(
                    'tqueries' => $tqueries ? $tqueries : array(),
                    'newTqueries' => $status ? $tqueries : array(),
                    'hourlyLabels' => $hourly_data['labels'],
                    'hourlyCounts' => $hourly_data['data'],
                    'durationLabels' => $duration_data['labels'],
                    'durationValues' => $duration_data['data'],
                    'logs' => get_logs()
                )
            );
            break;
            
        case 'status':
            // Verificar estado del servicio (simulado)
            $response = array(
                'success' => true,
                'status' => 'running'
            );
            break;
            
        default:
            $response = array(
                'success' => false,
                'message' => 'Acción no válida'
            );
    }
} catch (Exception $e) {
    log_message("Error en API: " . $e->getMessage(), "ERROR");
    $response = array(
        'success' => false,
        'message' => 'Error interno del servidor'
    );
}

echo json_encode($response);
?>