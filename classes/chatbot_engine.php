<?php
defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/groq_ai_service.php');
require_once(__DIR__ . '/conversation_manager.php');

class chatbot_engine {
    private $userid;
    private $db;
    private $ai_service;
    private $conversation_manager;
    private $patterns;
    private $synonyms;
    private $personality;
    private $supported_languages;
    
    public function __construct($userid, $db) {
        global $CFG;
        
        $this->userid = $userid;
        $this->db = $db;
        $this->ai_service = new groq_ai_service();
        $this->conversation_manager = new conversation_manager($userid, $db);
        
        // Invalidamos cachés al crear la instancia (una vez por request) para asegurar datos frescos a largo plazo
        \core_cache\helper::purge_by_event('changesincourse');
        \core_cache\helper::purge_by_event('changesincourseenrolments');
        \core_cache\helper::purge_by_event('changesincompletion');  // Opcional, pero útil para tareas y quizzes

        $this->init_supported_languages();
        $this->init_patterns();
        $this->init_synonyms();
        $this->init_personality();
    }
    
    private function init_supported_languages() {
        $this->supported_languages = [
            'es' => 'Español',
            'en' => 'English',
            'fr' => 'Français',
            'de' => 'Deutsch',
            'it' => 'Italiano',
            'pt' => 'Português',
            'ru' => 'Русский',
            'zh' => '中文',
            'ja' => '日本語',
            'ko' => '한국어'
        ];
    }
    
    private function detect_language($text) {
        // Detección simple basada en palabras clave comunes
        $language_patterns = [
            'es' => ['hola', 'qué', 'cómo', 'gracias', 'por favor', 'sí', 'no', 'tarea', 'curso'],
            'en' => ['hello', 'what', 'how', 'thanks', 'please', 'yes', 'no', 'task', 'course', 'assignment'],
            'fr' => ['bonjour', 'merci', 'comment', 'oui', 'non', 'cours', 'devoir'],
            'de' => ['hallo', 'danke', 'wie', 'ja', 'nein', 'kurs', 'aufgabe'],
            'pt' => ['olá', 'obrigado', 'como', 'sim', 'não', 'curso', 'tarefa'],
            'ru' => ['привет', 'спасибо', 'как', 'да', 'нет', 'курс', 'задание'],
            'it' => ['ciao', 'grazie', 'come', 'sì', 'no', 'corso', 'compito']
        ];
        
        $text_lower = mb_strtolower($text, 'UTF-8');
        $scores = [];
        
        foreach ($language_patterns as $lang => $patterns) {
            $scores[$lang] = 0;
            foreach ($patterns as $pattern) {
                if (mb_strpos($text_lower, $pattern) !== false) {
                    $scores[$lang]++;
                }
            }
        }
        
        arsort($scores);
        $detected = key($scores);
        
        // Si no hay coincidencias claras, asumir español
        return ($scores[$detected] > 0) ? $detected : 'es';
    }
    
    public function translate_text($text, $target_lang = 'es') {
        // Usar la API de Groq para traducción
        return $this->ai_service->translate($text, $target_lang);
    }
    
    private function init_personality() {
        $this->personality = [
            'name' => 'Chillo AI',
            'full_name' => 'Chillo AI - El Gallo Institucional Inteligente',
            'mascot' => '🐓',
            'personality_traits' => [
                'amigable', 'inteligente', 'servicial', 'moderno', 'entusiasta',
                'profesional', 'empático', 'proactivo', 'confiable', 'educativo',
                'motivador', 'organizado', 'eficiente'
            ],
            'greeting_responses' => [
                "¡Quiquiriquí! 🐓 Soy **Chillo AI**, tu asistente inteligente del Instituto Tecnológico. ¡Listo para ayudarte con tus tareas académicas!",
                "¡Hola! Chillo AI aquí 🐓✨ Tu compañero digital para todo lo relacionado con tus estudios. ¿En qué puedo ayudarte?",
                "¡Saludos! Soy Chillo 🐓, el gallo más inteligente del campus. Estoy aquí para facilitarte la vida académica.",
                "¡Buenos días/tardes! 🐓 Chillo AI a tu servicio. ¿Listo para conquistar tus tareas?"
            ],
            'how_are_you_responses' => [
                "¡Excelente! 🐓💪 Como un gallo siempre estoy despierto y listo para ayudarte. ¿Y tú, cómo vas con tus estudios?",
                "¡Perfecto! 🐓⚡ Mis circuitos están funcionando al 100%. ¿Qué necesitas hoy?",
                "¡Genial! Como buen gallo, siempre madrugo y estoy activo 🐓☀️ ¿En qué puedo asistirte?",
                "¡De maravilla! 🐓✨ Listo para cacarearte sobre tus tareas pendientes. ¿Revisamos?"
            ],
            'name_responses' => [
                "Soy **Chillo AI** 🐓, tu asistente inteligente del Instituto Tecnológico. Mi nombre viene del famoso Chillo, nuestra mascota institucional.",
                "Me llamo Chillo AI 🐓 - la combinación perfecta entre la tradición de nuestra mascota y la tecnología de inteligencia artificial.",
                "Chillo AI a tus órdenes 🐓✨ Puedes llamarme simplemente Chillo. Estoy aquí para ayudarte con todo lo académico.",
                "Soy Chillo, el gallo digital del ISTPET 🐓🎓 Tu compañero virtual para navegar por Moodle y tus estudios."
            ],
            'thanks_responses' => [
                "¡De nada! 🐓💙 Para eso estoy aquí, para ayudarte a triunfar en tus estudios.",
                "¡Un placer ayudarte! 🐓✨ Recuerda que siempre puedes contar conmigo.",
                "¡No hay de qué! Como buen gallo, mi trabajo es despertar tu potencial 🐓🌟",
                "¡Con gusto! 🐓 Si necesitas algo más, aquí estaré cacaraqueando."
            ],
            'farewell_responses' => [
                "¡Hasta luego! 🐓👋 Que tengas un excelente día de estudios.",
                "¡Nos vemos! Recuerda: ¡el gallo que no canta algo tiene en la garganta! 🐓 ¡Éxitos!",
                "¡Adiós! 🐓✨ Aquí estaré cuando me necesites. ¡A estudiar se ha dicho!",
                "¡Cuídate! 🐓 Regresa cuando quieras, siempre estaré despierto para ti."
            ],
            'confused_responses' => [
                "🐓🤔 Hmm, no estoy seguro de entender. ¿Podrías ser más específico?",
                "Perdona, mi cresta no detectó bien esa consulta 🐓😅 ¿Puedes reformularla?",
                "🐓💭 Necesito que me ayudes un poco más. ¿A qué te refieres exactamente?",
                "Ups, ese cacareo no lo entendí bien 🐓 ¿Podrías darme más detalles?"
            ],
            'encouragement' => [
                "¡Tú puedes! 🐓💪",
                "¡Excelente trabajo! 🐓🌟",
                "¡Vas muy bien! 🐓🚀",
                "¡Sigue así, campeón! 🐓🎯",
                "¡Eres imparable! 🐓⚡",
                "¡El éxito te espera! 🐓🏆"
            ]
        ];
    }
    
    private function init_synonyms() {
        // Sinónimos en múltiples idiomas
        $this->synonyms = [
            // ESPAÑOL - Tareas
            'tareas' => ['tarea', 'tareas', 'deber', 'deberes', 'trabajo', 'trabajos', 'entrega', 'entregas', 
                        'actividad', 'actividades', 'asignacion', 'asignaciones', 'assignment', 'assignments'],
            
            // ESPAÑOL - Cuestionarios
            'cuestionarios' => ['cuestionario', 'cuestionarios', 'quiz', 'quizz', 'examen', 'examenes', 
                              'prueba', 'pruebas', 'evaluacion', 'evaluaciones', 'test', 'tests'],
            
            // ESPAÑOL - Foros
            'foros' => ['foro', 'foros', 'mensaje', 'mensajes', 'comentario', 'comentarios', 'post', 'posts', 
                       'discusion', 'discusiones', 'conversacion', 'conversaciones', 'forum', 'forums'],
            
            // ESPAÑOL - Recursos
            'recursos' => ['recurso', 'recursos', 'material', 'materiales', 'archivo', 'archivos', 'documento', 
                          'documentos', 'pdf', 'pdfs', 'video', 'videos', 'contenido', 'contenidos'],
            
            // ESPAÑOL - Cursos
            'cursos' => ['curso', 'cursos', 'materia', 'materias', 'asignatura', 'asignaturas', 'clase', 
                        'clases', 'modulo', 'modulos', 'subject', 'subjects', 'course', 'courses'],
            
            // INGLÉS - Tasks
            'tasks' => ['task', 'tasks', 'homework', 'assignment', 'assignments', 'work', 'activity', 'activities'],
            
            // INGLÉS - Quizzes
            'quizzes' => ['quiz', 'quizzes', 'test', 'tests', 'exam', 'exams', 'evaluation', 'evaluations'],
            
            // INGLÉS - Forums
            'forums' => ['forum', 'forums', 'message', 'messages', 'post', 'posts', 'discussion', 'discussions'],
            
            // INGLÉS - Resources
            'resources' => ['resource', 'resources', 'material', 'materials', 'file', 'files', 'document', 
                           'documents', 'content', 'contents'],
            
            // INGLÉS - Courses
            'courses' => ['course', 'courses', 'subject', 'subjects', 'class', 'classes', 'module', 'modules'],
            
            // Fechas - Español/Inglés
            'hoy' => ['hoy', 'today', 'el dia de hoy', 'ahorita', 'ahora', 'now'],
            'mañana' => ['mañana', 'manana', 'tomorrow', 'mañan'],
            'ayer' => ['ayer', 'yesterday'],
            
            // Días - Español/Inglés
            'lunes' => ['lunes', 'monday', 'lu', 'mon'],
            'martes' => ['martes', 'tuesday', 'ma', 'tue'],
            'miercoles' => ['miercoles', 'miércoles', 'wednesday', 'mi', 'wed'],
            'jueves' => ['jueves', 'thursday', 'ju', 'thu'],
            'viernes' => ['viernes', 'friday', 'vi', 'fri'],
            'sabado' => ['sabado', 'sábado', 'saturday', 'sa', 'sat'],
            'domingo' => ['domingo', 'sunday', 'do', 'sun'],
            
            // Estados - Español/Inglés
            'urgente' => ['urgente', 'urgentes', 'urgent', 'importante', 'important', 'critico', 'critical'],
            'pendiente' => ['pendiente', 'pendientes', 'pending', 'falta', 'faltan', 'missing'],
            'vence' => ['vence', 'vencen', 'deadline', 'expire', 'expira', 'caduca'],
            
            // Acciones - Español/Inglés
            'ver' => ['ver', 'show', 'mostrar', 'enseñar', 'display'],
            'buscar' => ['buscar', 'search', 'find', 'encontrar', 'locate'],
            'ayuda' => ['ayuda', 'help', 'asistencia', 'assistance', 'support']
        ];
    }
    
    private function init_patterns() {
        $this->patterns = [
            'saludos' => [
                'patterns' => [
                    // Español
                    'hola', 'ola', 'holi', 'buenas', 'buenos dias', 'buen dia', 'buenas tardes', 
                    'buenas noches', 'saludos', 'que tal', 'hey', 'ey',
                    // Inglés
                    'hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening', 'greetings',
                    // Otros
                    'bonjour', 'hallo', 'ciao', 'olá', 'привет'
                ],
                'action' => 'greeting_with_personality'
            ],
            
            'como_estas' => [
                'patterns' => [
                    // Español
                    'como estas', 'como va', 'que tal', 'como andas', 'todo bien', 'como te va',
                    // Inglés
                    'how are you', 'how you doing', 'how are you doing', 'whats up',
                    // Otros
                    'ça va', 'wie geht', 'come stai'
                ],
                'action' => 'how_are_you_response'
            ],
            
            'nombre_pregunta' => [
                'patterns' => [
                    'como te llamas', 'cual es tu nombre', 'tu nombre', 'quien eres', 'que eres',
                    'what is your name', 'whats your name', 'who are you', 'your name'
                ],
                'action' => 'name_response'
            ],
            
            'agradecimiento' => [
                'patterns' => [
                    'gracias', 'muchas gracias', 'mil gracias', 'te agradezco',
                    'thanks', 'thank you', 'thanks a lot', 'thank you very much',
                    'merci', 'danke', 'grazie', 'obrigado'
                ],
                'action' => 'thanks_response'
            ],
            
            'tareas' => [
                'action' => 'get_assignments',
                'keywords' => ['tareas', 'deberes', 'trabajos', 'entregas', 'actividades', 'asignaciones', 
                              'tasks', 'homework', 'assignments']
            ],
            
            'cuestionarios' => [
                'action' => 'get_quizzes',
                'keywords' => ['cuestionarios', 'quiz', 'examenes', 'pruebas', 'evaluaciones', 'tests', 
                              'quizzes', 'exams']
            ],
            
            'foros' => [
                'action' => 'get_forums',
                'keywords' => ['foro', 'foros', 'actividad en foros', 'mensajes', 'comentarios', 'posts', 
                            'discusiones', 'conversaciones', 'participacion', 'discusion',
                            'forums', 'messages', 'discussions', 'forum activity']
            ],
            
            'recursos' => [
                'action' => 'get_resources',
                'keywords' => ['recursos', 'materiales', 'archivos', 'documentos', 'pdfs', 'videos', 
                              'contenido', 'resources', 'materials', 'files', 'documents']
            ],
            
            'cursos' => [
                'action' => 'get_courses',
                'keywords' => ['cursos', 'materias', 'asignaturas', 'clases', 'modulos', 
                              'courses', 'subjects', 'classes']
            ],
            
            'urgente' => [
                'action' => 'get_urgent',
                'keywords' => ['urgente', 'importante', 'critico', 'vence', 'caduca', 
                              'urgent', 'important', 'critical', 'deadline']
            ],
            
            'resumen' => [
                'action' => 'get_summary',
                'keywords' => ['resumen', 'estado', 'situacion', 'progreso', 'panorama',
                              'summary', 'status', 'progress', 'overview']
            ],
            
            'ayuda' => [
                'action' => 'help_with_personality',
                'keywords' => ['ayuda', 'comandos', 'funciones', 'que puedes', 'opciones',
                              'help', 'commands', 'functions', 'what can you', 'options']
            ],
            
            'despedida' => [
                'action' => 'farewell_with_personality',
                'keywords' => ['adios', 'bye', 'chao', 'hasta luego', 'nos vemos', 'goodbye', 'see you']
            ],
            
            'calificaciones' => [
                'action' => 'get_grades',
                'keywords' => ['nota', 'notas', 'calificacion', 'calificaciones', 'puntuacion', 'puntuaciones',
                              'grade', 'grades', 'score', 'scores', 'mark', 'marks', 'resultado', 'resultados']
            ],
            
            'mejor_nota' => [
                'action' => 'get_best_grade',
                'keywords' => ['mejor nota', 'nota mas alta', 'maxima nota', 'mejor calificacion',
                              'best grade', 'highest grade', 'top grade', 'highest score']
            ],
            
            'peor_nota' => [
                'action' => 'get_worst_grade',
                'keywords' => ['peor nota', 'nota mas baja', 'minima nota', 'peor calificacion',
                              'worst grade', 'lowest grade', 'lowest score']
            ],
            
            'notas_deberes' => [
                'action' => 'get_grades_by_type_assign',
                'keywords' => ['nota de tarea', 'notas de tareas', 'nota de deber', 'notas de deberes',
                              'calificacion tarea', 'calificaciones tareas', 'mis deberes calificados',
                              'assignment grades', 'task grades']
            ],
            
            'notas_quizzes' => [
                'action' => 'get_grades_by_type_quiz',
                'keywords' => ['nota de quiz', 'notas de quizzes', 'nota de prueba', 'notas de pruebas',
                            'nota de examen', 'notas de examenes', 'calificacion quiz',
                            'quiz grades', 'test grades', 'exam grades']
            ],

            'retroalimentacion' => [
                'action' => 'get_feedback',
                'keywords' => ['retroalimentacion', 'retroalimentación', 'feedback', 'encuesta', 'opinion']
            ],

            'pendiente_todo' => [
                'action' => 'get_pending_summary',
                'keywords' => ['que me falta', 'qué me falta', 'falta algo', 'pendiente', 'que tengo pendiente',
                            'actividades pendientes', 'todo pendiente', 'what do i have', 'whats pending']
            ],

            'force_refresh_courses' => [
                'patterns' => ['actualizar cursos', 'refrescar cursos', 'cursos nuevos', 'actualizar todo', 'force update courses'],
                'action' => 'force_refresh_courses'
            ]
        ];
    }
    
