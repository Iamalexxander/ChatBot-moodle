<?php
define('AJAX_SCRIPT', true);
require_once('../../../config.php');
require_once('../classes/chatbot_engine.php');

// Verificar autenticación
require_login();

// Headers para AJAX con CORS
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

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
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Función para detectar contenido inapropiado
function is_inappropriate_content($message) {
    $inappropriate_keywords = [
        // Español
        'puta', 'puto', 'verga', 'coño', 'mierda', 'joder', 'carajo', 'hijo de puta',
        'pendejo', 'imbecil', 'idiota', 'estupido', 'cabrón', 'marica', 'gay',
        'sexo', 'porno', 'xxx', 'desnudo', 'viagra', 'drogas', 'cocaina', 'marihuana',
        // Inglés
        'fuck', 'shit', 'bitch', 'asshole', 'dick', 'pussy', 'cock', 'porn',
        'sex', 'nude', 'naked', 'drug', 'cocaine', 'marijuana', 'weed',
        // Otros
        'nazi', 'hitler', 'terrorista', 'matar', 'morir', 'suicidio', 'violación'
    ];
    
    $message_lower = mb_strtolower($message, 'UTF-8');
    
    foreach ($inappropriate_keywords as $keyword) {
        if (mb_strpos($message_lower, $keyword) !== false) {
            return true;
        }
    }
    
    return false;
}

// Función para limpiar y validar mensaje
function sanitize_message($message) {
    // Eliminar etiquetas HTML
    $message = strip_tags($message);
    
    // Eliminar espacios múltiples
    $message = preg_replace('/\s+/', ' ', $message);
    
    // Eliminar caracteres especiales peligrosos
    $message = preg_replace('/[<>{}[\]\\\\]/', '', $message);
    
    return trim($message);
}

try {
    $action = required_param('action', PARAM_TEXT);
    
    // Crear instancia del engine con manejo de errores
    try {
        $engine = new chatbot_engine($USER->id, $DB);
    } catch (Exception $e) {
        error_log('Chatbot Engine Error: ' . $e->getMessage());
        send_json_response(false, [], 'Error al inicializar Chillo AI. Por favor, recarga la página.');
    }
    
    switch ($action) {
        case 'send_message':
            $message = optional_param('message', '', PARAM_RAW);
            
            // Sanitizar mensaje
            $message = sanitize_message($message);
            
            // Validar mensaje vacío
            if (empty($message)) {
                send_json_response(false, [], 'Por favor, escribe un mensaje.');
            }
            
            // Validar longitud
            if (mb_strlen($message, 'UTF-8') > 2000) {
                send_json_response(false, [], 'El mensaje es demasiado largo (máximo 2000 caracteres).');
            }
            
            // Detectar contenido inapropiado
            if (is_inappropriate_content($message)) {
                send_json_response(true, [
                    'response' => [
                        'type' => 'warning',
                        'content' => "🚫 **Lo siento, no puedo ayudarte con ese tema.**\n\nSoy Chillo AI, tu asistente educativo. Estoy aquí para ayudarte con:\n• 📚 Tareas y asignaciones\n• 🧠 Cuestionarios\n• 💬 Foros y discusiones\n• 📊 Recursos académicos\n• ❓ Dudas educativas\n\n¿En qué puedo ayudarte hoy?"
                    ],
                    'timestamp' => time(),
                    'user_name' => $USER->firstname ?: 'Usuario'
                ]);
            }
            
            // Procesar mensaje con rate limiting
            try {
                // Verificar rate limiting (máximo 20 mensajes por minuto)
                if (!isset($_SESSION['message_count'])) {
                    $_SESSION['message_count'] = 0;
                    $_SESSION['message_time'] = time();
                }
                
                if (time() - $_SESSION['message_time'] > 60) {
                    $_SESSION['message_count'] = 0;
                    $_SESSION['message_time'] = time();
                }
                
                if ($_SESSION['message_count'] >= 20) {
                    send_json_response(false, [], 'Has enviado demasiados mensajes. Por favor, espera un momento.');
                }
                
                $_SESSION['message_count']++;
                
                // Procesar el mensaje
                $response = $engine->process_message($message);
                
                send_json_response(true, [
                    'response' => $response,
                    'timestamp' => time(),
                    'user_name' => $USER->firstname ?: 'Usuario'
                ]);
                
            } catch (Exception $e) {
                error_log('Message Processing Error: ' . $e->getMessage());
                send_json_response(false, [], 'Error al procesar tu mensaje. Por favor, inténtalo de nuevo.');
            }
            break;
            
        case 'get_quick_actions':
            try {
                $actions = $engine->get_quick_actions();
                send_json_response(true, ['actions' => $actions]);
            } catch (Exception $e) {
                error_log('Quick Actions Error: ' . $e->getMessage());
                send_json_response(false, [], 'Error al cargar acciones rápidas.');
            }
            break;
            
        case 'clear_conversation':
            try {
                $engine->clear_conversation();
                send_json_response(true, [
                    'message' => '🔄 Conversación reiniciada exitosamente.'
                ]);
            } catch (Exception $e) {
                error_log('Clear Conversation Error: ' . $e->getMessage());
                send_json_response(false, [], 'Error al limpiar la conversación.');
            }
            break;
            
        case 'get_user_info':
            try {
                send_json_response(true, [
                    'user' => [
                        'id' => $USER->id,
                        'name' => $USER->firstname ?: 'Usuario',
                        'fullname' => fullname($USER),
                        'email' => $USER->email,
                        'language' => current_language()
                    ]
                ]);
            } catch (Exception $e) {
                error_log('User Info Error: ' . $e->getMessage());
                send_json_response(false, [], 'Error al obtener información del usuario.');
            }
            break;
            
        case 'translate_message':
            $text = optional_param('text', '', PARAM_RAW);
            $target_lang = optional_param('target_lang', 'es', PARAM_TEXT);
            
            try {
                $translated = $engine->translate_text($text, $target_lang);
                send_json_response(true, [
                    'translated' => $translated,
                    'original' => $text,
                    'target_language' => $target_lang
                ]);
            } catch (Exception $e) {
                error_log('Translation Error: ' . $e->getMessage());
                send_json_response(false, [], 'Error al traducir el mensaje.');
            }
            break;
            
        case 'health_check':
            send_json_response(true, [
                'status' => 'online',
                'timestamp' => time(),
                'version' => '2.0.0',
                'bot_name' => 'Chillo AI'
            ]);
            break;
            
        default:
            send_json_response(false, [], 'Acción no válida: ' . $action);
    }
    
} catch (moodle_exception $e) {
    error_log('Moodle Exception: ' . $e->getMessage());
    send_json_response(false, [], 'Error del sistema: ' . $e->getMessage());
} catch (Exception $e) {
    error_log('General Exception: ' . $e->getMessage());
    send_json_response(false, [], 'Error inesperado. Por favor, contacta al administrador.');
}
?>