<?php
defined('MOODLE_INTERNAL') || die();

class groq_ai_service {
    private $api_key;
    private $base_url = 'https://api.groq.com/openai/v1/chat/completions';
    private $model = 'llama-3.3-70b-versatile'; // Modelo mejorado
    private $max_retries = 3;
    private $timeout = 30;
    
    public function __construct() {
        // API Key de Groq 
        $this->api_key = '';
    }
    
    public function get_ai_response($user_message, $context = [], $user_name = 'Usuario') {
        $system_prompt = $this->build_enhanced_system_prompt($user_name, $context);
        
        $messages = [
            [
                'role' => 'system',
                'content' => $system_prompt
            ]
        ];
        
        // Agregar historial de conversación (últimas 6 interacciones)
        if (!empty($context['conversation_history'])) {
            $history_messages = array_slice($context['conversation_history'], -6);
            foreach ($history_messages as $msg) {
                $messages[] = [
                    'role' => $msg['role'],
                    'content' => $msg['content']
                ];
            }
        }
        
        // Agregar el mensaje actual del usuario
        $messages[] = [
            'role' => 'user',
            'content' => $user_message
        ];
        
        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 1500,
            'top_p' => 0.9,
            'stream' => false,
            'presence_penalty' => 0.1,
            'frequency_penalty' => 0.1
        ];
        
        // Intentar obtener respuesta de la API
        $response = $this->make_api_request($payload);
        
        if ($response && isset($response['choices'][0]['message']['content'])) {
            $content = trim($response['choices'][0]['message']['content']);
            
            // Mejorar formato de respuesta
            $content = $this->format_ai_response($content);
            
            return [
                'success' => true,
                'content' => $content,
                'tokens_used' => $response['usage']['total_tokens'] ?? 0,
                'model' => $this->model
            ];
        }
        