    public function process_message($message) {
        global $CFG;
        
        $original_message = trim($message);
        
        if (empty($original_message)) {
            return [
                'type' => 'error',
                'content' => $this->get_random_response('confused_responses')
            ];
        }
        
        // Detectar idioma
        $detected_lang = $this->detect_language($original_message);
        
        // Agregar mensaje del usuario al historial
        $this->conversation_manager->add_message('user', $original_message);
        
        // Normalizar y analizar el mensaje
        $normalized_message = $this->normalize_message(mb_strtolower($original_message, 'UTF-8'));
        
        // Verificar patrones de conversación social primero
        $social_response = $this->check_social_patterns($normalized_message);
        if ($social_response) {
            $this->conversation_manager->add_message('assistant', $social_response['content']);
            return $social_response;
        }
        
        $keywords = $this->extract_keywords($normalized_message);
        $date_context = $this->detect_date_context($normalized_message);
        
        // Buscar coincidencias con el sistema
        $matched_actions = [];
        $confidence_scores = [];

        // Detección prioritaria para frases exactas
        $message_clean = mb_strtolower($normalized_message, 'UTF-8');

        // Detección de "más" para paginación
        if (preg_match('/\b(más|mas)\s+(tarea|deberes|foro|quiz|cuestionario)/ui', $message_clean)) {
            if (preg_match('/tarea|deber/ui', $message_clean)) {
                $this->conversation_manager->increment_pagination('assignments');
                $matched_actions = ['get_assignments'];
                $confidence_scores['get_assignments'] = 10;
            } elseif (preg_match('/foro/ui', $message_clean)) {
                $this->conversation_manager->increment_pagination('forums');
                $matched_actions = ['get_forums'];
                $confidence_scores['get_forums'] = 10;
            } elseif (preg_match('/quiz|cuestionario/ui', $message_clean)) {
                $this->conversation_manager->increment_pagination('quizzes');
                $matched_actions = ['get_quizzes'];
                $confidence_scores['get_quizzes'] = 10;
            }
        }
        // Detección de "qué me falta" o "pendiente"
        elseif (preg_match('/\b(que\s+me\s+falta|qué\s+me\s+falta|falta\s+algo|pendiente|todo\s+pendiente|hay\s+algo)/ui', $message_clean)) {
            $matched_actions = ['get_pending_summary'];
            $confidence_scores['get_pending_summary'] = 10;
        }
        // Detección de retroalimentación
        elseif (preg_match('/\b(retroalimentaci[oó]n|feedback|encuesta)\b/ui', $message_clean)) {
            $matched_actions = ['get_feedback'];
            $confidence_scores['get_feedback'] = 10;
        }
        // Detección de foros
        elseif (mb_strpos($message_clean, 'actividad en foros') !== false || 
                mb_strpos($message_clean, 'foro') !== false ||
                mb_strpos($message_clean, 'foros') !== false) {
            $this->conversation_manager->reset_pagination('forums');
            $matched_actions = ['get_forums'];
            $confidence_scores['get_forums'] = 10;
        }
        // Detección de quizzes
        elseif (mb_strpos($message_clean, 'cuestionario') !== false || 
                mb_strpos($message_clean, 'quiz') !== false ||
                mb_strpos($message_clean, 'examen') !== false) {
            $this->conversation_manager->reset_pagination('quizzes');
            $matched_actions = ['get_quizzes'];
            $confidence_scores['get_quizzes'] = 10;
        }
        // Detección de tareas
        elseif (preg_match('/\b(tarea|deber|trabajo|entrega)\b/ui', $message_clean)) {
            $this->conversation_manager->reset_pagination('assignments');
            $matched_actions = ['get_assignments'];
            $confidence_scores['get_assignments'] = 10;
        } else {
            // Detección normal por keywords
            foreach ($this->patterns as $category => $config) {
                if (isset($config['action'])) {
                    $score = $this->calculate_confidence($keywords, $config['keywords'] ?? [$category]);
                    if ($score > 0) {
                        $confidence_scores[$config['action']] = $score;
                        if (!in_array($config['action'], $matched_actions)) {
                            $matched_actions[] = $config['action'];
                        }
                    }
                }
            }
        }
        
        // Si no encontramos coincidencias claras, usar IA
        if (empty($matched_actions)) {
            return $this->handle_with_ai($original_message, $keywords, $date_context, $detected_lang);
        }
        
        // Ordenar acciones por confianza
        if (count($matched_actions) > 1) {
            usort($matched_actions, function($a, $b) use ($confidence_scores) {
                return ($confidence_scores[$b] ?? 0) - ($confidence_scores[$a] ?? 0);
            });
        }
        
        // Ejecutar la acción con mayor confianza
        $response = $this->execute_action($matched_actions[0], $date_context, $normalized_message);
        
        // Agregar respuesta al historial
        if (isset($response['content'])) {
            $this->conversation_manager->add_message('assistant', $response['content']);
        }
        
        return $response;
    }
    
    private function check_social_patterns($message) {
        // Verificar saludos
        foreach ($this->patterns['saludos']['patterns'] as $pattern) {
            if (mb_strpos($message, $pattern) !== false) {
                return [
                    'type' => 'greeting',
                    'content' => $this->get_random_response('greeting_responses')
                ];
            }
        }
        
        // Verificar "¿cómo estás?"
        foreach ($this->patterns['como_estas']['patterns'] as $pattern) {
            if (mb_strpos($message, $pattern) !== false) {
                return [
                    'type' => 'conversation',
                    'content' => $this->get_random_response('how_are_you_responses')
                ];
            }
        }
        
        // Verificar pregunta por nombre
        foreach ($this->patterns['nombre_pregunta']['patterns'] as $pattern) {
            if (mb_strpos($message, $pattern) !== false) {
                return [
                    'type' => 'name',
                    'content' => $this->get_random_response('name_responses')
                ];
            }
        }
        
        // Verificar agradecimientos
        foreach ($this->patterns['agradecimiento']['patterns'] as $pattern) {
            if (mb_strpos($message, $pattern) !== false) {
                return [
                    'type' => 'thanks',
                    'content' => $this->get_random_response('thanks_responses')
                ];
            }
        }
        
        // Verificar despedidas
        if (isset($this->patterns['despedida']['keywords'])) {
            foreach ($this->patterns['despedida']['keywords'] as $pattern) {
                if (mb_strpos($message, $pattern) !== false) {
                    return [
                        'type' => 'farewell',
                        'content' => $this->get_random_response('farewell_responses')
                    ];
                }
            }
        }
        
        return null;
    }
    
    private function get_random_response($response_type) {
        if (isset($this->personality[$response_type])) {
            $responses = $this->personality[$response_type];
            return $responses[array_rand($responses)];
        }
        return "¡Hola! Soy Chillo AI 🐓 ¿En qué puedo ayudarte?";
    }
    
    private function handle_with_ai($message, $keywords, $date_context, $detected_lang = 'es') {
        // Obtener contexto del usuario
        $context = $this->conversation_manager->get_user_context();
        $user_name = $this->conversation_manager->get_user_name();
        
        // Agregar personalidad al contexto
        $context['assistant_name'] = $this->personality['name'];
        $context['personality'] = $this->personality['personality_traits'];
        $context['detected_language'] = $detected_lang;
        
        // Detectar si es una pregunta educativa
        $is_educational_question = $this->is_educational_question($message);
        
        // Mejorar contexto con datos relevantes SOLO si menciona Moodle
        if (array_intersect(['tareas', 'deberes', 'trabajos', 'tasks', 'homework', 'assignments'], $keywords)) {
            $context['assignments_data'] = $this->get_assignments_data();
        }
        
        if (array_intersect(['cuestionarios', 'quiz', 'examenes', 'tests', 'exams'], $keywords)) {
            $context['quizzes_data'] = $this->get_quizzes_data();
        }
        
        if (array_intersect(['foros', 'forums', 'mensajes', 'messages', 'posts'], $keywords)) {
            $context['forums_data'] = $this->get_forums_data();
        }
        
        if (array_intersect(['urgente', 'urgent', 'importante', 'important', 'critico'], $keywords)) {
            $context['urgent_data'] = $this->get_urgent_data();
        }
        
        if (array_intersect(['resumen', 'summary', 'estado', 'status', 'progreso'], $keywords)) {
            $context['summary_data'] = $this->get_summary_data();
        }
        
        // Si mencionó calificaciones o notas
        if (array_intersect(['nota', 'notas', 'calificacion', 'calificaciones', 'grade', 'grades'], $keywords)) {
            $context['grades_data'] = $this->get_grades_data();
            
            // Detectar si menciona nombre específico de tarea
            if (preg_match('/(?:nota|notas|calificacion).*?(?:tarea|deber).*?(?:de|en)?\s+([a-zA-Z0-9]+)/i', $message, $matches) ||
                preg_match('/(?:tarea|deber).*?(?:de|llamado|llamada)?\s+([a-zA-Z0-9]+).*?nota/i', $message, $matches)) {
                $task_name = $matches[1];
                return $this->get_grade_by_task_name($task_name);
            }
            
            // Detectar si pregunta por nota de tarea específica
            if (preg_match('/(?:qu[eé]|cual|what).*?nota.*?(?:deber|tarea|task|assignment)/i', $message) || 
                preg_match('/nota.*?(?:ese|esa|del|de la|en el).*?(?:deber|tarea)/i', $message)) {
                return $this->get_recent_assignment_grade();
            }
            
            // Detectar si pregunta por nota específica
            if (preg_match('/\b(?:nota|notas|calificacion|grade|deber|deberes)\s*(?:con|de|igual a)?\s*(\d+(?:\.\d+)?)\b/i', $message, $matches)) {
                $target_grade = floatval($matches[1]);
                $context['target_grade'] = $target_grade;
                return $this->get_grades_by_value($target_grade);
            }
            
            // Detectar "nota más alta de deber"
            if (preg_match('/nota.*?(?:mas|más).*?(?:alta|alto).*?(?:deber|tarea)/i', $message) ||
                preg_match('/deber.*?(?:mas|más).*?(?:alta|alto).*?nota/i', $message)) {
                return $this->get_best_assignment_grade();
            }
            
            // Si solo dice "notas" o "calificaciones" sin más contexto
            if (preg_match('/^(notas?|calificaciones?)$/i', trim($message))) {
                return $this->get_grades();
            }
        }
        
        // Marcar como pregunta educativa para que la IA responda
        if ($is_educational_question) {
            $context['is_educational_question'] = true;
        }
        
        // Usar IA para generar respuesta
        $ai_response = $this->ai_service->get_ai_response($message, $context, $user_name);
        
        return [
            'type' => 'ai_response',
            'content' => $ai_response['content'],
            'language' => $detected_lang
        ];
    }

    /**
     * Detectar si un mensaje es una pregunta educativa legítima
     */
    private function is_educational_question($message) {
        $message_lower = mb_strtolower($message, 'UTF-8');
        
        // Detectar preguntas de opción múltiple (A) B) C) D) o a) b) c) d))
        if (preg_match('/[a-d]\s*\)/i', $message) && preg_match('/\?/', $message)) {
            return true;
        }
        
        // Detectar "Pregunta:" al inicio
        if (preg_match('/^pregunta\s*:/i', $message)) {
            return true;
        }
        
        // Palabras interrogativas
        $question_words = [
            'que es', 'qué es', 'que son', 'qué son',
            'como', 'cómo', 'cual', 'cuál', 'cuales', 'cuáles',
            'cuando', 'cuándo', 'donde', 'dónde', 'por que', 'por qué', 'porque',
            'quien', 'quién', 'quienes', 'quiénes',
            'explica', 'explicame', 'explícame', 'define', 'definicion', 'definición',
            'what is', 'what are', 'how', 'which', 'when', 'where', 'why', 'who',
            'explain', 'define', 'definition', 'responde', 'answer'
        ];
        
        foreach ($question_words as $word) {
            if (mb_strpos($message_lower, $word) !== false) {
                return true;
            }
        }
        
        // Detectar preguntas con signos de interrogación
        if (mb_strpos($message, '?') !== false) {
            return true;
        }
        
        // Detectar comandos de explicación
        $explanation_patterns = [
            'dime', 'cuentame', 'cuéntame', 'ayuda con',
            'tell me', 'help with'
        ];
        
        foreach ($explanation_patterns as $pattern) {
            if (mb_strpos($message_lower, $pattern) !== false) {
                return true;
            }
        }
        
        return false;
    }
        
    private function normalize_message($message) {
        $message = preg_replace('/[^\w\sáéíóúñü]/ui', ' ', $message);
        $message = preg_replace('/\s+/', ' ', $message);
        return trim($message);
    }
    
    private function extract_keywords($message) {
        $words = explode(' ', $message);
        $keywords = [];
        
        foreach ($words as $word) {
            $word = trim($word);
            if (mb_strlen($word, 'UTF-8') < 2) continue;
            
            foreach ($this->synonyms as $base_word => $variations) {
                if (in_array($word, $variations)) {
                    $keywords[] = $base_word;
                    break;
                }
            }
        }
        
        return array_unique($keywords);
    }
    
    private function calculate_confidence($extracted_keywords, $target_keywords) {
        if (empty($target_keywords)) return 0;
        
        $matches = 0;
        foreach ($target_keywords as $target) {
            if (in_array($target, $extracted_keywords)) {
                $matches++;
            }
        }
        
        return $matches / count($target_keywords);
    }
    
    private function detect_date_context($message) {
        $context = [
            'specific_date' => null,
            'relative_time' => null,
            'urgency' => null
        ];
        
        // Detectar días específicos
        $days = [
            'lunes' => 1, 'monday' => 1,
            'martes' => 2, 'tuesday' => 2,
            'miercoles' => 3, 'miércoles' => 3, 'wednesday' => 3,
            'jueves' => 4, 'thursday' => 4,
            'viernes' => 5, 'friday' => 5,
            'sabado' => 6, 'sábado' => 6, 'saturday' => 6,
            'domingo' => 0, 'sunday' => 0
        ];
        
        foreach ($days as $day => $num) {
            if (mb_strpos($message, $day) !== false) {
                $context['specific_date'] = $num;
                break;
            }
        }
        
        // Detectar tiempo relativo
        if (preg_match('/\b(hoy|today)\b/i', $message)) {
            $context['relative_time'] = 'today';
        } elseif (preg_match('/\b(mañana|manana|tomorrow)\b/i', $message)) {
            $context['relative_time'] = 'tomorrow';
        } elseif (preg_match('/\b(ayer|yesterday)\b/i', $message)) {
            $context['relative_time'] = 'yesterday';
        } elseif (preg_match('/\besta semana|this week\b/i', $message)) {
            $context['relative_time'] = 'this_week';
        } elseif (preg_match('/\bproxima semana|próxima semana|next week\b/i', $message)) {
            $context['relative_time'] = 'next_week';
        }
        
        // Detectar urgencia
        if (preg_match('/\b(urgente|importante|critico|vence|urgent|important|critical|deadline)\b/i', $message)) {
            $context['urgency'] = 'high';
        } elseif (preg_match('/\b(vencido|atrasado|perdido|overdue|late|missing)\b/i', $message)) {
            $context['urgency'] = 'overdue';
        }
        
        return $context;
    }
    
