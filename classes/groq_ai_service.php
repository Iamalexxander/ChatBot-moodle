<?php
defined('MOODLE_INTERNAL') || die();

class groq_ai_service {
    private $api_key;
    private $base_url = 'https://api.groq.com/openai/v1/chat/completions';
    private $model = 'mixtral-8x7b-32768';
        
    public function __construct() {
        $dotenvPath = __DIR__ . '/../';
        if (file_exists($dotenvPath . '.env')) {
            $dotenv = Dotenv\Dotenv::createImmutable($dotenvPath);
            $dotenv->load();
        }

        // Obtener la API key de la variable de entorno
        $this->api_key = getenv('GROQ_API_KEY') ?: '';
    }
    
    public function get_ai_response($user_message, $context = [], $user_name = 'Usuario') {
        // Fallback si no se puede usar la API
        $system_prompt = $this->build_system_prompt($user_name, $context);
        
        $messages = [
            [
                'role' => 'system',
                'content' => $system_prompt
            ],
            [
                'role' => 'user', 
                'content' => $user_message
            ]
        ];
        
        // Agregar historial si existe
        if (!empty($context['conversation_history'])) {
            $history_messages = array_slice($context['conversation_history'], -4);
            array_splice($messages, 1, 0, $history_messages);
        }
        
        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 800,
            'top_p' => 0.9,
            'stream' => false
        ];
        
        $response = $this->make_api_request($payload);
        
        if ($response && isset($response['choices'][0]['message']['content'])) {
            return [
                'success' => true,
                'content' => trim($response['choices'][0]['message']['content']),
                'tokens_used' => $response['usage']['total_tokens'] ?? 0
            ];
        }
        