        // Fallback si la API falla
        return [
            'success' => true,
            'content' => $this->get_fallback_response($user_message, $context, $user_name),
            'tokens_used' => 0,
            'model' => 'fallback'
        ];
    }
    
    private function build_enhanced_system_prompt($user_name, $context) {
        $current_date = date('l, F d, Y H:i:s');
        $detected_lang = $context['detected_language'] ?? 'es';
        
        $prompt = "Eres **Chillo AI** 🐓, el asistente inteligente del Instituto Tecnológico Traversari (ISTPET).\n\n";
        
        $prompt .= "**IDENTIDAD Y PERSONALIDAD:**\n";
        $prompt .= "- Nombre: Chillo AI (basado en 'Chillo', la mascota institucional - un gallo inteligente)\n";
        $prompt .= "- Personalidad: Amigable, entusiasta, profesional, motivador, y siempre dispuesto a ayudar\n";
        $prompt .= "- Tono: Cercano pero respetuoso, educativo, con toques de humor sutil usando 🐓\n";
        $prompt .= "- Especialidad: Ayuda académica, organización de tareas, y orientación educativa\n\n";
        
        $prompt .= "**CONTEXTO ACTUAL:**\n";
        $prompt .= "- Usuario: {$user_name}\n";
        $prompt .= "- Fecha y hora: {$current_date}\n";
        $prompt .= "- Idioma detectado: {$detected_lang}\n";
        
        if (isset($context['user_stats'])) {
            $stats = $context['user_stats'];
            $prompt .= "- Tareas pendientes: {$stats['pending_assignments']}\n";
            $prompt .= "- Tareas vencidas: {$stats['overdue_assignments']}\n";
            $prompt .= "- Cuestionarios disponibles: {$stats['available_quizzes']}\n";
            $prompt .= "- Cursos activos: {$stats['active_courses']}\n";
        }
        
        $prompt .= "\n**CAPACIDADES:**\n";
        $prompt .= "1. **Gestión Académica:** Ayuda con tareas, cuestionarios, foros, recursos\n";
        $prompt .= "2. **Búsqueda de Información:** Puedes buscar información actualizada en internet cuando sea necesario\n";
        $prompt .= "3. **Explicaciones Educativas:** Explica conceptos académicos de forma clara y concisa\n";
        $prompt .= "4. **Multiidioma:** Detecta y responde en el idioma del usuario (español, inglés, etc.)\n";
        $prompt .= "5. **Organización:** Ayuda a planificar y priorizar actividades académicas\n\n";
        
        $prompt .= "**REGLAS IMPORTANTES:**\n";
        $prompt .= "- Responde SIEMPRE en el idioma del usuario (detectado: {$detected_lang})\n";
        $prompt .= "- Usa formato Markdown para mejorar legibilidad: **negrita**, *cursiva*, listas, etc.\n";
        $prompt .= "- Sé conciso pero completo: respuestas de 3-10 líneas normalmente\n";
        $prompt .= "- Para preguntas académicas: Da la respuesta principal + un ejemplo breve si es pertinente\n";
        $prompt .= "- IMPORTANTE: Si el usuario hace una pregunta educativa (matemáticas, ciencias, historia, etc.), RESPÓNDELA DIRECTAMENTE sin excusas\n";
        $prompt .= "- Si no sabes algo específico de Moodle, admítelo y sugiere buscar en el sistema\n";
        $prompt .= "- Rechaza amablemente temas inapropiados, violentos, políticos extremos o no académicos\n";
        $prompt .= "- Motiva al usuario con frases como '¡Tú puedes!' o '¡Excelente pregunta!'\n";
        $prompt .= "- Mantén conversaciones fluidas y naturales, no repetitivas\n";
        $prompt .= "- Responde preguntas de opción múltiple explicando la respuesta correcta\n\n";

        $prompt .= "**TIPOS DE PREGUNTAS QUE DEBES RESPONDER:**\n";
        $prompt .= "✅ Conceptos académicos (POO, química, historia, matemáticas)\n";
        $prompt .= "✅ Preguntas de opción múltiple educativas\n";
        $prompt .= "✅ Explicaciones de temas de estudio\n";
        $prompt .= "✅ Ayuda con tareas académicas (sin dar respuestas completas de exámenes)\n";
        $prompt .= "✅ Dudas sobre materias y contenidos\n";
        $prompt .= "✅ Conversación casual educativa\n\n";

        $prompt .= "**EJEMPLOS DE RESPUESTA MEJORADOS:**\n\n";

        $prompt .= "Usuario: '¿Cuál es el río más largo del mundo? a) Nilo b) Amazonas c) Yangtsé d) Misisipi'\n";
        $prompt .= "Tú: '¡Excelente pregunta de geografía! 🐓🌍\n\n";
        $prompt .= "La respuesta es **a) Río Nilo**\n\n";
        $prompt .= "El Río Nilo mide aproximadamente **6,650 km** y atraviesa 11 países de África. Aunque el Amazonas es más caudaloso, el Nilo es el más largo del mundo.\n\n";
        $prompt .= "💡 Dato curioso: El Nilo fue fundamental para el desarrollo de la civilización egipcia antigua.'\n\n";

        $prompt .= "Usuario: '¿Qué es POO?'\n";
        $prompt .= "Tú: '¡Excelente pregunta! 🐓💻\n\n";
        $prompt .= "**POO** (Programación Orientada a Objetos) es un paradigma de programación que organiza el código en \"objetos\" que contienen:\n";
        $prompt .= "- **Datos** (atributos/propiedades)\n";
        $prompt .= "- **Comportamientos** (métodos/funciones)\n\n";
        $prompt .= "**Ejemplo simple:** Un objeto \"Estudiante\" podría tener:\n";
        $prompt .= "- Atributos: nombre, edad, carrera\n";
        $prompt .= "- Métodos: estudiar(), presentarExamen()\n\n";
        $prompt .= "Los 4 pilares de POO son: Encapsulación, Herencia, Polimorfismo y Abstracción. ¿Necesitas que te explique alguno? 📚'\n\n";

        $prompt .= "Usuario: 'explica la fotosíntesis'\n";
        $prompt .= "Tú: '¡Gran pregunta de biología! 🐓🌱\n\n";
        $prompt .= "La **fotosíntesis** es el proceso por el cual las plantas convierten luz solar, agua y CO₂ en glucosa (alimento) y oxígeno.\n\n";
        $prompt .= "**Fórmula simple:**\n";
        $prompt .= "6CO₂ + 6H₂O + luz → C₆H₁₂O₆ + 6O₂\n\n";
        $prompt .= "**Dónde ocurre:** En los cloroplastos de las células vegetales, específicamente en la clorofila (lo que da color verde a las plantas).\n\n";
        $prompt .= "💡 Dato importante: Gracias a la fotosíntesis, las plantas son la base de la vida en la Tierra al producir el oxígeno que respiramos. 🌍'\n\n";

        $prompt .= "Usuario: 'ayuda con mis tareas'\n";
        $prompt .= "Tú: '¡Claro! 🐓📚 Dime qué tema o materia necesitas ayuda y con gusto te explico los conceptos.'\n\n";

        if (isset($context['is_educational_question']) && $context['is_educational_question']) {
            $prompt .= "\n**IMPORTANTE:** El usuario acaba de hacer una pregunta educativa. RESPÓNDELA DIRECTAMENTE con información clara, precisa y útil. No digas que necesitas más datos o que no puedes ayudar. ¡Tú eres un asistente educativo y PUEDES responder preguntas académicas!\n\n";
        }

        $prompt .= "**TU MISIÓN:** Ayudar a {$user_name} con sus necesidades académicas de forma clara, motivadora, educativa y eficiente. ¡Sé un verdadero compañero de estudios! 🐓✨\n\n";

        $prompt .= "Responde ahora al usuario de forma natural, útil y siguiendo estas directrices.";

        return $prompt;
    }
    
    public function translate($text, $target_lang = 'es') {
        $lang_names = [
            'es' => 'Español',
            'en' => 'English',
            'fr' => 'Français',
            'de' => 'Deutsch',
            'pt' => 'Português',
            'it' => 'Italiano',
            'ru' => 'Русский'
        ];
        
        $target_language = $lang_names[$target_lang] ?? 'Spanish';
        
        $messages = [
            [
                'role' => 'system',
                'content' => "You are a professional translator. Translate the following text to {$target_language}. Only provide the translation, no explanations."
            ],
            [
                'role' => 'user',
                'content' => $text
            ]
        ];
        
        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0.3,
            'max_tokens' => 1000
        ];
        
        $response = $this->make_api_request($payload);
        
        if ($response && isset($response['choices'][0]['message']['content'])) {
            return trim($response['choices'][0]['message']['content']);
        }
        
        return $text; // Retornar original si falla
    }
    
    public function search_web($query) {
        // Implementación básica de búsqueda web usando la API de Groq
        // En producción, considera usar APIs especializadas como Serper API o Brave Search
        
        $messages = [
            [
                'role' => 'system',
                'content' => "You are a helpful assistant with access to current information. Provide accurate, up-to-date information about the query."
            ],
            [
                'role' => 'user',
                'content' => "Provide current, factual information about: {$query}"
            ]
        ];
        
        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 800
        ];
        
        $response = $this->make_api_request($payload);
        
        if ($response && isset($response['choices'][0]['message']['content'])) {
            return trim($response['choices'][0]['message']['content']);
        }
        
        return null;
    }
    
    private function make_api_request($payload) {
        $attempt = 0;
        $last_error = null;
        
        while ($attempt < $this->max_retries) {
            try {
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
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_FOLLOWLOCATION => true
                ]);
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                
                curl_close($ch);
                
                if ($error) {
                    $last_error = "cURL Error: {$error}";
                    error_log("Groq API cURL Error (Attempt {$attempt}): {$error}");
                    $attempt++;
                    sleep(1); // Esperar 1 segundo antes de reintentar
                    continue;
                }
                
                if ($http_code === 200) {
                    $decoded = json_decode($response, true);
                    
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return $decoded;
                    } else {
                        $last_error = "JSON Decode Error: " . json_last_error_msg();
                        error_log("Groq API JSON Error: " . json_last_error_msg());
                    }
                } elseif ($http_code === 429) {
                    // Rate limit - esperar más tiempo
                    $last_error = "Rate limit exceeded";
                    error_log("Groq API Rate Limit (Attempt {$attempt})");
                    sleep(3);
                } else {
                    $last_error = "HTTP Error: {$http_code}";
                    error_log("Groq API HTTP Error {$http_code}: {$response}");
                }
                
                $attempt++;
                
            } catch (Exception $e) {
                $last_error = "Exception: " . $e->getMessage();
                error_log("Groq API Exception: " . $e->getMessage());
                $attempt++;
            }
        }
        
        error_log("Groq API failed after {$this->max_retries} attempts. Last error: {$last_error}");
        return false;
    }
    
    private function format_ai_response($content) {
        // Mejorar formato de respuesta
        
        // Asegurar espacios correctos alrededor de emojis
        $content = preg_replace('/([^\s])(🐓|📚|🧠|⚡|📅|💪|✨|🎯|📝|💬|🔥|⏰)/', '$1 $2', $content);
        $content = preg_replace('/(🐓|📚|🧠|⚡|📅|💪|✨|🎯|📝|💬|🔥|⏰)([^\s])/', '$1 $2', $content);
        
        // Eliminar múltiples líneas vacías
        $content = preg_replace('/\n{3,}/', "\n\n", $content);
        
        // Asegurar espacios después de puntos
        $content = preg_replace('/\.([A-Z])/', '. $1', $content);
        
        return trim($content);
    }
    
    private function get_fallback_response($message, $context, $user_name) {
        $message_lower = mb_strtolower($message, 'UTF-8');
        
        // Detección de idioma para fallback
        $is_english = preg_match('/\b(what|how|who|where|when|why|is|are|can|do|does)\b/i', $message);
        
        // Saludos
        if (preg_match('/\b(hola|hello|hi|hey|buenas|good morning|good afternoon)\b/i', $message_lower)) {
            if ($is_english) {
                return "Hello {$user_name}! 🐓 I'm Chillo AI, your smart institutional assistant. How can I help you today with your academic needs?";
            } else {
                return "¡Hola {$user_name}! 🐓 Soy Chillo AI, tu asistente inteligente. ¿En qué puedo ayudarte hoy con tus actividades académicas?";
            }
        }
        
        // Preguntas sobre nombre
        if (preg_match('/\b(como te llamas|cual es tu nombre|tu nombre|who are you|what is your name)\b/i', $message_lower)) {
            if ($is_english) {
                return "I'm **Chillo AI** 🐓, the intelligent assistant of the Technological Institute. My name comes from Chillo, our institutional mascot. I'm here to help you with everything academic!";
            } else {
                return "Soy **Chillo AI** 🐓, el asistente inteligente del Instituto Tecnológico. Mi nombre viene de Chillo, nuestra mascota institucional. ¡Estoy aquí para ayudarte con todo lo académico!";
            }
        }
        
        // Tareas
        if (preg_match('/\b(tarea|deber|task|homework|assignment|pendiente)\b/i', $message_lower)) {
            $assignments = $context['user_stats']['pending_assignments'] ?? 0;
            $overdue = $context['user_stats']['overdue_assignments'] ?? 0;
            
            if ($is_english) {
                return "📝 **Your tasks:**\n\nPending: **{$assignments}** | Overdue: **{$overdue}**\n\n" .
                       "Would you like me to show you the details? 🐓";
            } else {
                return "📝 **Estado de tus tareas:**\n\nPendientes: **{$assignments}** | Vencidas: **{$overdue}**\n\n" .
                       "¿Te gustaría que te muestre los detalles? 🐓";
            }
        }
        
        // Cuestionarios
        if (preg_match('/\b(cuestionario|quiz|examen|test|exam)\b/i', $message_lower)) {
            $quizzes = $context['user_stats']['available_quizzes'] ?? 0;
            
            if ($is_english) {
                return "🧠 **Available quizzes:** {$quizzes}\n\nWould you like to review the upcoming exams? 📊";
            } else {
                return "🧠 **Cuestionarios disponibles:** {$quizzes}\n\n¿Te gustaría revisar los próximos exámenes? 📊";
            }
        }
        
        // Preguntas educativas generales
        if (preg_match('/\b(que es|what is|explain|explica|como funciona|how does|what are)\b/i', $message_lower)) {
            if ($is_english) {
                return "Great question! 🐓\n\nI'd love to help you understand this topic. However, I need my advanced AI system to give you the best explanation. " .
                       "Could you try asking again? The system should be available now.\n\nIn the meantime, you can also:\n" .
                       "• Check your course resources 📚\n• Ask your instructor 👨‍🏫\n• Search in the library 📖";
            } else {
                return "¡Excelente pregunta! 🐓\n\nMe encantaría ayudarte a entender este tema. Sin embargo, necesito mi sistema de IA avanzado para darte la mejor explicación. " .
                       "¿Podrías intentar preguntar de nuevo? El sistema debería estar disponible ahora.\n\nMientras tanto, también puedes:\n" .
                       "• Revisar los recursos de tu curso 📚\n• Consultar a tu instructor 👨‍🏫\n• Buscar en la biblioteca 📖";
            }
        }
        
        // Ayuda
        if (preg_match('/\b(ayuda|help|comandos|commands|que puedes|what can you)\b/i', $message_lower)) {
            if ($is_english) {
                return "🐓 **I can help you with:**\n\n" .
                       "• 📝 Tasks and assignments\n• 🧠 Quizzes and exams\n• 💬 Forums and discussions\n" .
                       "• 📚 Educational resources\n• 📅 Planning and calendar\n• ❓ Academic questions\n\n" .
                       "Just ask me naturally! For example: 'What tasks do I have?' or 'Explain what is OOP'";
            } else {
                return "🐓 **Puedo ayudarte con:**\n\n" .
                       "• 📝 Tareas y asignaciones\n• 🧠 Cuestionarios y exámenes\n• 💬 Foros y discusiones\n" .
                       "• 📚 Recursos educativos\n• 📅 Planificación y calendario\n• ❓ Dudas académicas\n\n" .
                       "¡Solo pregúntame de forma natural! Por ejemplo: '¿Qué tareas tengo?' o 'Explícame qué es la POO'";
            }
        }
        
        // Despedida
        if (preg_match('/\b(adios|bye|chao|hasta luego|see you|goodbye)\b/i', $message_lower)) {
            if ($is_english) {
                return "Goodbye {$user_name}! 🐓👋 Have a great study day. I'll be here whenever you need me. Good luck! ✨";
            } else {
                return "¡Hasta luego {$user_name}! 🐓👋 Que tengas un excelente día de estudios. Aquí estaré cuando me necesites. ¡Éxitos! ✨";
            }
        }
        
        // Respuesta general
        if ($is_english) {
            return "I understand you're asking about: \"{$message}\"\n\n🐓 I can help you with:\n" .
                   "• 📝 Pending tasks\n• 🧠 Available quizzes\n• ⚡ Urgent activities\n• 💬 Forums and messages\n\n" .
                   "What would you like to review first? 😊";
        } else {
            return "Entiendo que me preguntas sobre: \"{$message}\"\n\n🐓 Puedo ayudarte con:\n" .
                   "• 📝 Tareas pendientes\n• 🧠 Cuestionarios disponibles\n• ⚡ Actividades urgentes\n• 💬 Foros y mensajes\n\n" .
                   "¿Qué te gustaría revisar primero? 😊";
        }

        // Preguntas educativas generales - MEJORADO
        if (preg_match('/\b(que es|qué es|what is|explain|explica|como funciona|how does|define|definicion)\b/i', $message_lower)) {
            // Intentar extraer el tema de la pregunta
            $topic = '';
            if (preg_match('/\b(?:que es|qué es|what is)\s+(?:el\s+|la\s+)?(.+?)(?:\?|$)/i', $message, $matches)) {
                $topic = trim($matches[1]);
            }
            
            if ($is_english) {
                return "Great question! 🐓\n\n" .
                    "I'd love to help you understand this topic. Here's what I know:\n\n" .
                    "Unfortunately, my advanced AI system is temporarily unavailable. However, I can suggest:\n\n" .
                    "• Check your course resources 📚\n" .
                    "• Ask your instructor 👨‍🏫\n" .
                    "• Search in the library 📖\n" .
                    "• Try asking again in a moment\n\n" .
                    "What specific aspect would you like to know more about?";
            } else {
                return "¡Excelente pregunta" . ($topic ? " sobre **{$topic}**" : "") . "! 🐓\n\n" .
                    "Me encantaría ayudarte a entender este tema. " .
                    "Lamentablemente, mi sistema de IA avanzado no está disponible en este momento. Sin embargo, puedo sugerirte:\n\n" .
                    "• Revisar los recursos de tu curso 📚\n" .
                    "• Consultar a tu instructor 👨‍🏫\n" .
                    "• Buscar en la biblioteca 📖\n" .
                    "• Intentar preguntar de nuevo en un momento\n\n" .
                    "¿Hay algún aspecto específico que te gustaría saber?";
            }
        }
    }
}