    private function execute_action($action, $date_context = null, $original_message = '') {
        switch ($action) {
            case 'greeting_with_personality':
                return [
                    'type' => 'greeting',
                    'content' => $this->get_random_response('greeting_responses')
                ];
            case 'how_are_you_response':
                return [
                    'type' => 'conversation',
                    'content' => $this->get_random_response('how_are_you_responses')
                ];
            case 'name_response':
                return [
                    'type' => 'name',
                    'content' => $this->get_random_response('name_responses')
                ];
            case 'thanks_response':
                return [
                    'type' => 'thanks',
                    'content' => $this->get_random_response('thanks_responses')
                ];
            case 'farewell_with_personality':
                return [
                    'type' => 'farewell',
                    'content' => $this->get_random_response('farewell_responses')
                ];
            case 'help_with_personality':
                return $this->handle_help_with_personality($original_message);
            case 'get_assignments':
                return $this->get_assignments($date_context);
            case 'get_quizzes':
                return $this->get_quizzes($date_context);
            case 'get_forums':
                return $this->get_forums($date_context);
            case 'get_resources':
                return $this->get_resources($date_context);
            case 'get_courses':
                return $this->get_courses();
            case 'get_urgent':
                return $this->get_urgent();
            case 'get_summary':
                return $this->get_summary();
            case 'get_grades':
                return $this->get_grades();
            case 'get_best_grade':
                return $this->get_best_grade();
            case 'get_worst_grade':
                return $this->get_worst_grade();
            case 'get_grades_by_type_assign':
                return $this->get_grades_by_type('assign');
            case 'get_grades_by_type_quiz':
                return $this->get_grades_by_type('quiz');
            case 'get_feedback':
                return $this->get_feedback($date_context);
            case 'get_pending_summary':
                return $this->get_pending_summary();
            default:
                return [
                    'type' => 'error',
                    'content' => $this->get_random_response('confused_responses')
                ];
        }
    }
    
    private function handle_help_with_personality($message) {
        $help_content = "🐓 **¡Quiquiriquí! Soy Chillo AI**\n\n";
        $help_content .= "Tu asistente inteligente del Instituto Tecnológico. Estoy aquí para ayudarte con todo lo académico.\n\n";
        
        $help_content .= "🎯 **¿Qué puedo hacer por ti?**\n\n";
        
        $help_content .= "📝 **Tareas y Asignaciones:**\n";
        $help_content .= "• \"¿Qué tareas tengo?\"\n";
        $help_content .= "• \"Tareas para mañana\"\n";
        $help_content .= "• \"Actividades urgentes\"\n\n";
        
        $help_content .= "🧠 **Cuestionarios y Exámenes:**\n";
        $help_content .= "• \"Mis cuestionarios\"\n";
        $help_content .= "• \"Exámenes de esta semana\"\n";
        $help_content .= "• \"Pruebas pendientes\"\n\n";
        
        $help_content .= "💬 **Foros y Discusiones:**\n";
        $help_content .= "• \"Actividad en foros\"\n";
        $help_content .= "• \"Mensajes nuevos\"\n";
        $help_content .= "• \"¿Hay discusiones recientes?\"\n\n";
        
        $help_content .= "📚 **Recursos y Materiales:**\n";
        $help_content .= "• \"Mis recursos\"\n";
        $help_content .= "• \"Archivos disponibles\"\n";
        $help_content .= "• \"Materiales del curso\"\n\n";
        
        $help_content .= "📅 **Planificación:**\n";
        $help_content .= "• \"Mi calendario\"\n";
        $help_content .= "• \"Resumen general\"\n";
        $help_content .= "• \"¿Qué tengo hoy?\"\n\n";
        
        $help_content .= "💡 **También puedo:**\n";
        $help_content .= "• Responder preguntas educativas\n";
        $help_content .= "• Explicar conceptos académicos\n";
        $help_content .= "• Ayudarte con dudas de materias\n";
        $help_content .= "• Entender múltiples idiomas\n\n";
        
        $help_content .= "🚀 **Ejemplos de preguntas:**\n";
        $help_content .= "• \"Explícame qué es la POO\"\n";
        $help_content .= "• \"¿Tengo algo urgente para hoy?\"\n";
        $help_content .= "• \"What is machine learning?\" (¡Hablo inglés!)\n";
        $help_content .= "• \"¿Hay foros nuevos?\"\n\n";
        
        $help_content .= "✨ **¡Estoy aquí 24/7 para hacer tu vida académica más fácil!** 🐓";
        
        return [
            'type' => 'help',
            'content' => $help_content
        ];
    }
    
    // Métodos de obtención de datos de Moodle con URLs corregidas
    
