<?php
define('AJAX_SCRIPT', true);
require_once('../../../config.php');
require_once('../classes/chatbot_engine.php');

// Verificar autenticación
require_login();

// Headers para AJAX
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Inicializar sesión
if (!isset($_SESSION)) {
    session_start();
}

// Función para respuesta JSON consistente
function send_json_response($success, $data = [], $error = null) {
    $response = ['success' => $success];
    
    if ($success) {
        $response = array_merge($response, $data);
    } else {
        $response['error'] = $error ?: 'Error desconocido';
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $action = required_param('action', PARAM_TEXT);
    
    // Crear instancia del engine con manejo de errores
    try {
        $engine = new chatbot_engine($USER->id, $DB);
    } catch (Exception $e) {
        send_json_response(false, [], 'Error al inicializar el chatbot');
    }
    
    switch ($action) {
        case 'send_message':
            $message = required_param('message', PARAM_TEXT);
            
            // Validar mensaje
            $message = trim($message);
            if (empty($message)) {
                send_json_response(false, [], 'Mensaje vacío');
            }
            
            if (strlen($message) > 1000) {
                send_json_response(false, [], 'Mensaje demasiado largo (máximo 1000 caracteres)');
            }
            
            // Procesar mensaje
            try {
                $response = $engine->process_message($message);
                
                send_json_response(true, [
                    'response' => $response,
                    'timestamp' => time(),
                    'user_name' => $USER->firstname ?: 'Usuario'
                ]);
            } catch (Exception $e) {
                send_json_response(false, [], 'Error al procesar el mensaje');
            }
            break;
            
        case 'get_quick_actions':
            try {
                $actions = $engine->get_quick_actions();
                send_json_response(true, ['actions' => $actions]);
            } catch (Exception $e) {
                send_json_response(false, [], 'Error al cargar acciones rápidas');
            }
            break;
            
        case 'clear_conversation':
            try {
                $engine->clear_conversation();
                send_json_response(true, ['message' => 'Conversación reiniciada']);
            } catch (Exception $e) {
                send_json_response(false, [], 'Error al limpiar conversación');
            }
            break;
            
        case 'get_user_info':
            send_json_response(true, [
                'user' => [
                    'id' => $USER->id,
                    'name' => $USER->firstname ?: 'Usuario',
                    'email' => $USER->email
                ]
            ]);
            break;
            
        default:
            send_json_response(false, [], 'Acción no válida');
    }
    
} catch (moodle_exception $e) {
    send_json_response(false, [], $e->getMessage());
} catch (Exception $e) {
    send_json_response(false, [], 'Error del servidor');
}
?>