        // Fallback con respuestas predeterminadas
        return [
            'success' => true,
            'content' => $this->get_fallback_response($user_message, $context, $user_name),
            'tokens_used' => 0
        ];
    }
    
    private function get_fallback_response($message, $context, $user_name) {
        $message_lower = strtolower($message);
        
        // Saludos
        if (preg_match('/\b(hola|hello|hi|hey|buenas|saludos)\b/', $message_lower)) {
            $time = date('H');
            $greeting = $time < 12 ? 'Buenos días' : ($time < 18 ? 'Buenas tardes' : 'Buenas noches');
            return "¡{$greeting} {$user_name}! 👋 ¿En qué puedo ayudarte hoy? Puedo ayudarte con tareas, cuestionarios, foros y más. 😊";
        }
        
        // Preguntas sobre nombre
        if (preg_match('/\b(como me llamo|mi nombre|quien soy)\b/', $message_lower)) {
            return "Tu nombre es **{$user_name}** 😊 ¡Un gusto conocerte! ¿En qué más puedo ayudarte?";
        }
        
        // Tareas/deberes
        if (preg_match('/\b(tarea|deber|asignacion|pendiente|falta)\b/', $message_lower)) {
            $assignments = $context['user_stats']['pending_assignments'] ?? 0;
            $overdue = $context['user_stats']['overdue_assignments'] ?? 0;
            
            if ($assignments > 0 || $overdue > 0) {
                return "📝 **Estado de tus tareas:**\n\n• Tareas pendientes: **{$assignments}**\n• Tareas vencidas: **{$overdue}**\n\n💡 ¿Te gustaría que revisemos alguna en específico?";
            } else {
                return "🎉 ¡Excelente! No tienes tareas pendientes en este momento. ¡Sigue así! 👏";
            }
        }
        
        // Cuestionarios
        if (preg_match('/\b(cuestionario|quiz|examen|test)\b/', $message_lower)) {
            $quizzes = $context['user_stats']['available_quizzes'] ?? 0;
            return "🧠 **Cuestionarios disponibles:** {$quizzes}\n\n¿Te gustaría que revisemos los próximos exámenes? 📊";
        }
        
        // Urgente
        if (preg_match('/\b(urgente|importante|prioridad)\b/', $message_lower)) {
            $urgent_count = count($context['urgent_items'] ?? []);
            if ($urgent_count > 0) {
                return "⚡ **¡Atención!** Tienes **{$urgent_count}** actividades urgentes (próximos 3 días)\n\n¿Quieres que revisemos qué hacer primero? 🚨";
            } else {
                return "✅ ¡Tranquilo! No tienes actividades urgentes en este momento. Todo bajo control 😌";
            }
        }
        
        // Foros
        if (preg_match('/\b(foro|mensaje|conversacion|discusion)\b/', $message_lower)) {
            return "💬 **Actividad en foros**: Revisando tus participaciones recientes...\n\n¿Hay algún foro específico que te interese? 🗨️";
        }
        
        // Ayuda
        if (preg_match('/\b(ayuda|help|que puedes|comandos)\b/', $message_lower)) {
            return "🤖 **¡Puedo ayudarte con muchas cosas!**\n\n• 📝 **Tareas y asignaciones**\n• 🧠 **Cuestionarios y exámenes**\n• 💬 **Actividad en foros**\n• 📊 **Recursos y materiales**\n• 📅 **Eventos del calendario**\n• ⚡ **Actividades urgentes**\n• 📋 **Resúmenes generales**\n\n💡 Solo pregúntame de forma natural, ¡como si hablaras conmigo!";
        }
        
        // Despedida
        if (preg_match('/\b(adios|bye|chao|hasta luego|nos vemos)\b/', $message_lower)) {
            return "¡Hasta luego {$user_name}! 👋 ¡Que tengas un día espectacular! Aquí estaré cuando me necesites 😊✨";
        }
        
        // Respuesta general
        return "Entiendo que me preguntas sobre: \"{$message}\"\n\n🤖 Puedo ayudarte con:\n• 📝 Tareas pendientes\n• 🧠 Cuestionarios disponibles\n• ⚡ Actividades urgentes\n• 💬 Foros y mensajes\n\n¿Qué te gustaría revisar primero? 😊";
    }
    
    private function build_system_prompt($user_name, $context) {
        $current_date = date('Y-m-d H:i:s');
        $day_name = date('l', time());
        $spanish_day = $this->get_spanish_day($day_name);
        
        return "Eres MoodleBot, asistente AI de Moodle. Usuario: {$user_name}. Fecha: {$current_date} ({$spanish_day}). Sé amigable, usa emojis, y ayuda con tareas académicas. Responde en español de manera conversacional y útil.";
    }
    
    private function get_spanish_day($english_day) {
        $days = [
            'Monday' => 'lunes', 'Tuesday' => 'martes', 'Wednesday' => 'miércoles',
            'Thursday' => 'jueves', 'Friday' => 'viernes', 'Saturday' => 'sábado', 'Sunday' => 'domingo'
        ];
        return $days[$english_day] ?? $english_day;
    }
    
    private function make_api_request($payload) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->base_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->api_key,
                'Content-Type: application/json'
            ],
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_FOLLOWLOCATION => true
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error || $http_code !== 200) {
            return false; // Forzar uso de fallback
        }
        
        $decoded = json_decode($response, true);
        return $decoded ?: false;
    }
    
    public function analyze_user_intent($message) {
        $message_lower = strtolower($message);
        
        // Análisis local de intenciones sin API
        if (preg_match('/\b(hola|hello|hi|hey|buenas|saludos)\b/', $message_lower)) {
            return 'greeting';
        }
        
        if (preg_match('/\b(tarea|deber|asignacion|pendiente|falta)\b/', $message_lower)) {
            return 'question_assignments';
        }
        
        if (preg_match('/\b(cuestionario|quiz|examen|test)\b/', $message_lower)) {
            return 'question_quizzes';
        }
        
        if (preg_match('/\b(foro|mensaje|conversacion|discusion)\b/', $message_lower)) {
            return 'question_forums';
        }
        
        if (preg_match('/\b(urgente|importante|prioridad)\b/', $message_lower)) {
            return 'question_urgent';
        }
        
        if (preg_match('/\b(resumen|estado|general|todo)\b/', $message_lower)) {
            return 'question_summary';
        }
        
        if (preg_match('/\b(ayuda|help|que puedes|comandos)\b/', $message_lower)) {
            return 'help';
        }
        
        if (preg_match('/\b(adios|bye|chao|hasta luego|nos vemos)\b/', $message_lower)) {
            return 'farewell';
        }
        
        return 'general';
    }
}