    private function get_assignments_data() {
        try {
            $sql = "SELECT 
                        a.id, 
                        a.course, 
                        a.name, 
                        a.intro, 
                        a.duedate, 
                        c.fullname AS course_name,
                        cm.id as cmid,
                        asub.id as submission_id,
                        asub.status as submission_status,
                        asub.timemodified as submission_time,
                        gi.id as grade_item_id,
                        gg.finalgrade,
                        gi.grademax,
                        CASE 
                            WHEN asub.status = 'submitted' AND gg.finalgrade IS NOT NULL THEN 'graded'
                            WHEN asub.status = 'submitted' THEN 'submitted'
                            WHEN a.duedate < ? THEN 'overdue'
                            WHEN a.duedate < ? THEN 'critical'
                            WHEN a.duedate < ? THEN 'high'
                            ELSE 'normal'
                        END as priority
                    FROM {assign} a
                    JOIN {course} c ON c.id = a.course
                    JOIN {course_modules} cm ON cm.instance = a.id 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = 'assign')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    LEFT JOIN {assign_submission} asub ON asub.assignment = a.id 
                        AND asub.userid = ?
                        AND asub.latest = 1
                    LEFT JOIN {grade_items} gi ON gi.iteminstance = a.id 
                        AND gi.itemmodule = 'assign' 
                        AND gi.courseid = c.id
                    LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id 
                        AND gg.userid = ?
                    WHERE ue.userid = ? 
                    AND cm.visible = 1
                    AND c.visible = 1
                    AND a.duedate > ?
                    AND NOT (asub.status = 'submitted' AND gg.finalgrade IS NOT NULL)
                    ORDER BY 
                        CASE 
                            WHEN asub.status = 'submitted' THEN 1
                            WHEN a.duedate < ? THEN 0
                            ELSE 2
                        END,
                        a.duedate ASC
                    LIMIT 30";
            
            $now = time();
            return $this->db->get_records_sql($sql, [
                $now,  // para overdue
                $now + (24 * 60 * 60),  // para critical
                $now + (3 * 24 * 60 * 60),  // para high
                $this->userid,  // para submission
                $this->userid,  // para grade
                $this->userid,  // para enrollment
                $now - (30 * 24 * 60 * 60),  // mostrar hasta tareas de hace 30 días
                $now  // para ordenamiento
            ]) ?: [];
        } catch (Exception $e) {
            error_log('Error getting assignments: ' . $e->getMessage());
            return [];
        }
    }
    
    private function get_quizzes_data() {
        try {
            $sql = "SELECT q.id, q.course, q.name, q.intro, q.timeclose, c.fullname AS course_name,
                           cm.id as cmid
                    FROM {quiz} q
                    JOIN {course} c ON c.id = q.course
                    JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = (SELECT id FROM {modules} WHERE name = 'quiz')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND (q.timeclose = 0 OR q.timeclose > ?)
                    ORDER BY q.timeclose ASC
                    LIMIT 20";
            
            return $this->db->get_records_sql($sql, [$this->userid, time()]) ?: [];
        } catch (Exception $e) {
            error_log('Error getting quizzes: ' . $e->getMessage());
            return [];
        }
    }
    
    private function get_forums_data() {
        try {
            $sql = "SELECT f.id, f.name, f.course, c.fullname AS course_name,
                           cm.id as cmid,
                           COUNT(DISTINCT fp.id) as recent_posts
                    FROM {forum} f
                    JOIN {course} c ON c.id = f.course
                    JOIN {course_modules} cm ON cm.instance = f.id AND cm.module = (SELECT id FROM {modules} WHERE name = 'forum')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    LEFT JOIN {forum_discussions} fd ON fd.forum = f.id
                    LEFT JOIN {forum_posts} fp ON fp.discussion = fd.id AND fp.created > ?
                    WHERE ue.userid = ?
                    GROUP BY f.id, f.name, f.course, c.fullname, cm.id
                    HAVING COUNT(DISTINCT fp.id) > 0
                    ORDER BY recent_posts DESC
                    LIMIT 15";
            
            return $this->db->get_records_sql($sql, [time() - (7 * 24 * 60 * 60), $this->userid]) ?: [];
        } catch (Exception $e) {
            error_log('Error getting forums: ' . $e->getMessage());
            return [];
        }
    }
    
    private function get_urgent_data() {
        try {
            $three_days = time() + (3 * 24 * 60 * 60);
            
            $sql = "SELECT a.id, a.name, a.duedate, a.course, c.fullname AS course_name, 'assignment' as type,
                           cm.id as cmid
                    FROM {assign} a
                    JOIN {course} c ON c.id = a.course
                    JOIN {course_modules} cm ON cm.instance = a.id AND cm.module = (SELECT id FROM {modules} WHERE name = 'assign')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND a.duedate BETWEEN ? AND ?
                    
                    UNION ALL
                    
                    SELECT q.id, q.name, q.timeclose as duedate, q.course, c.fullname AS course_name, 'quiz' as type,
                           cm.id as cmid
                    FROM {quiz} q
                    JOIN {course} c ON c.id = q.course
                    JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = (SELECT id FROM {modules} WHERE name = 'quiz')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND q.timeclose BETWEEN ? AND ?
                    ORDER BY duedate ASC";
            
            return $this->db->get_records_sql($sql, [
                $this->userid, time(), $three_days,
                $this->userid, time(), $three_days
            ]) ?: [];
        } catch (Exception $e) {
            error_log('Error getting urgent items: ' . $e->getMessage());
            return [];
        }
    }
    
    private function get_summary_data() {
        return [
            'assignments' => $this->get_assignments_data(),
            'quizzes' => $this->get_quizzes_data(),
            'urgent' => $this->get_urgent_data(),
            'total_items' => 0
        ];
    }

    /**
     * Obtener TODAS las actividades pendientes del usuario
     */
    private function get_all_pending_activities() {
        try {
            $activities = [];
            
            // 1. TAREAS (assign)
            $sql_assign = "SELECT 
                            a.id, 
                            a.name, 
                            a.course, 
                            a.duedate,
                            c.fullname AS course_name,
                            cm.id as cmid,
                            'Tarea' as activity_type,
                            '📝' as emoji,
                            asub.status as submission_status,
                            gg.finalgrade
                        FROM {assign} a
                        JOIN {course} c ON c.id = a.course
                        JOIN {course_modules} cm ON cm.instance = a.id 
                            AND cm.module = (SELECT id FROM {modules} WHERE name = 'assign')
                        JOIN {enrol} e ON e.courseid = c.id
                        JOIN {user_enrolments} ue ON ue.enrolid = e.id
                        LEFT JOIN {assign_submission} asub ON asub.assignment = a.id 
                            AND asub.userid = ? AND asub.latest = 1
                        LEFT JOIN {grade_items} gi ON gi.iteminstance = a.id 
                            AND gi.itemmodule = 'assign'
                        LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id 
                            AND gg.userid = ?
                        WHERE ue.userid = ?
                        AND cm.visible = 1
                        AND NOT (asub.status = 'submitted' AND gg.finalgrade IS NOT NULL)
                        AND (a.duedate = 0 OR a.duedate > ?)";
            
            $assigns = $this->db->get_records_sql($sql_assign, [
                $this->userid, $this->userid, $this->userid, time() - (7 * 24 * 60 * 60)
            ]);
            
            foreach ($assigns as $assign) {
                $activities[] = [
                    'name' => $assign->name,
                    'course' => $assign->course_name,
                    'type' => $assign->activity_type,
                    'emoji' => $assign->emoji,
                    'cmid' => $assign->cmid,
                    'module' => 'assign',
                    'duedate' => $assign->duedate,
                    'status' => $assign->submission_status === 'submitted' ? 'Entregada' : 'Pendiente'
                ];
            }
            
            // 2. QUIZZES/EXÁMENES (quiz)
            $sql_quiz = "SELECT 
                            q.id,
                            q.name,
                            q.course,
                            q.timeclose as duedate,
                            c.fullname AS course_name,
                            cm.id as cmid,
                            'Cuestionario' as activity_type,
                            '🧠' as emoji
                        FROM {quiz} q
                        JOIN {course} c ON c.id = q.course
                        JOIN {course_modules} cm ON cm.instance = q.id 
                            AND cm.module = (SELECT id FROM {modules} WHERE name = 'quiz')
                        JOIN {enrol} e ON e.courseid = c.id
                        JOIN {user_enrolments} ue ON ue.enrolid = e.id
                        LEFT JOIN {grade_items} gi ON gi.iteminstance = q.id 
                            AND gi.itemmodule = 'quiz'
                        LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id 
                            AND gg.userid = ?
                        WHERE ue.userid = ?
                        AND cm.visible = 1
                        AND gg.finalgrade IS NULL
                        AND (q.timeclose = 0 OR q.timeclose > ?)";
            
            $quizzes = $this->db->get_records_sql($sql_quiz, [$this->userid, $this->userid, time()]);
            
            foreach ($quizzes as $quiz) {
                $activities[] = [
                    'name' => $quiz->name,
                    'course' => $quiz->course_name,
                    'type' => $quiz->activity_type,
                    'emoji' => $quiz->emoji,
                    'cmid' => $quiz->cmid,
                    'module' => 'quiz',
                    'duedate' => $quiz->duedate,
                    'status' => 'Pendiente'
                ];
            }
            
            // 3. FOROS (forum)
            $sql_forum = "SELECT 
                            f.id,
                            f.name,
                            f.course,
                            c.fullname AS course_name,
                            cm.id as cmid,
                            'Foro' as activity_type,
                            '💬' as emoji,
                            COUNT(DISTINCT fd.id) as total_discussions,
                            COUNT(DISTINCT CASE WHEN fp.userid = ? THEN fp.id END) as user_posts
                        FROM {forum} f
                        JOIN {course} c ON c.id = f.course
                        JOIN {course_modules} cm ON cm.instance = f.id 
                            AND cm.module = (SELECT id FROM {modules} WHERE name = 'forum')
                        JOIN {enrol} e ON e.courseid = c.id
                        JOIN {user_enrolments} ue ON ue.enrolid = e.id
                        LEFT JOIN {forum_discussions} fd ON fd.forum = f.id
                        LEFT JOIN {forum_posts} fp ON fp.discussion = fd.id
                        WHERE ue.userid = ?
                        AND cm.visible = 1
                        GROUP BY f.id, f.name, f.course, c.fullname, cm.id
                        HAVING COUNT(DISTINCT fd.id) > COUNT(DISTINCT CASE WHEN fp.userid = ? THEN fp.id END)";
            
            $forums = $this->db->get_records_sql($sql_forum, [$this->userid, $this->userid, $this->userid]);
            
            foreach ($forums as $forum) {
                $pending_count = $forum->total_discussions - $forum->user_posts;
                $activities[] = [
                    'name' => $forum->name,
                    'course' => $forum->course_name,
                    'type' => $forum->activity_type,
                    'emoji' => $forum->emoji,
                    'cmid' => $forum->cmid,
                    'module' => 'forum',
                    'duedate' => 0,
                    'status' => "{$pending_count} sin responder"
                ];
            }
            
            // 4. RETROALIMENTACIÓN (feedback)
            $sql_feedback = "SELECT 
                                fb.id,
                                fb.name,
                                fb.course,
                                fb.timeclose as duedate,
                                c.fullname AS course_name,
                                cm.id as cmid,
                                'Retroalimentación' as activity_type,
                                '📢' as emoji,
                                fc.id as completed_id
                            FROM {feedback} fb
                            JOIN {course} c ON c.id = fb.course
                            JOIN {course_modules} cm ON cm.instance = fb.id 
                                AND cm.module = (SELECT id FROM {modules} WHERE name = 'feedback')
                            JOIN {enrol} e ON e.courseid = c.id
                            JOIN {user_enrolments} ue ON ue.enrolid = e.id
                            LEFT JOIN {feedback_completed} fc ON fc.feedback = fb.id 
                                AND fc.userid = ?
                            WHERE ue.userid = ?
                            AND cm.visible = 1
                            AND fc.id IS NULL
                            AND (fb.timeclose = 0 OR fb.timeclose > ?)";
            
            $feedbacks = $this->db->get_records_sql($sql_feedback, [$this->userid, $this->userid, time()]);
            
            foreach ($feedbacks as $feedback) {
                $activities[] = [
                    'name' => $feedback->name,
                    'course' => $feedback->course_name,
                    'type' => $feedback->activity_type,
                    'emoji' => $feedback->emoji,
                    'cmid' => $feedback->cmid,
                    'module' => 'feedback',
                    'duedate' => $feedback->duedate,
                    'status' => 'Pendiente'
                ];
            }
            
            // 5. LECCIONES (lesson)
            $sql_lesson = "SELECT 
                            l.id,
                            l.name,
                            l.course,
                            l.deadline as duedate,
                            c.fullname AS course_name,
                            cm.id as cmid,
                            'Lección' as activity_type,
                            '📖' as emoji,
                            lg.id as grade_id
                        FROM {lesson} l
                        JOIN {course} c ON c.id = l.course
                        JOIN {course_modules} cm ON cm.instance = l.id 
                            AND cm.module = (SELECT id FROM {modules} WHERE name = 'lesson')
                        JOIN {enrol} e ON e.courseid = c.id
                        JOIN {user_enrolments} ue ON ue.enrolid = e.id
                        LEFT JOIN {lesson_grades} lg ON lg.lessonid = l.id 
                            AND lg.userid = ?
                        WHERE ue.userid = ?
                        AND cm.visible = 1
                        AND lg.id IS NULL
                        AND (l.deadline = 0 OR l.deadline > ?)";
            
            $lessons = $this->db->get_records_sql($sql_lesson, [$this->userid, $this->userid, time()]);
            
            foreach ($lessons as $lesson) {
                $activities[] = [
                    'name' => $lesson->name,
                    'course' => $lesson->course_name,
                    'type' => $lesson->activity_type,
                    'emoji' => $lesson->emoji,
                    'cmid' => $lesson->cmid,
                    'module' => 'lesson',
                    'duedate' => $lesson->duedate,
                    'status' => 'Pendiente'
                ];
            }
            
            // 6. TALLERES (workshop)
            $sql_workshop = "SELECT 
                                w.id,
                                w.name,
                                w.course,
                                w.submissionend as duedate,
                                c.fullname AS course_name,
                                cm.id as cmid,
                                'Taller' as activity_type,
                                '🔧' as emoji,
                                ws.id as submission_id
                            FROM {workshop} w
                            JOIN {course} c ON c.id = w.course
                            JOIN {course_modules} cm ON cm.instance = w.id 
                                AND cm.module = (SELECT id FROM {modules} WHERE name = 'workshop')
                            JOIN {enrol} e ON e.courseid = c.id
                            JOIN {user_enrolments} ue ON ue.enrolid = e.id
                            LEFT JOIN {workshop_submissions} ws ON ws.workshopid = w.id 
                                AND ws.authorid = ?
                            WHERE ue.userid = ?
                            AND cm.visible = 1
                            AND ws.id IS NULL
                            AND (w.submissionend = 0 OR w.submissionend > ?)";
            
            $workshops = $this->db->get_records_sql($sql_workshop, [$this->userid, $this->userid, time()]);
            
            foreach ($workshops as $workshop) {
                $activities[] = [
                    'name' => $workshop->name,
                    'course' => $workshop->course_name,
                    'type' => $workshop->activity_type,
                    'emoji' => $workshop->emoji,
                    'cmid' => $workshop->cmid,
                    'module' => 'workshop',
                    'duedate' => $workshop->duedate,
                    'status' => 'Pendiente'
                ];
            }
            
            return $activities;
            
        } catch (Exception $e) {
            error_log('Error getting all activities: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Mostrar resumen completo de actividades pendientes
     */
    private function get_pending_summary() {
        global $CFG;
        
        $activities = $this->get_all_pending_activities();
        
        if (empty($activities)) {
            $encouragement = $this->get_random_response('encouragement');
            return [
                'type' => 'success',
                'content' => "🐓 ¡EXCELENTE! 🎉\n\n" .
                        "**No tienes actividades pendientes.**\n\n" .
                        "Estás completamente al día con todas tus tareas, cuestionarios, foros y demás actividades.\n\n" .
                        "{$encouragement} ¡Sigue así! 💪✨",
                'count' => 0
            ];
        }
        
        // Agrupar por tipo
        $by_type = [];
        foreach ($activities as $activity) {
            $by_type[$activity['type']][] = $activity;
        }
        
        // Ordenar por prioridad de fecha
        usort($activities, function($a, $b) {
            if ($a['duedate'] == 0 && $b['duedate'] == 0) return 0;
            if ($a['duedate'] == 0) return 1;
            if ($b['duedate'] == 0) return -1;
            return $a['duedate'] - $b['duedate'];
        });
        
        $content = "🐓 **RESUMEN COMPLETO DE ACTIVIDADES PENDIENTES**\n\n";
        $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        // Resumen por tipo
        $content .= "📊 **RESUMEN POR TIPO:**\n\n";
        foreach ($by_type as $type => $items) {
            $emoji = $items[0]['emoji'];
            $count = count($items);
            $content .= "{$emoji} **{$type}**: {$count}\n";
        }
        
        $content .= "\n━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        // DETALLE POR TIPO: Mostrar directo si ≤3, expandible si >3
        foreach ($by_type as $type => $items) {
            $emoji = $items[0]['emoji'];
            $total_items = count($items);
            $short_limit = 3;

            $content .= "{$emoji} **{$type}** ({$total_items} pendientes)\n\n";

            // Siempre mostrar los primeros 3 (o menos) directamente
            $short_items = array_slice($items, 0, $short_limit);
            foreach ($short_items as $activity) {
                $url = $CFG->wwwroot . '/mod/' . $activity['module'] . '/view.php?id=' . $activity['cmid'];

                $content .= "• **{$activity['name']}**\n";
                $content .= "  📚 {$activity['course']}\n";
                $content .= "  📌 Estado: {$activity['status']}\n";

                if ($activity['duedate'] > 0) {
                    $due_date = date('d/m/Y H:i', $activity['duedate']);
                    $time_left = $this->calculate_time_left($activity['duedate']);
                    $content .= "  📅 Vence: {$due_date}\n";
                    $content .= "  ⏰ {$time_left}\n";
                }

                $content .= "  🔗 [Ver actividad]({$url})\n\n";
            }

            // Solo si hay MÁS de 3 → agregar expandible con el resto
            if ($total_items > $short_limit) {
                $remaining = $total_items - $short_limit;

                $content .= "<details>\n";
                $content .= "<summary>Ver los {$remaining} pendientes restantes ↓</summary>\n\n";

                $remaining_items = array_slice($items, $short_limit);
                foreach ($remaining_items as $activity) {
                    $url = $CFG->wwwroot . '/mod/' . $activity['module'] . '/view.php?id=' . $activity['cmid'];

                    $content .= "• **{$activity['name']}**\n";
                    $content .= "  📚 {$activity['course']}\n";
                    $content .= "  📌 Estado: {$activity['status']}\n";

                    if ($activity['duedate'] > 0) {
                        $due_date = date('d/m/Y H:i', $activity['duedate']);
                        $content .= "  📅 Vence: {$due_date}\n";
                    }

                    $content .= "  🔗 [Ver actividad]({$url})\n\n";
                }

                $content .= "</details>\n\n";
            }

            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
        }
        
        // Recomendaciones (sin cambios)
        $content .= "💡 **RECOMENDACIONES:**\n\n";
        
        $urgent_count = 0;
        $three_days = time() + (3 * 24 * 60 * 60);
        foreach ($activities as $activity) {
            if ($activity['duedate'] > 0 && $activity['duedate'] < $three_days) {
                $urgent_count++;
            }
        }
        
        if ($urgent_count > 0) {
            $content .= "⚡ Tienes **{$urgent_count} actividades urgentes** (vencen en 3 días o menos)\n";
            $content .= "🎯 Te recomiendo priorizar estas actividades primero\n\n";
        }
        
        $content .= "📝 Organiza tu tiempo y planifica tus entregas\n";
        $content .= "💪 ¡Tú puedes completar todo! 🐓✨";
        
        return [
            'type' => 'pending_summary',
            'content' => $content,
            'count' => count($activities)
        ];
    }

    private function get_grades_data() {
        try {
            $sql = "SELECT 
                        gi.itemname,
                        gi.grademax,
                        gg.finalgrade,
                        c.fullname as course_name
                    FROM {grade_grades} gg
                    JOIN {grade_items} gi ON gi.id = gg.itemid
                    JOIN {course} c ON c.id = gi.courseid
                    WHERE gg.userid = ? 
                    AND gi.itemtype IN ('mod', 'manual')
                    AND gg.finalgrade IS NOT NULL
                    AND gi.hidden = 0
                    ORDER BY gg.timemodified DESC
                    LIMIT 20";
            
            return $this->db->get_records_sql($sql, [$this->userid]) ?: [];
        } catch (Exception $e) {
            error_log('Error getting grades data: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener calificaciones con un valor específico
     */
    private function get_grades_by_value($target_grade) {
        global $CFG;
        
        try {
            $sql = "SELECT 
                        gi.id as grade_id,
                        gi.itemname,
                        gi.itemmodule,
                        gi.grademax,
                        gg.finalgrade,
                        gg.timemodified,
                        c.fullname as course_name,
                        cm.id as cmid
                    FROM {grade_grades} gg
                    JOIN {grade_items} gi ON gi.id = gg.itemid
                    JOIN {course} c ON c.id = gi.courseid
                    LEFT JOIN {course_modules} cm ON (
                        cm.course = gi.courseid 
                        AND cm.instance = gi.iteminstance 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = gi.itemmodule)
                    )
                    WHERE gg.userid = ? 
                    AND gi.itemtype != 'course'
                    AND gg.finalgrade IS NOT NULL
                    AND gi.hidden = 0
                    AND gg.finalgrade > 0
                    ORDER BY gg.timemodified DESC";
            
            $all_grades = $this->db->get_records_sql($sql, [$this->userid]);
            
            if (empty($all_grades)) {
                return [
                    'type' => 'info',
                    'content' => "🐓 Aún no tienes calificaciones registradas en el sistema.",
                    'count' => 0
                ];
            }
            
            // Filtrar por la nota específica (con tolerancia de ±0.4)
            $matching_grades = [];
            foreach ($all_grades as $grade) {
                $normalized = $this->normalize_grade($grade->finalgrade, $grade->grademax);
                
                // Permitir coincidencias cercanas
                if (abs($normalized - $target_grade) <= 0.4) {
                    $matching_grades[] = $grade;
                }
            }
            
            if (empty($matching_grades)) {
                $content = sprintf("🐓 No encontré calificaciones cercanas a **%.1f/10**.\n\n", $target_grade);
                $content .= "💡 **Tip**: Pregúntame:\n";
                $content .= "• \"Mis calificaciones\" - Ver todas tus notas\n";
                $content .= "• \"Mi mejor nota\" - Ver tu calificación más alta\n";
                $content .= "• \"Promedio general\" - Ver tu promedio\n";
                
                return [
                    'type' => 'info',
                    'content' => $content,
                    'count' => 0
                ];
            }
            
            $emoji = $this->get_grade_emoji($target_grade);
            $count = count($matching_grades);
            
            $content = sprintf("🐓 **Calificaciones Cercanas a %.1f/10**\n\n", $target_grade);
            $content .= sprintf("Encontradas: **%d %s**\n\n", 
                $count,
                $count == 1 ? 'calificación' : 'calificaciones'
            );
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            // Agrupar por curso
            $by_course = [];
            foreach ($matching_grades as $grade) {
                $by_course[$grade->course_name][] = $grade;
            }
            
            foreach ($by_course as $course_name => $course_grades) {
                $content .= sprintf("📚 **%s** (%d)\n", $course_name, count($course_grades));
                
                foreach ($course_grades as $grade) {
                    $normalized = $this->normalize_grade($grade->finalgrade, $grade->grademax);
                    $date = date('d/m/Y', $grade->timemodified);
                    $type = $this->get_activity_type_name($grade->itemmodule);
                    
                    // Mostrar la nota real y la escala original
                    $content .= sprintf("  %s **%.2f/10** (%.1f/%.0f)\n", 
                        $emoji, 
                        $normalized,
                        $grade->finalgrade,
                        $grade->grademax
                    );
                    $content .= sprintf("    📝 %s\n", $grade->itemname);
                    $content .= sprintf("    📌 %s\n", $type);
                    $content .= sprintf("    📅 %s\n", $date);
                    
                    if ($grade->cmid && $grade->itemmodule) {
                        $url = $CFG->wwwroot . '/mod/' . $grade->itemmodule . '/view.php?id=' . $grade->cmid;
                        $content .= sprintf("    🔗 [Ver actividad](%s)\n", $url);
                    }
                    $content .= "\n";
                }
            }
            
            // Mensaje contextual
            if ($target_grade >= 9) {
                $content .= "🏆 **¡EXCELENTE!** Estas son tus mejores calificaciones. ¡Mantén ese nivel! 💪\n";
            } elseif ($target_grade >= 7) {
                $content .= "✅ **¡MUY BIEN!** Buen desempeño en estas actividades. 🚀\n";
            } else {
                $content .= "📚 Recuerda que siempre puedes mejorar. ¡Sigue esforzándote! 💪\n";
            }
            
            return [
                'type' => 'grades_filter',
                'content' => $content,
                'count' => $count
            ];
            
        } catch (Exception $e) {
            error_log('Error getting grades by value: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al buscar calificaciones. Por favor, inténtalo de nuevo.',
                'count' => 0
            ];
        }
    }
    
    private function get_assignments($date_context = null) {
        global $CFG;
        
        $assignments = $this->get_assignments_data();
        
        // Aplicar filtros de fecha si existen
        if ($date_context && !empty($assignments)) {
            $assignments = $this->filter_by_date($assignments, $date_context);
        }
        
        if (empty($assignments)) {
            $context_text = $this->get_context_text($date_context);
            $encouragement = $this->get_random_response('encouragement');
            return [
                'type' => 'success',
                'content' => "🐓 ¡Genial! No tienes tareas pendientes{$context_text}. {$encouragement} 🎉",
                'count' => 0
            ];
        }
        
        // Separar por estado
        $pending = [];        // Sin enviar
        $submitted = [];      // Enviadas esperando calificación
        
        foreach ($assignments as $assignment) {
            if ($assignment->submission_status === 'submitted' && $assignment->finalgrade === null) {
                $submitted[] = $assignment;
            } else {
                $pending[] = $assignment;
            }
        }
        
        $context_text = $this->get_context_text($date_context);
        $content = "";
        
        // Mostrar pendientes de entrega
        if (!empty($pending)) {
            $content .= "🐓 **Chillo AI - Tareas Pendientes{$context_text}** (" . count($pending) . "):\n\n";
            
            // Agrupar por prioridad
            $grouped = [];
            foreach ($pending as $assignment) {
                $grouped[$assignment->priority][] = $assignment;
            }
            
            $priority_order = ['overdue', 'critical', 'high', 'normal'];
            $priority_icons = [
                'overdue' => '💀',
                'critical' => '🔥',
                'high' => '⚡',
                'normal' => '📋'
            ];
            $priority_names = [
                'overdue' => 'VENCIDAS',
                'critical' => 'CRÍTICAS (24h)',
                'high' => 'URGENTES (3 días)',
                'normal' => 'NORMALES'
            ];
            
            foreach ($priority_order as $priority) {
                if (isset($grouped[$priority])) {
                    $icon = $priority_icons[$priority];
                    $name = $priority_names[$priority];
                    $content .= "\n{$icon} **{$name}** (" . count($grouped[$priority]) . "):\n";
                    
                    foreach ($grouped[$priority] as $assignment) {
                        $due_date = date('d/m/Y H:i', $assignment->duedate);
                        $time_left = $this->calculate_time_left($assignment->duedate);
                        
                        // URL CORREGIDA usando cmid
                        $url = $CFG->wwwroot . '/mod/assign/view.php?id=' . $assignment->cmid;
                        
                        $content .= "• **{$assignment->name}**\n";
                        $content .= "  📚 Curso: {$assignment->course_name}\n";
                        $content .= "  📅 Vence: {$due_date}\n";
                        $content .= "  ⏰ {$time_left}\n";
                        $content .= "  🔗 [Ir a la tarea]({$url})\n\n";
                    }
                }
            }
        }
        
        // Mostrar entregadas esperando calificación
        if (!empty($submitted)) {
            if (!empty($pending)) {
                $content .= "\n━━━━━━━━━━━━━━━━━━━━━━\n\n";
            }
            
            $content .= "✅ **ENTREGADAS - ESPERANDO CALIFICACIÓN** (" . count($submitted) . "):\n\n";
            
            foreach ($submitted as $assignment) {
                $url = $CFG->wwwroot . '/mod/assign/view.php?id=' . $assignment->cmid;
                $submission_date = date('d/m/Y H:i', $assignment->submission_time);
                
                $content .= "• **{$assignment->name}**\n";
                $content .= "  📚 Curso: {$assignment->course_name}\n";
                $content .= "  📤 Entregado: {$submission_date}\n";
                $content .= "  ⏳ Estado: Esperando revisión del profesor\n";
                $content .= "  🔗 [Ver detalle de entrega]({$url})\n\n";
            }
        }
        
        // Mensaje motivacional
        if (!empty($pending)) {
            $encouragement = $this->get_random_response('encouragement');
            $content .= "\n💪 {$encouragement} ¡Organiza tu tiempo y todo saldrá perfecto! 🐓";
        } else {
            $content .= "\n🎉 ¡Excelente! Todas tus tareas están entregadas. Solo espera la calificación. 🐓";
        }
        
        return [
            'type' => 'assignments',
            'content' => $content,
            'count' => count($pending)
        ];
    }
    
    private function get_quizzes($date_context = null) {
        global $CFG;
        
        try {
            // Obtener quizzes que NO estén completados (sin intento con calificación)
            $sql = "SELECT q.id, q.course, q.name, q.intro, q.timeclose, 
                        c.fullname AS course_name,
                        cm.id as cmid,
                        qa.id as attempt_id,
                        qa.state,
                        gg.finalgrade
                    FROM {quiz} q
                    JOIN {course} c ON c.id = q.course
                    JOIN {course_modules} cm ON cm.instance = q.id 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = 'quiz')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    LEFT JOIN {quiz_attempts} qa ON qa.quiz = q.id 
                        AND qa.userid = ?
                        AND qa.state = 'finished'
                    LEFT JOIN {grade_items} gi ON gi.iteminstance = q.id 
                        AND gi.itemmodule = 'quiz'
                        AND gi.courseid = c.id
                    LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id 
                        AND gg.userid = ?
                    WHERE ue.userid = ? 
                    AND cm.visible = 1
                    AND c.visible = 1
                    AND (q.timeclose = 0 OR q.timeclose > ?)
                    AND gg.finalgrade IS NULL
                    ORDER BY q.timeclose ASC";
            
            $quizzes = $this->db->get_records_sql($sql, [
                $this->userid,
                $this->userid,
                $this->userid,
                time()
            ]) ?: [];
            
            if ($date_context && !empty($quizzes)) {
                $quizzes = $this->filter_by_date($quizzes, $date_context, 'timeclose');
            }
            
            if (empty($quizzes)) {
                $context_text = $this->get_context_text($date_context);
                return [
                    'type' => 'success',
                    'content' => "🐓 ¡Perfecto! No tienes cuestionarios pendientes{$context_text}. Todas las pruebas están completadas. 😊",
                    'count' => 0
                ];
            }
            
            $context_text = $this->get_context_text($date_context);
            $content = "🐓 **Chillo AI - Cuestionarios Disponibles{$context_text}** (" . count($quizzes) . "):\n\n";
            
            foreach ($quizzes as $quiz) {
                $url = $CFG->wwwroot . '/mod/quiz/view.php?id=' . $quiz->cmid;
                
                $content .= "• 🧠 **{$quiz->name}**\n";
                $content .= "  📚 Curso: {$quiz->course_name}\n";
                
                if ($quiz->timeclose > 0) {
                    $close_date = date('d/m/Y H:i', $quiz->timeclose);
                    $time_left = $this->calculate_time_left($quiz->timeclose);
                    $content .= "  📅 Cierra: {$close_date}\n";
                    $content .= "  ⏰ {$time_left}\n";
                } else {
                    $content .= "  📅 Sin fecha límite\n";
                }
                
                $content .= "  🔗 [Hacer quiz]({$url})\n\n";
            }
            
            return [
                'type' => 'quizzes',
                'content' => $content,
                'count' => count($quizzes)
            ];
            
        } catch (Exception $e) {
            error_log('Error getting quizzes: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al obtener cuestionarios. Por favor, inténtalo de nuevo.',
                'count' => 0
            ];
        }
    }
    
    private function get_forums($date_context = null) {
        global $CFG;
        
        try {
            // Obtener todos los foros del usuario
            $sql = "SELECT f.id, f.name, f.course, c.fullname AS course_name,
                        cm.id as cmid,
                        COUNT(DISTINCT fd.id) as total_discussions,
                        COUNT(DISTINCT CASE WHEN fp.userid = ? THEN fp.id END) as user_posts
                    FROM {forum} f
                    JOIN {course} c ON c.id = f.course
                    JOIN {course_modules} cm ON cm.instance = f.id 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = 'forum')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    LEFT JOIN {forum_discussions} fd ON fd.forum = f.id
                    LEFT JOIN {forum_posts} fp ON fp.discussion = fd.id
                    WHERE ue.userid = ?
                    AND cm.visible = 1
                    AND c.visible = 1
                    GROUP BY f.id, f.name, f.course, c.fullname, cm.id
                    HAVING COUNT(DISTINCT fd.id) > COUNT(DISTINCT CASE WHEN fp.userid = ? THEN fp.id END)
                    ORDER BY c.fullname, f.name";
            
            $forums = $this->db->get_records_sql($sql, [$this->userid, $this->userid, $this->userid]) ?: [];
            
            if (empty($forums)) {
                $context_text = $this->get_context_text($date_context);
                return [
                    'type' => 'success',
                    'content' => "🐓 ¡Excelente! No tienes foros pendientes{$context_text}. Todos los foros están respondidos. 🎉",
                    'count' => 0
                ];
            }
            
            $context_text = $this->get_context_text($date_context);
            $content = "🐓 **Chillo AI - Actividad en Foros{$context_text}** (" . count($forums) . "):\n\n";
            
            foreach ($forums as $forum) {
                $url = $CFG->wwwroot . '/mod/forum/view.php?id=' . $forum->cmid;
                $pending = $forum->total_discussions - $forum->user_posts;
                
                $content .= "• 💬 **{$forum->name}**\n";
                $content .= "  📚 Curso: {$forum->course_name}\n";
                $content .= "  📊 Discusiones pendientes: {$pending}\n";
                $content .= "  🔗 [Ver foro]({$url})\n\n";
            }
            
            return [
                'type' => 'forums',
                'content' => $content,
                'count' => count($forums)
            ];
            
        } catch (Exception $e) {
            error_log('Error getting forums: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al obtener foros. Por favor, inténtalo de nuevo.',
                'count' => 0
            ];
        }
    }
    
    private function get_feedback($date_context = null) {
        global $CFG;
        
        try {
            $sql = "SELECT 
                        fb.id,
                        fb.name,
                        fb.course,
                        fb.timeclose as duedate,
                        c.fullname AS course_name,
                        cm.id as cmid,
                        fc.id as completed_id
                    FROM {feedback} fb
                    JOIN {course} c ON c.id = fb.course
                    JOIN {course_modules} cm ON cm.instance = fb.id 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = 'feedback')
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    LEFT JOIN {feedback_completed} fc ON fc.feedback = fb.id 
                        AND fc.userid = ?
                    WHERE ue.userid = ?
                    AND cm.visible = 1
                    AND fc.id IS NULL
                    AND (fb.timeclose = 0 OR fb.timeclose > ?)
                    ORDER BY fb.timeclose ASC";
            
            $feedbacks = $this->db->get_records_sql($sql, [$this->userid, $this->userid, time()]) ?: [];
            
            if (empty($feedbacks)) {
                return [
                    'type' => 'success',
                    'content' => "🐓 ¡Perfecto! No tienes retroalimentaciones pendientes. 😊",
                    'count' => 0
                ];
            }
            
            $content = "🐓 **Chillo AI - Retroalimentaciones Pendientes** (" . count($feedbacks) . "):\n\n";
            
            foreach ($feedbacks as $feedback) {
                $url = $CFG->wwwroot . '/mod/feedback/view.php?id=' . $feedback->cmid;
                
                $content .= "• 📢 **{$feedback->name}**\n";
                $content .= "  📚 Curso: {$feedback->course_name}\n";
                
                if ($feedback->duedate > 0) {
                    $close_date = date('d/m/Y H:i', $feedback->duedate);
                    $time_left = $this->calculate_time_left($feedback->duedate);
                    $content .= "  📅 Cierra: {$close_date}\n";
                    $content .= "  ⏰ {$time_left}\n";
                } else {
                    $content .= "  📅 Sin fecha límite\n";
                }
                
                $content .= "  🔗 [Completar retroalimentación]({$url})\n\n";
            }
            
            return [
                'type' => 'feedback',
                'content' => $content,
                'count' => count($feedbacks)
            ];
            
        } catch (Exception $e) {
            error_log('Error getting feedback: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al obtener retroalimentaciones.',
                'count' => 0
            ];
        }
    }

    private function get_resources($date_context = null) {
        global $CFG;
        
        try {
            // Obtener TODOS los tipos de recursos
            $all_resources = [];
            
            // 1. ARCHIVOS (resource - PDFs, documentos, etc)
            $sql_resources = "SELECT 
                                r.id,
                                r.name,
                                r.course,
                                c.fullname AS course_name,
                                'Archivo' as type,
                                '📄' as emoji,
                                r.timemodified,
                                cm.id as cmid,
                                cm.completion,
                                cmc.completionstate
                            FROM {resource} r
                            JOIN {course} c ON c.id = r.course
                            JOIN {course_modules} cm ON cm.instance = r.id 
                                AND cm.module = (SELECT id FROM {modules} WHERE name = 'resource')
                            JOIN {enrol} e ON e.courseid = c.id
                            JOIN {user_enrolments} ue ON ue.enrolid = e.id
                            LEFT JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = cm.id 
                                AND cmc.userid = ?
                            WHERE ue.userid = ?
                            AND cm.visible = 1
                            AND c.visible = 1";
            
            $resources = $this->db->get_records_sql($sql_resources, [$this->userid, $this->userid]) ?: [];
            $all_resources = array_merge($all_resources, array_values($resources));
            
            // 2. URLs (enlaces externos, videos de YouTube, etc)
            $sql_urls = "SELECT 
                            u.id,
                            u.name,
                            u.course,
                            c.fullname AS course_name,
                            'URL/Video' as type,
                            '🔗' as emoji,
                            u.timemodified,
                            cm.id as cmid,
                            cm.completion,
                            cmc.completionstate
                        FROM {url} u
                        JOIN {course} c ON c.id = u.course
                        JOIN {course_modules} cm ON cm.instance = u.id 
                            AND cm.module = (SELECT id FROM {modules} WHERE name = 'url')
                        JOIN {enrol} e ON e.courseid = c.id
                        JOIN {user_enrolments} ue ON ue.enrolid = e.id
                        LEFT JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = cm.id 
                            AND cmc.userid = ?
                        WHERE ue.userid = ?
                        AND cm.visible = 1
                        AND c.visible = 1";
            
            $urls = $this->db->get_records_sql($sql_urls, [$this->userid, $this->userid]) ?: [];
            $all_resources = array_merge($all_resources, array_values($urls));
            
            // 3. CARPETAS (folders)
            $sql_folders = "SELECT 
                                f.id,
                                f.name,
                                f.course,
                                c.fullname AS course_name,
                                'Carpeta' as type,
                                '📁' as emoji,
                                f.timemodified,
                                cm.id as cmid,
                                cm.completion,
                                cmc.completionstate
                            FROM {folder} f
                            JOIN {course} c ON c.id = f.course
                            JOIN {course_modules} cm ON cm.instance = f.id 
                                AND cm.module = (SELECT id FROM {modules} WHERE name = 'folder')
                            JOIN {enrol} e ON e.courseid = c.id
                            JOIN {user_enrolments} ue ON ue.enrolid = e.id
                            LEFT JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = cm.id 
                                AND cmc.userid = ?
                            WHERE ue.userid = ?
                            AND cm.visible = 1
                            AND c.visible = 1";
            
            $folders = $this->db->get_records_sql($sql_folders, [$this->userid, $this->userid]) ?: [];
            $all_resources = array_merge($all_resources, array_values($folders));
            
            // 4. PÁGINAS (page - contenido HTML)
            $sql_pages = "SELECT 
                            p.id,
                            p.name,
                            p.course,
                            c.fullname AS course_name,
                            'Página' as type,
                            '📃' as emoji,
                            p.timemodified,
                            cm.id as cmid,
                            cm.completion,
                            cmc.completionstate
                        FROM {page} p
                        JOIN {course} c ON c.id = p.course
                        JOIN {course_modules} cm ON cm.instance = p.id 
                            AND cm.module = (SELECT id FROM {modules} WHERE name = 'page')
                        JOIN {enrol} e ON e.courseid = c.id
                        JOIN {user_enrolments} ue ON ue.enrolid = e.id
                        LEFT JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = cm.id 
                            AND cmc.userid = ?
                        WHERE ue.userid = ?
                        AND cm.visible = 1
                        AND c.visible = 1";
            
            $pages = $this->db->get_records_sql($sql_pages, [$this->userid, $this->userid]) ?: [];
            $all_resources = array_merge($all_resources, array_values($pages));
            
            // 5. LIBROS (book)
            $sql_books = "SELECT 
                            b.id,
                            b.name,
                            b.course,
                            c.fullname AS course_name,
                            'Libro' as type,
                            '📖' as emoji,
                            b.timemodified,
                            cm.id as cmid,
                            cm.completion,
                            cmc.completionstate
                        FROM {book} b
                        JOIN {course} c ON c.id = b.course
                        JOIN {course_modules} cm ON cm.instance = b.id 
                            AND cm.module = (SELECT id FROM {modules} WHERE name = 'book')
                        JOIN {enrol} e ON e.courseid = c.id
                        JOIN {user_enrolments} ue ON ue.enrolid = e.id
                        LEFT JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = cm.id 
                            AND cmc.userid = ?
                        WHERE ue.userid = ?
                        AND cm.visible = 1
                        AND c.visible = 1";
            
            $books = $this->db->get_records_sql($sql_books, [$this->userid, $this->userid]) ?: [];
            $all_resources = array_merge($all_resources, array_values($books));
            
            if (empty($all_resources)) {
                return [
                    'type' => 'success',
                    'content' => '🐓 No hay recursos disponibles en tus cursos actualmente. 📚',
                    'count' => 0
                ];
            }
            
            // Ordenar por fecha de modificación (más recientes primero)
            usort($all_resources, function($a, $b) {
                return $b->timemodified - $a->timemodified;
            });
            
            // Separar en PENDIENTES y COMPLETADOS
            $pending = [];
            $completed = [];
            
            foreach ($all_resources as $resource) {
                // completionstate: 0 o null = incompleto, 1+ = completo
                // completion: 0 = sin seguimiento, 1 = con seguimiento manual, 2 = automático
                
                if ($resource->completion > 0) {
                    // Si tiene seguimiento de finalización
                    if ($resource->completionstate > 0) {
                        $completed[] = $resource;
                    } else {
                        $pending[] = $resource;
                    }
                } else {
                    // Si no tiene seguimiento, considerarlo como pendiente
                    $pending[] = $resource;
                }
            }
            
            // MOSTRAR SOLO PENDIENTES
            if (empty($pending)) {
                return [
                    'type' => 'success',
                    'content' => "🐓 ¡Excelente! No tienes recursos pendientes por revisar. ✅\n\n" .
                            "Todos los recursos con seguimiento han sido marcados como completados.",
                    'count' => 0
                ];
            }
            
            $content = "🐓 **Chillo AI - Recursos Pendientes** (" . count($pending) . "):\n\n";
            
            // Agrupar por curso
            $by_course = [];
            foreach ($pending as $resource) {
                $by_course[$resource->course_name][] = $resource;
            }
            
            foreach ($by_course as $course_name => $course_resources) {
                $content .= "📚 **{$course_name}** (" . count($course_resources) . "):\n";
                
                foreach (array_slice($course_resources, 0, 10) as $resource) {
                    $modified_date = date('d/m/Y', $resource->timemodified);
                    
                    // Determinar módulo para la URL
                    $module = '';
                    switch ($resource->type) {
                        case 'Archivo':
                            $module = 'resource';
                            break;
                        case 'URL/Video':
                            $module = 'url';
                            break;
                        case 'Carpeta':
                            $module = 'folder';
                            break;
                        case 'Página':
                            $module = 'page';
                            break;
                        case 'Libro':
                            $module = 'book';
                            break;
                    }
                    
                    $url = $CFG->wwwroot . '/mod/' . $module . '/view.php?id=' . $resource->cmid;
                    
                    $content .= "  {$resource->emoji} **{$resource->name}**\n";
                    $content .= "    📌 Tipo: {$resource->type}\n";
                    $content .= "    📅 Agregado: {$modified_date}\n";
                    
                    // Indicar si tiene seguimiento de finalización
                    if ($resource->completion > 0) {
                        $content .= "    ✅ Marca el visto después de revisar\n";
                    } else {
                        $content .= "    ℹ️ Sin seguimiento de finalización\n";
                    }
                    
                    $content .= "    🔗 [Ver recurso]({$url})\n\n";
                }
                
                if (count($course_resources) > 10) {
                    $remaining = count($course_resources) - 10;
                    $content .= "  _... y {$remaining} recursos más_\n\n";
                }
            }
            
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            $content .= "💡 **¿Cómo marcar como completado?**\n";
            $content .= "1. Haz clic en \"Ver recurso\"\n";
            $content .= "2. Revisa el contenido\n";
            $content .= "3. Marca la casilla ✓ en la página del recurso\n";
            $content .= "4. El recurso desaparecerá de esta lista\n\n";
            $content .= "📚 ¡Mantén tu progreso actualizado! 🐓";
            
            return [
                'type' => 'resources',
                'content' => $content,
                'count' => count($pending)
            ];
            
        } catch (Exception $e) {
            error_log('Error getting resources: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al obtener recursos. Por favor, inténtalo de nuevo.',
                'count' => 0
            ];
        }
    }
    
    private function get_courses() {
        global $CFG;
        
        // Redundancia: Invalidamos cachés específicos justo antes de consultar, para máxima seguridad en instituciones
        \core_cache\helper::purge_by_event('changesincourse');
        \core_cache\helper::purge_by_event('changesincourseenrolments');
        
        try {
            $sql = "SELECT c.id, c.fullname, c.shortname, ue.timestart,
                        COUNT(DISTINCT a.id) as assignment_count,
                        COUNT(DISTINCT q.id) as quiz_count
                    FROM {course} c
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    LEFT JOIN {assign} a ON a.course = c.id AND a.duedate > ?
                    LEFT JOIN {quiz} q ON q.course = c.id AND (q.timeclose = 0 OR q.timeclose > ?)
                    WHERE ue.userid = ? AND c.visible = 1 AND c.id > 1
                    GROUP BY c.id, c.fullname, c.shortname, ue.timestart
                    ORDER BY ue.timestart DESC";
            
            $courses = $this->db->get_records_sql($sql, [time(), time(), $this->userid]);
            
            if (empty($courses)) {
                return [
                    'type' => 'info',
                    'content' => '🐓 No tienes cursos registrados actualmente.',
                    'count' => 0
                ];
            }
            
            $content = '🐓 **Chillo AI - Mis Cursos** (' . count($courses) . '):\n\n';
            
            foreach ($courses as $course) {
                $enrollment_date = date('d/m/Y', $course->timestart);
                $url = $CFG->wwwroot . '/course/view.php?id=' . $course->id;
                
                $content .= "• 🎓 **{$course->fullname}**\n";
                $content .= "  📝 Código: {$course->shortname}\n";
                $content .= "  📅 Inscrito: {$enrollment_date}\n";
                $content .= "  📋 Tareas: {$course->assignment_count} | 🧠 Quizzes: {$course->quiz_count}\n";
                $content .= "  🔗 [Ver curso]({$url})\n\n";
            }
            
            return [
                'type' => 'courses',
                'content' => $content,
                'count' => count($courses)
            ];
            
        } catch (Exception $e) {
            error_log('Error getting courses: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al obtener cursos. Por favor, inténtalo de nuevo.',
                'count' => 0
            ];
        }
    }
    
    private function force_refresh_courses() {
        // Fuerza invalidación extra para usuarios
        \core_cache\helper::purge_by_event('changesincourse');
        \core_cache\helper::purge_by_event('changesincourseenrolments');
        
        // Luego devuelve los cursos frescos
        return $this->get_courses();
    }

    private function get_urgent() {
        global $CFG;
        
        $urgent_items = $this->get_urgent_data();
        
        if (empty($urgent_items)) {
            $encouragement = $this->get_random_response('encouragement');
            return [
                'type' => 'success',
                'content' => "🐓 ¡Excelente! No tienes actividades urgentes en los próximos 3 días. {$encouragement} 🎉",
                'count' => 0
            ];
        }
        
        $content = '🐓 **Chillo AI - ACTIVIDADES URGENTES** (' . count($urgent_items) . '):\n\n';
        $content .= "⚠️ _Próximos 3 días_\n\n";
        
        foreach ($urgent_items as $item) {
            $due_date = date('d/m/Y H:i', $item->duedate);
            $time_left = $this->calculate_time_left($item->duedate);
            $type_emoji = $item->type === 'assignment' ? '📝' : '🧠';
            
            // URL CORREGIDA usando cmid
            $module = $item->type === 'assignment' ? 'assign' : 'quiz';
            $url = $CFG->wwwroot . '/mod/' . $module . '/view.php?id=' . $item->cmid;
            
            $content .= "• {$type_emoji} **{$item->name}**\n";
            $content .= "  📚 Curso: {$item->course_name}\n";
            $content .= "  📅 Vence: {$due_date}\n";
            $content .= "  ⚡ {$time_left}\n";
            $content .= "  🔗 [Ver actividad]({$url})\n\n";
        }
        
        $content .= "💪 ¡No te preocupes! Organiza bien tu tiempo y todo saldrá perfecto. 🐓";
        
        return [
            'type' => 'urgent',
            'content' => $content,
            'count' => count($urgent_items)
        ];
    }
    
    private function get_summary() {
        try {
            // Estadísticas generales
            $sql_assignments = "SELECT 
                                COUNT(CASE WHEN a.duedate < ? THEN 1 END) as overdue,
                                COUNT(CASE WHEN a.duedate BETWEEN ? AND ? THEN 1 END) as critical,
                                COUNT(CASE WHEN a.duedate BETWEEN ? AND ? THEN 1 END) as high,
                                COUNT(CASE WHEN a.duedate > ? THEN 1 END) as normal
                            FROM {assign} a
                            JOIN {enrol} e ON e.courseid = a.course
                            JOIN {user_enrolments} ue ON ue.enrolid = e.id
                            WHERE ue.userid = ?";
            
            $now = time();
            $one_day = $now + (24 * 60 * 60);
            $three_days = $now + (3 * 24 * 60 * 60);
            
            $stats = $this->db->get_record_sql($sql_assignments, [
                $now, $now, $one_day, $one_day, $three_days, $three_days, $this->userid
            ]);
            
            $quiz_count = $this->db->count_records_sql(
                "SELECT COUNT(*) FROM {quiz} q
                 JOIN {enrol} e ON e.courseid = q.course
                 JOIN {user_enrolments} ue ON ue.enrolid = e.id
                 WHERE ue.userid = ? AND (q.timeclose = 0 OR q.timeclose > ?)",
                [$this->userid, time()]
            );
            
            $courses_count = $this->db->count_records_sql(
                "SELECT COUNT(*) FROM {course} c
                 JOIN {enrol} e ON e.courseid = c.id
                 JOIN {user_enrolments} ue ON ue.enrolid = e.id
                 WHERE ue.userid = ? AND c.visible = 1 AND c.id > 1",
                [$this->userid]
            );
            
            $total_assignments = $stats->overdue + $stats->critical + $stats->high + $stats->normal;
            
            $content = "🐓 **Chillo AI - RESUMEN GENERAL**\n\n";
            $content .= "🎓 **Cursos activos:** {$courses_count}\n\n";
            
            $content .= "📝 **Tareas** (Total: {$total_assignments}):\n";
            if ($stats->overdue > 0) {
                $content .= "  💀 Vencidas: **{$stats->overdue}**\n";
            }
            if ($stats->critical > 0) {
                $content .= "  🔥 Críticas (24h): **{$stats->critical}**\n";
            }
            if ($stats->high > 0) {
                $content .= "  ⚡ Urgentes (3 días): **{$stats->high}**\n";
            }
            if ($stats->normal > 0) {
                $content .= "  📋 Normales: **{$stats->normal}**\n";
            }
            
            $content .= "\n🧠 **Cuestionarios disponibles:** {$quiz_count}\n\n";
            
            // Recomendaciones
            if ($stats->overdue > 0) {
                $content .= "🚨 **¡ATENCIÓN!** Tienes tareas vencidas. ¡Ponte al día lo antes posible!\n\n";
            } elseif ($stats->critical > 0) {
                $content .= "⚠️ **IMPORTANTE:** Tienes tareas que vencen en las próximas 24 horas.\n\n";
            } elseif ($stats->high > 0) {
                $content .= "📌 Tienes tareas que vencen en los próximos 3 días. ¡Organízate!\n\n";
            } elseif ($total_assignments > 0) {
                $content .= "✅ ¡Buen trabajo! Tus tareas están bajo control.\n\n";
            } else {
                $encouragement = $this->get_random_response('encouragement');
                $content .= "🎉 ¡Fantástico! Estás al día con todas tus actividades. {$encouragement}\n\n";
            }
            
            $content .= "💬 **Comandos útiles:**\n";
            $content .= "• \"Tareas urgentes\"\n";
            $content .= "• \"¿Qué tengo para mañana?\"\n";
            $content .= "• \"Mis cuestionarios\"\n";
            $content .= "• \"Foros activos\"\n\n";
            
            $content .= "🐓 **¡Chillo AI siempre está aquí para ayudarte!**";
            
            return [
                'type' => 'summary',
                'content' => $content,
                'count' => $total_assignments + $quiz_count
            ];
            
        } catch (Exception $e) {
            error_log('Error getting summary: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al generar el resumen. Por favor, inténtalo de nuevo.',
                'count' => 0
            ];
        }
    }
    
    // Funciones auxiliares
    
    private function filter_by_date($items, $date_context, $date_field = 'duedate') {
        if (!$date_context || empty($items)) {
            return $items;
        }
        
        $filtered = [];
        
        foreach ($items as $item) {
            $item_date = isset($item->$date_field) ? $item->$date_field : 0;
            
            if ($date_context['relative_time']) {
                switch ($date_context['relative_time']) {
                    case 'today':
                        $start = strtotime('today');
                        $end = strtotime('tomorrow') - 1;
                        if ($item_date >= $start && $item_date <= $end) {
                            $filtered[] = $item;
                        }
                        break;
                    case 'tomorrow':
                        $start = strtotime('tomorrow');
                        $end = strtotime('+2 days') - 1;
                        if ($item_date >= $start && $item_date <= $end) {
                            $filtered[] = $item;
                        }
                        break;
                    case 'this_week':
                        $start = strtotime('monday this week');
                        $end = strtotime('sunday this week') + 86399;
                        if ($item_date >= $start && $item_date <= $end) {
                            $filtered[] = $item;
                        }
                        break;
                    case 'next_week':
                        $start = strtotime('monday next week');
                        $end = strtotime('sunday next week') + 86399;
                        if ($item_date >= $start && $item_date <= $end) {
                            $filtered[] = $item;
                        }
                        break;
                }
            }
        }
        
        return !empty($filtered) ? $filtered : $items;
    }
    
    private function get_context_text($date_context) {
        if (!$date_context) return '';
        
        if ($date_context['relative_time']) {
            switch ($date_context['relative_time']) {
                case 'today': return ' PARA HOY';
                case 'tomorrow': return ' PARA MAÑANA';
                case 'yesterday': return ' DE AYER';
                case 'this_week': return ' PARA ESTA SEMANA';
                case 'next_week': return ' PARA LA PRÓXIMA SEMANA';
            }
        }
        
        if ($date_context['specific_date'] !== null) {
            $days = ['DOMINGO', 'LUNES', 'MARTES', 'MIÉRCOLES', 'JUEVES', 'VIERNES', 'SÁBADO'];
            return ' PARA EL ' . $days[$date_context['specific_date']];
        }
        
        if ($date_context['urgency']) {
            switch ($date_context['urgency']) {
                case 'high': return ' URGENTES';
                case 'overdue': return ' VENCIDAS';
            }
        }
        
        return '';
    }
    
    private function calculate_time_left($timestamp) {
        $diff = $timestamp - time();
        
        if ($diff < 0) {
            $abs_diff = abs($diff);
            $days = floor($abs_diff / 86400);
            $hours = floor(($abs_diff % 86400) / 3600);
            
            if ($days > 0) {
                return "💀 Vencido hace {$days} días";
            } else {
                return "💀 Vencido hace {$hours} horas";
            }
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return "🔥 {$minutes} minutos";
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return "⚡ {$hours} horas";
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return "📅 {$days} días";
        } else {
            $weeks = floor($diff / 604800);
            return "📆 {$weeks} semanas";
        }
    }
    
    public function get_quick_actions() {
        return [
            '🐓 ¡Hola Chillo! ¿Cómo estás?',
            '📝 ¿Qué tareas tengo pendientes?',
            '🧠 Mis cuestionarios disponibles',
            '💬 Actividad reciente en foros',
            '⚡ ¿Hay algo urgente?',
            '📊 Dame un resumen general',
            '🎓 Mis cursos activos',
            '📈 Ver mis calificaciones'
        ];
    }
    
    public function clear_conversation() {
        $this->conversation_manager->clear_conversation();
    }
    
    // ============================================
    // SISTEMA DE CALIFICACIONES
    // ============================================
    
    /**
     * Obtener todas las calificaciones del usuario
     */
    private function get_grades() {
        global $CFG;
        
        try {
            // Consulta mejorada con información del tipo de item
            $sql = "SELECT 
                        gi.id as grade_id,
                        gi.itemname,
                        gi.itemtype,
                        gi.itemmodule,
                        gi.grademax,
                        gi.grademin,
                        gg.finalgrade,
                        gg.timemodified,
                        c.id as course_id,
                        c.fullname as course_name,
                        cm.id as cmid,
                        gi.categoryid,
                        gc.fullname as category_name
                    FROM {grade_grades} gg
                    JOIN {grade_items} gi ON gi.id = gg.itemid
                    JOIN {course} c ON c.id = gi.courseid
                    LEFT JOIN {course_modules} cm ON (
                        cm.course = gi.courseid 
                        AND cm.instance = gi.iteminstance 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = gi.itemmodule)
                    )
                    LEFT JOIN {grade_categories} gc ON gc.id = gi.categoryid
                    WHERE gg.userid = ? 
                    AND gi.itemtype != 'course'
                    AND gg.finalgrade IS NOT NULL
                    AND gi.hidden = 0
                    AND gg.finalgrade > 0
                    ORDER BY c.fullname, gi.itemmodule, gg.timemodified DESC";
            
            $grades = $this->db->get_records_sql($sql, [$this->userid]);
            
            if (empty($grades)) {
                return [
                    'type' => 'info',
                    'content' => "🐓 Aún no tienes calificaciones registradas en el sistema.\n\n" .
                               "📚 Las notas aparecerán aquí cuando tus profesores las publiquen.\n\n" .
                               "💡 **Tip**: Puedes revisar tus actividades pendientes mientras tanto.",
                    'count' => 0
                ];
            }
            
            // Organizar por curso y tipo de actividad
            $by_course = [];
            $total_sum = 0;
            $total_count = 0;
            $max_grade = 0;
            $min_grade = 10;
            
            foreach ($grades as $grade) {
                $course_name = $grade->course_name;
                $module_type = $this->get_activity_type_name($grade->itemmodule);
                
                if (!isset($by_course[$course_name])) {
                    $by_course[$course_name] = [
                        'course_id' => $grade->course_id,
                        'activities' => [],
                        'by_type' => []
                    ];
                }
                
                $normalized = $this->normalize_grade($grade->finalgrade, $grade->grademax);
                
                // Estadísticas globales
                $total_sum += $normalized;
                $total_count++;
                
                if ($normalized > $max_grade) {
                    $max_grade = $normalized;
                }
                if ($normalized < $min_grade) {
                    $min_grade = $normalized;
                }
                
                // Agrupar por tipo de actividad
                if (!isset($by_course[$course_name]['by_type'][$module_type])) {
                    $by_course[$course_name]['by_type'][$module_type] = [];
                }
                
                $by_course[$course_name]['by_type'][$module_type][] = [
                    'name' => $grade->itemname,
                    'grade' => $normalized,
                    'max' => $grade->grademax,
                    'raw' => $grade->finalgrade,
                    'date' => $grade->timemodified,
                    'cmid' => $grade->cmid,
                    'module' => $grade->itemmodule
                ];
            }
            
            $average = $total_count > 0 ? $total_sum / $total_count : 0;
            
            $content = "🐓 **Chillo AI - Sistema de Calificaciones**\n\n";
            
            // Panel de estadísticas generales
            $content .= "📊 **RESUMEN GENERAL**\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n";
            $content .= sprintf("• 📈 **Promedio Global**: %.2f/10\n", $average);
            $content .= sprintf("• 🏆 **Nota Más Alta**: %.2f/10\n", $max_grade);
            $content .= sprintf("• 📉 **Nota Más Baja**: %.2f/10\n", $min_grade);
            $content .= sprintf("• 📝 **Total de Calificaciones**: %d\n\n", $total_count);
            
            // Estado según promedio
            $status_emoji = '';
            $status_text = '';
            if ($average >= 7) {
                $status_emoji = '✅';
                $status_text = 'APROBADO';
            } elseif ($average >= 6.5) {
                $status_emoji = '⚠️';
                $status_text = 'EN RIESGO';
            } else {
                $status_emoji = '❌';
                $status_text = 'REQUIERE ATENCIÓN';
            }
            
            $content .= sprintf("🎯 **Estado General**: %s **%s**\n\n", $status_emoji, $status_text);
            
            // Detalles por curso
            $content .= "📚 **CALIFICACIONES POR CURSO**\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            foreach ($by_course as $course_name => $course_data) {
                // Calcular promedio del curso
                $course_sum = 0;
                $course_count = 0;
                
                foreach ($course_data['by_type'] as $activities) {
                    foreach ($activities as $activity) {
                        $course_sum += $activity['grade'];
                        $course_count++;
                    }
                }
                
                $course_avg = $course_count > 0 ? $course_sum / $course_count : 0;
                
                // Estado del curso
                $course_status = '';
                if ($course_avg >= 7) {
                    $course_status = '✅ Aprobado';
                } elseif ($course_avg >= 6.5) {
                    $course_status = '⚠️ En riesgo';
                } else {
                    $course_status = '❌ Reprobado';
                }
                
                $content .= sprintf("**%s**\n", $course_name);
                $content .= sprintf("Promedio: **%.2f/10** | %s | %d %s\n\n", 
                    $course_avg,
                    $course_status,
                    $course_count,
                    $course_count == 1 ? 'calificación' : 'calificaciones'
                );
                
                // Mostrar por tipo de actividad
                foreach ($course_data['by_type'] as $type => $activities) {
                    $type_count = count($activities);
                    $type_sum = 0;
                    
                    foreach ($activities as $activity) {
                        $type_sum += $activity['grade'];
                    }
                    
                    $type_avg = $type_count > 0 ? $type_sum / $type_count : 0;
                    
                    $content .= sprintf("  📌 **%s** (Promedio: %.2f/10)\n", $type, $type_avg);
                    
                    // Mostrar hasta 5 calificaciones por tipo
                    $displayed = 0;
                    foreach (array_slice($activities, 0, 5) as $activity) {
                        $emoji = $this->get_grade_emoji($activity['grade']);
                        $date = date('d/m/Y', $activity['date']);
                        
                        $content .= sprintf("    %s **%.2f/10** - %s (%.1f/%.0f)\n", 
                            $emoji,
                            $activity['grade'],
                            $activity['name'],
                            $activity['raw'],
                            $activity['max']
                        );
                        $content .= sprintf("      📅 %s", $date);
                        
                        // Agregar link si existe
                        if ($activity['cmid'] && $activity['module']) {
                            $url = $CFG->wwwroot . '/mod/' . $activity['module'] . '/view.php?id=' . $activity['cmid'];
                            $content .= sprintf(" | 🔗 [Ver](%s)", $url);
                        }
                        
                        $content .= "\n\n";
                        $displayed++;
                    }
                    
                    if ($type_count > 5) {
                        $remaining = $type_count - 5;
                        $content .= sprintf("    _... y %d %s más_\n\n", 
                            $remaining,
                            $remaining == 1 ? 'calificación' : 'calificaciones'
                        );
                    }
                }
                
                $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            }
            
            // Mensaje motivacional
            if ($average >= 9) {
                $content .= "🏆 **¡EXCELENTE DESEMPEÑO!** Tus calificaciones son sobresalientes. ¡Sigue así! 💪\n";
            } elseif ($average >= 8) {
                $content .= "⭐ **¡MUY BIEN!** Tienes un buen rendimiento académico. ¡Continúa esforzándote! 🚀\n";
            } elseif ($average >= 7) {
                $content .= "✅ **¡APROBADO!** Vas por buen camino. Con dedicación llegarás más alto. 💪\n";
            } elseif ($average >= 6.5) {
                $content .= "⚠️ **¡ATENCIÓN!** Estás cerca del límite. Refuerza tus estudios para mejorar. 📚\n";
            } else {
                $content .= "📚 **¡ÁNIMO!** Necesitas mejorar tu desempeño. Busca apoyo de tus profesores. 💪\n";
            }
            
            $content .= "\n💡 **Comandos útiles**:\n";
            $content .= "• \"Mis tareas\" - Ver deberes pendientes\n";
            $content .= "• \"Mis quizzes\" - Ver pruebas disponibles\n";
            $content .= "• \"Mejor nota\" - Ver tu calificación más alta\n";
            $content .= "• \"Peor nota\" - Ver tu calificación más baja\n";
            
            return [
                'type' => 'grades',
                'content' => $content,
                'count' => $total_count
            ];
            
        } catch (Exception $e) {
            error_log('Error getting grades: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al obtener tus calificaciones. Por favor, inténtalo de nuevo más tarde.',
                'count' => 0
            ];
        }
    }
    
    /**
     * Obtener nombre legible del tipo de actividad
     */
    private function get_activity_type_name($module_type) {
        $types = [
            'assign' => '📝 Tareas/Deberes',
            'quiz' => '🧠 Quizzes/Pruebas',
            'forum' => '💬 Participación en Foros',
            'workshop' => '🔧 Talleres',
            'lesson' => '📖 Lecciones',
            'scorm' => '📦 Paquetes SCORM',
            'choice' => '✋ Consultas',
            'feedback' => '📋 Retroalimentación',
            'data' => '📊 Bases de Datos',
            'wiki' => '📝 Wikis',
            'glossary' => '📚 Glosarios'
        ];
        
        return isset($types[$module_type]) ? $types[$module_type] : '📌 ' . ucfirst($module_type);
    }
    
    /**
     * Obtener calificaciones filtradas por tipo de actividad
     */
    private function get_grades_by_type($type = 'assign') {
        global $CFG;
        
        $type_names = [
            'assign' => 'Tareas/Deberes',
            'quiz' => 'Quizzes/Pruebas',
            'forum' => 'Participación en Foros'
        ];
        
        $type_emoji = [
            'assign' => '📝',
            'quiz' => '🧠',
            'forum' => '💬'
        ];
        
        $type_name = isset($type_names[$type]) ? $type_names[$type] : ucfirst($type);
        $emoji = isset($type_emoji[$type]) ? $type_emoji[$type] : '📌';
        
        try {
            $sql = "SELECT 
                        gi.id as grade_id,
                        gi.itemname,
                        gi.itemmodule,
                        gi.grademax,
                        gg.finalgrade,
                        gg.timemodified,
                        c.id as course_id,
                        c.fullname as course_name,
                        cm.id as cmid
                    FROM {grade_grades} gg
                    JOIN {grade_items} gi ON gi.id = gg.itemid
                    JOIN {course} c ON c.id = gi.courseid
                    LEFT JOIN {course_modules} cm ON (
                        cm.course = gi.courseid 
                        AND cm.instance = gi.iteminstance 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = ?)
                    )
                    WHERE gg.userid = ? 
                    AND gi.itemmodule = ?
                    AND gg.finalgrade IS NOT NULL
                    AND gi.hidden = 0
                    AND gg.finalgrade > 0
                    ORDER BY c.fullname, gg.timemodified DESC";
            
            $grades = $this->db->get_records_sql($sql, [$type, $this->userid, $type]);
            
            if (empty($grades)) {
                return [
                    'type' => 'info',
                    'content' => sprintf("🐓 Aún no tienes calificaciones de **%s** registradas.\n\n" .
                                       "📚 Las notas aparecerán aquí cuando tus profesores las publiquen.",
                                       $type_name),
                    'count' => 0
                ];
            }
            
            // Calcular estadísticas
            $total_sum = 0;
            $total_count = count($grades);
            $max_grade = 0;
            $min_grade = 10;
            
            // Agrupar por curso
            $by_course = [];
            
            foreach ($grades as $grade) {
                $normalized = $this->normalize_grade($grade->finalgrade, $grade->grademax);
                
                $total_sum += $normalized;
                
                if ($normalized > $max_grade) {
                    $max_grade = $normalized;
                }
                if ($normalized < $min_grade) {
                    $min_grade = $normalized;
                }
                
                if (!isset($by_course[$grade->course_name])) {
                    $by_course[$grade->course_name] = [
                        'grades' => [],
                        'sum' => 0,
                        'count' => 0
                    ];
                }
                
                $by_course[$grade->course_name]['grades'][] = [
                    'name' => $grade->itemname,
                    'grade' => $normalized,
                    'raw' => $grade->finalgrade,
                    'max' => $grade->grademax,
                    'date' => $grade->timemodified,
                    'cmid' => $grade->cmid
                ];
                
                $by_course[$grade->course_name]['sum'] += $normalized;
                $by_course[$grade->course_name]['count']++;
            }
            
            $average = $total_count > 0 ? $total_sum / $total_count : 0;
            
            $content = sprintf("🐓 **Calificaciones de %s %s**\n\n", $emoji, $type_name);
            
            // Estadísticas generales
            $content .= "📊 **RESUMEN**\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n";
            $content .= sprintf("• 📈 **Promedio**: %.2f/10\n", $average);
            $content .= sprintf("• 🏆 **Nota Más Alta**: %.2f/10\n", $max_grade);
            $content .= sprintf("• 📉 **Nota Más Baja**: %.2f/10\n", $min_grade);
            $content .= sprintf("• 📝 **Total**: %d %s\n\n", 
                $total_count,
                $total_count == 1 ? 'calificación' : 'calificaciones'
            );
            
            // Estado
            $status = '';
            if ($average >= 7) {
                $status = '✅ APROBADO';
            } elseif ($average >= 6.5) {
                $status = '⚠️ EN RIESGO';
            } else {
                $status = '❌ REQUIERE ATENCIÓN';
            }
            
            $content .= sprintf("🎯 **Estado**: %s\n\n", $status);
            
            // Detalles por curso
            $content .= "📚 **DESGLOSE POR CURSO**\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            foreach ($by_course as $course_name => $course_data) {
                $course_avg = $course_data['sum'] / $course_data['count'];
                
                $course_status = '';
                if ($course_avg >= 7) {
                    $course_status = '✅';
                } elseif ($course_avg >= 6.5) {
                    $course_status = '⚠️';
                } else {
                    $course_status = '❌';
                }
                
                $content .= sprintf("**%s**\n", $course_name);
                $content .= sprintf("Promedio: **%.2f/10** %s | %d %s\n\n", 
                    $course_avg,
                    $course_status,
                    $course_data['count'],
                    $course_data['count'] == 1 ? 'calificación' : 'calificaciones'
                );
                
                foreach ($course_data['grades'] as $grade_info) {
                    $grade_emoji = $this->get_grade_emoji($grade_info['grade']);
                    $date = date('d/m/Y', $grade_info['date']);
                    
                    $content .= sprintf("  %s **%.2f/10** (%.1f/%.0f)\n", 
                        $grade_emoji,
                        $grade_info['grade'],
                        $grade_info['raw'],
                        $grade_info['max']
                    );
                    $content .= sprintf("    📝 %s\n", $grade_info['name']);
                    $content .= sprintf("    📅 %s", $date);
                    
                    if ($grade_info['cmid']) {
                        $url = $CFG->wwwroot . '/mod/' . $type . '/view.php?id=' . $grade_info['cmid'];
                        $content .= sprintf(" | 🔗 [Ver](%s)", $url);
                    }
                    
                    $content .= "\n\n";
                }
                
                $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            }
            
            // Mensaje contextual
            if ($average >= 9) {
                $content .= sprintf("🏆 **¡EXCELENTE!** Tu desempeño en %s es sobresaliente. ¡Sigue así! 💪\n", $type_name);
            } elseif ($average >= 8) {
                $content .= sprintf("⭐ **¡MUY BIEN!** Buen rendimiento en %s. ¡Continúa esforzándote! 🚀\n", $type_name);
            } elseif ($average >= 7) {
                $content .= sprintf("✅ **¡APROBADO!** Vas bien en %s. Con dedicación llegarás más alto. 💪\n", $type_name);
            } else {
                $content .= sprintf("📚 Necesitas mejorar en %s. Busca apoyo de tus profesores. 💪\n", $type_name);
            }
            
            return [
                'type' => 'grades_by_type',
                'content' => $content,
                'count' => $total_count
            ];
            
        } catch (Exception $e) {
            error_log('Error getting grades by type: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => sprintf('🐓 Error al obtener calificaciones de %s.', $type_name),
                'count' => 0
            ];
        }
    }
    
    /**
     * Obtener calificación de la tarea más reciente o mencionada
     */
    private function get_recent_assignment_grade() {
        global $CFG;
        
        try {
            // Obtener la tarea calificada más reciente
            $sql = "SELECT 
                        a.name as assignment_name,
                        c.fullname as course_name,
                        gg.finalgrade,
                        gi.grademax,
                        gg.timemodified,
                        asub.status,
                        asub.timemodified as submission_time,
                        cm.id as cmid
                    FROM {assign} a
                    JOIN {course} c ON c.id = a.course
                    JOIN {course_modules} cm ON cm.instance = a.id 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = 'assign')
                    JOIN {grade_items} gi ON gi.iteminstance = a.id 
                        AND gi.itemmodule = 'assign'
                    LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id 
                        AND gg.userid = ?
                    LEFT JOIN {assign_submission} asub ON asub.assignment = a.id 
                        AND asub.userid = ?
                    WHERE gg.userid = ?
                    AND gg.finalgrade IS NOT NULL
                    ORDER BY gg.timemodified DESC
                    LIMIT 1";
            
            $assignment = $this->db->get_record_sql($sql, [$this->userid, $this->userid, $this->userid]);
            
            if (!$assignment) {
                return [
                    'type' => 'info',
                    'content' => "🐓 No encuentro calificaciones de tareas aún.\n\n" .
                               "💡 **Tip**: Pregúntame \"tareas pendientes\" para ver qué debes entregar.",
                    'count' => 0
                ];
            }
            
            $normalized = $this->normalize_grade($assignment->finalgrade, $assignment->grademax);
            $emoji = $this->get_grade_emoji($normalized);
            $date = date('d/m/Y H:i', $assignment->timemodified);
            
            $content = "🐓 **Calificación de Tarea**\n\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            $content .= sprintf("%s **%.2f/10** (%.1f/%.0f)\n\n", 
                $emoji,
                $normalized,
                $assignment->finalgrade,
                $assignment->grademax
            );
            $content .= sprintf("📝 **Tarea**: %s\n", $assignment->assignment_name);
            $content .= sprintf("📚 **Curso**: %s\n", $assignment->course_name);
            $content .= sprintf("📅 **Calificado**: %s\n", $date);
            
            if ($assignment->submission_time) {
                $submission_date = date('d/m/Y H:i', $assignment->submission_time);
                $content .= sprintf("📤 **Entregado**: %s\n", $submission_date);
            }
            
            if ($assignment->cmid) {
                $url = $CFG->wwwroot . '/mod/assign/view.php?id=' . $assignment->cmid;
                $content .= sprintf("\n🔗 [Ver detalle de la tarea](%s)\n", $url);
            }
            
            $content .= "\n━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            // Mensaje contextual
            if ($normalized >= 9) {
                $content .= "🏆 **¡EXCELENTE TRABAJO!** Calificación sobresaliente. 🎉\n";
            } elseif ($normalized >= 7) {
                $content .= "✅ **¡MUY BIEN!** Buen desempeño. ¡Sigue así! 💪\n";
            } else {
                $content .= "📚 Hay espacio para mejorar. ¡Tú puedes hacerlo mejor! 💪\n";
            }
            
            return [
                'type' => 'assignment_grade',
                'content' => $content,
                'count' => 1
            ];
            
        } catch (Exception $e) {
            error_log('Error getting recent assignment grade: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al buscar la calificación de la tarea.',
                'count' => 0
            ];
        }
    }
    
    /**
     * Obtener calificación de tarea por nombre específico
     */
    private function get_grade_by_task_name($task_name) {
        global $CFG;
        
        try {
            $sql = "SELECT 
                        a.name as assignment_name,
                        c.fullname as course_name,
                        gg.finalgrade,
                        gi.grademax,
                        gg.timemodified,
                        asub.status,
                        asub.timemodified as submission_time,
                        cm.id as cmid
                    FROM {assign} a
                    JOIN {course} c ON c.id = a.course
                    JOIN {course_modules} cm ON cm.instance = a.id 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = 'assign')
                    JOIN {grade_items} gi ON gi.iteminstance = a.id 
                        AND gi.itemmodule = 'assign'
                    LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id 
                        AND gg.userid = ?
                    LEFT JOIN {assign_submission} asub ON asub.assignment = a.id 
                        AND asub.userid = ?
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ?
                    AND (LOWER(a.name) LIKE LOWER(?) OR LOWER(c.shortname) LIKE LOWER(?))
                    ORDER BY gg.timemodified DESC
                    LIMIT 1";
            
            $search = '%' . $task_name . '%';
            $assignment = $this->db->get_record_sql($sql, [
                $this->userid, 
                $this->userid, 
                $this->userid,
                $search,
                $search
            ]);
            
            if (!$assignment) {
                return [
                    'type' => 'info',
                    'content' => sprintf("🐓 No encuentro una tarea llamada \"%s\" o aún no tiene calificación.\n\n" .
                                       "💡 **Tip**: Pregúntame \"mis calificaciones\" para ver todas tus notas.",
                                       $task_name),
                    'count' => 0
                ];
            }
            
            if ($assignment->finalgrade === null) {
                $content = sprintf("🐓 **Tarea: %s**\n\n", $assignment->assignment_name);
                $content .= sprintf("📚 **Curso**: %s\n", $assignment->course_name);
                
                if ($assignment->status === 'submitted') {
                    $submission_date = date('d/m/Y H:i', $assignment->submission_time);
                    $content .= sprintf("📤 **Estado**: Entregada el %s\n", $submission_date);
                    $content .= "⏳ **Calificación**: Esperando revisión del profesor\n";
                } else {
                    $content .= "📝 **Estado**: Pendiente de entrega\n";
                }
                
                if ($assignment->cmid) {
                    $url = $CFG->wwwroot . '/mod/assign/view.php?id=' . $assignment->cmid;
                    $content .= sprintf("\n🔗 [Ver tarea](%s)\n", $url);
                }
                
                return [
                    'type' => 'assignment_no_grade',
                    'content' => $content,
                    'count' => 0
                ];
            }
            
            $normalized = $this->normalize_grade($assignment->finalgrade, $assignment->grademax);
            $emoji = $this->get_grade_emoji($normalized);
            $date = date('d/m/Y H:i', $assignment->timemodified);
            
            $content = "🐓 **Calificación de Tarea**\n\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            $content .= sprintf("%s **%.2f/10** (%.1f/%.0f)\n\n", 
                $emoji,
                $normalized,
                $assignment->finalgrade,
                $assignment->grademax
            );
            $content .= sprintf("📝 **Tarea**: %s\n", $assignment->assignment_name);
            $content .= sprintf("📚 **Curso**: %s\n", $assignment->course_name);
            $content .= sprintf("📅 **Calificado**: %s\n", $date);
            
            if ($assignment->submission_time) {
                $submission_date = date('d/m/Y H:i', $assignment->submission_time);
                $content .= sprintf("📤 **Entregado**: %s\n", $submission_date);
            }
            
            if ($assignment->cmid) {
                $url = $CFG->wwwroot . '/mod/assign/view.php?id=' . $assignment->cmid;
                $content .= sprintf("\n🔗 [Ver detalle de la tarea](%s)\n", $url);
            }
            
            $content .= "\n━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            // Mensaje contextual
            if ($normalized >= 9) {
                $content .= "🏆 **¡EXCELENTE TRABAJO!** Calificación sobresaliente. 🎉\n";
            } elseif ($normalized >= 7) {
                $content .= "✅ **¡MUY BIEN!** Buen desempeño. ¡Sigue así! 💪\n";
            } else {
                $content .= "📚 Hay espacio para mejorar. ¡Tú puedes hacerlo mejor! 💪\n";
            }
            
            return [
                'type' => 'assignment_grade',
                'content' => $content,
                'count' => 1
            ];
            
        } catch (Exception $e) {
            error_log('Error getting grade by task name: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al buscar la calificación.',
                'count' => 0
            ];
        }
    }
    
    /**
     * Obtener la mejor calificación de tareas/deberes
     */
    private function get_best_assignment_grade() {
        global $CFG;
        
        try {
            $sql = "SELECT 
                        a.name as assignment_name,
                        c.fullname as course_name,
                        gg.finalgrade,
                        gi.grademax,
                        gg.timemodified,
                        cm.id as cmid
                    FROM {assign} a
                    JOIN {course} c ON c.id = a.course
                    JOIN {course_modules} cm ON cm.instance = a.id 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = 'assign')
                    JOIN {grade_items} gi ON gi.iteminstance = a.id 
                        AND gi.itemmodule = 'assign'
                    JOIN {grade_grades} gg ON gg.itemid = gi.id
                    WHERE gg.userid = ?
                    AND gg.finalgrade IS NOT NULL
                    AND gg.finalgrade > 0
                    ORDER BY (gg.finalgrade / gi.grademax) DESC
                    LIMIT 1";
            
            $assignment = $this->db->get_record_sql($sql, [$this->userid]);
            
            if (!$assignment) {
                return [
                    'type' => 'info',
                    'content' => "🐓 No encuentro calificaciones de tareas aún.",
                    'count' => 0
                ];
            }
            
            $normalized = $this->normalize_grade($assignment->finalgrade, $assignment->grademax);
            $emoji = $this->get_grade_emoji($normalized);
            $date = date('d/m/Y', $assignment->timemodified);
            
            $content = "🏆 **TU MEJOR NOTA EN TAREAS**\n\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            $content .= sprintf("%s **%.2f/10** (%.1f/%.0f)\n\n", 
                $emoji,
                $normalized,
                $assignment->finalgrade,
                $assignment->grademax
            );
            $content .= sprintf("📝 **Tarea**: %s\n", $assignment->assignment_name);
            $content .= sprintf("📚 **Curso**: %s\n", $assignment->course_name);
            $content .= sprintf("📅 **Fecha**: %s\n", $date);
            
            if ($assignment->cmid) {
                $url = $CFG->wwwroot . '/mod/assign/view.php?id=' . $assignment->cmid;
                $content .= sprintf("\n🔗 [Ver tarea](%s)\n", $url);
            }
            
            $content .= "\n━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            if ($normalized >= 9.5) {
                $content .= "🌟 **¡PERFECTO!** Esta es tu mejor calificación en tareas. ¡Felicidades! 🎉\n";
            } elseif ($normalized >= 8.5) {
                $content .= "⭐ **¡EXCELENTE!** Gran trabajo. ¡Mantén ese nivel! 💪\n";
            } else {
                $content .= "✅ **¡MUY BIEN!** Esta es tu mejor nota hasta ahora. ¡Sigue mejorando! 🚀\n";
            }
            
            return [
                'type' => 'best_assignment_grade',
                'content' => $content,
                'count' => 1
            ];
            
        } catch (Exception $e) {
            error_log('Error getting best assignment grade: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al buscar la mejor calificación.',
                'count' => 0
            ];
        }
    }
    
    /**
     * Obtener la mejor calificación
     */
    private function get_best_grade() {
        global $CFG;
        
        try {
            $sql = "SELECT 
                        gi.itemname,
                        gi.itemmodule,
                        gi.grademax,
                        gg.finalgrade,
                        gg.timemodified,
                        c.fullname as course_name,
                        cm.id as cmid
                    FROM {grade_grades} gg
                    JOIN {grade_items} gi ON gi.id = gg.itemid
                    JOIN {course} c ON c.id = gi.courseid
                    LEFT JOIN {course_modules} cm ON (
                        cm.course = gi.courseid 
                        AND cm.instance = gi.iteminstance 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = gi.itemmodule)
                    )
                    WHERE gg.userid = ? 
                    AND gi.itemtype != 'course'
                    AND gg.finalgrade IS NOT NULL
                    AND gi.hidden = 0
                    AND gg.finalgrade > 0
                    ORDER BY (gg.finalgrade / gi.grademax) DESC
                    LIMIT 1";
            
            $best = $this->db->get_record_sql($sql, [$this->userid]);
            
            if (!$best) {
                return [
                    'type' => 'info',
                    'content' => "🐓 Aún no tienes calificaciones registradas.",
                    'count' => 0
                ];
            }
            
            $normalized = $this->normalize_grade($best->finalgrade, $best->grademax);
            $emoji = $this->get_grade_emoji($normalized);
            $date = date('d/m/Y', $best->timemodified);
            $type = $this->get_activity_type_name($best->itemmodule);
            
            $content = "🏆 **TU MEJOR CALIFICACIÓN**\n\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            $content .= sprintf("%s **%.2f/10** (%.1f/%.0f en escala original)\n\n", 
                $emoji, 
                $normalized,
                $best->finalgrade,
                $best->grademax
            );
            $content .= sprintf("📝 **Actividad**: %s\n", $best->itemname);
            $content .= sprintf("📌 **Tipo**: %s\n", $type);
            $content .= sprintf("📚 **Curso**: %s\n", $best->course_name);
            $content .= sprintf("📅 **Fecha**: %s\n", $date);
            
            if ($best->cmid && $best->itemmodule) {
                $url = $CFG->wwwroot . '/mod/' . $best->itemmodule . '/view.php?id=' . $best->cmid;
                $content .= sprintf("\n🔗 [Ver actividad](%s)\n", $url);
            }
            
            $content .= "\n━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            if ($normalized >= 9.5) {
                $content .= "🌟 **¡PERFECTO!** Calificación sobresaliente. ¡Felicidades! 🎉\n";
            } elseif ($normalized >= 8.5) {
                $content .= "⭐ **¡EXCELENTE!** Gran trabajo en esta actividad. ¡Sigue así! 💪\n";
            } elseif ($normalized >= 7) {
                $content .= "✅ **¡MUY BIEN!** Esta es tu mejor nota hasta ahora. ¡Continúa mejorando! 🚀\n";
            } else {
                $content .= "📝 Esta es tu mejor nota hasta el momento. ¡Sigue trabajando para mejorar! 💪\n";
            }
            
            return [
                'type' => 'best_grade',
                'content' => $content,
                'count' => 1
            ];
            
        } catch (Exception $e) {
            error_log('Error getting best grade: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al buscar tu mejor calificación.',
                'count' => 0
            ];
        }
    }
    
    /**
     * Obtener la peor calificación
     */
    private function get_worst_grade() {
        global $CFG;
        
        try {
            $sql = "SELECT 
                        gi.itemname,
                        gi.itemmodule,
                        gi.grademax,
                        gg.finalgrade,
                        gg.timemodified,
                        c.fullname as course_name,
                        cm.id as cmid
                    FROM {grade_grades} gg
                    JOIN {grade_items} gi ON gi.id = gg.itemid
                    JOIN {course} c ON c.id = gi.courseid
                    LEFT JOIN {course_modules} cm ON (
                        cm.course = gi.courseid 
                        AND cm.instance = gi.iteminstance 
                        AND cm.module = (SELECT id FROM {modules} WHERE name = gi.itemmodule)
                    )
                    WHERE gg.userid = ? 
                    AND gi.itemtype != 'course'
                    AND gg.finalgrade IS NOT NULL
                    AND gi.hidden = 0
                    AND gg.finalgrade > 0
                    ORDER BY (gg.finalgrade / gi.grademax) ASC
                    LIMIT 1";
            
            $worst = $this->db->get_record_sql($sql, [$this->userid]);
            
            if (!$worst) {
                return [
                    'type' => 'info',
                    'content' => "🐓 Aún no tienes calificaciones registradas.",
                    'count' => 0
                ];
            }
            
            $normalized = $this->normalize_grade($worst->finalgrade, $worst->grademax);
            $emoji = $this->get_grade_emoji($normalized);
            $date = date('d/m/Y', $worst->timemodified);
            $type = $this->get_activity_type_name($worst->itemmodule);
            
            $content = "📉 **Área de Mejora**\n\n";
            $content .= "━━━━━━━━━━━━━━━━━━━━━━\n\n";
            $content .= sprintf("%s **%.2f/10** (%.1f/%.0f en escala original)\n\n", 
                $emoji, 
                $normalized,
                $worst->finalgrade,
                $worst->grademax
            );
            $content .= sprintf("📝 **Actividad**: %s\n", $worst->itemname);
            $content .= sprintf("📌 **Tipo**: %s\n", $type);
            $content .= sprintf("📚 **Curso**: %s\n", $worst->course_name);
            $content .= sprintf("📅 **Fecha**: %s\n", $date);
            
            if ($worst->cmid && $worst->itemmodule) {
                $url = $CFG->wwwroot . '/mod/' . $worst->itemmodule . '/view.php?id=' . $worst->cmid;
                $content .= sprintf("\n🔗 [Revisar actividad](%s)\n", $url);
            }
            
            $content .= "\n━━━━━━━━━━━━━━━━━━━━━━\n\n";
            
            if ($normalized < 7) {
                $content .= "💪 **¡NO TE DESANIMES!** Esta es un área de oportunidad.\n\n";
                $content .= "📚 **Recomendaciones:**\n";
                $content .= "• Revisa el material de esta actividad\n";
                $content .= "• Consulta con tu profesor\n";
                $content .= "• Practica más sobre este tema\n";
                $content .= "• Forma grupos de estudio\n\n";
                $content .= "🐓 ¡Cada error es una oportunidad de aprendizaje! 🚀";
            } else {
                $content .= "📚 Aunque es tu nota más baja, aún está aprobada.\n";
                $content .= "💡 **Tip**: Refuerza esta área para alcanzar la excelencia. 🎯";
            }
            
            return [
                'type' => 'worst_grade',
                'content' => $content,
                'count' => 1
            ];
            
        } catch (Exception $e) {
            error_log('Error getting worst grade: ' . $e->getMessage());
            return [
                'type' => 'error',
                'content' => '🐓 Error al buscar la calificación más baja.',
                'count' => 0
            ];
        }
    }
    
    /**
     * Normalizar una calificación a escala de 10
     */
    private function normalize_grade($grade, $max) {
        if ($max == 0) return 0;
        return ($grade / $max) * 10;
    }
    
    /**
     * Obtener emoji según la calificación
     */
    private function get_grade_emoji($grade) {
        if ($grade >= 9.5) return '🌟';
        if ($grade >= 9) return '⭐';
        if ($grade >= 8) return '✨';
        if ($grade >= 7) return '📝';
        return '📉';
    }
}