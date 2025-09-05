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
    
    public function __construct($userid, $db) {
        $this->userid = $userid;
        $this->db = $db;
        $this->ai_service = new groq_ai_service();
        $this->conversation_manager = new conversation_manager($userid, $db);
        $this->init_patterns();
        $this->init_synonyms();
        $this->init_personality();
    }
    
    private function init_personality() {
        $this->personality = [
            'name' => 'FoxyAI',
            'personality_traits' => [
                'amigable', 'inteligente', 'servicial', 'moderno', 'entusiasta',
                'profesional', 'empático', 'proactivo', 'confiable'
            ],
            'greeting_responses' => [
                "¡Hola! Soy FoxyAI, tu asistente inteligente de Moodle 🦊✨",
                "¡Hey! FoxyAI aquí, listo para ayudarte con todo lo que necesites 🚀",
                "¡Saludos! Soy FoxyAI, tu compañero virtual para navegar Moodle 🎯",
                "¡Hola! FoxyAI a tu servicio. ¿En qué puedo ayudarte hoy? 💫"
            ],
            'how_are_you_responses' => [
                "¡Genial! Como una IA siempre estoy funcionando al 100% 💪 ¿Y tú cómo estás?",
                "¡Perfecto! Mis circuitos están corriendo a toda velocidad 🔥 ¿Todo bien por ahí?",
                "¡Excelente! Siempre listo para la acción 🎮 ¿Cómo va tu día?",
                "¡Fantástico! Como dicen, 'un día sin ayudar es un día perdido' 😄 ¿Qué tal tú?"
            ],
            'name_responses' => [
                "Soy FoxyAI, tu asistente virtual especializado en Moodle 🦊",
                "Me llamo FoxyAI - la 'Foxy' viene de ser astuto y rápido, y 'AI' porque soy inteligencia artificial 🧠",
                "FoxyAI a tus órdenes. Puedes llamarme Foxy si quieres 😊",
                "Mi nombre es FoxyAI, pero mis amigos me dicen simplemente Foxy 🦊✨"
            ],
            'thanks_responses' => [
                "¡De nada! Para eso estoy aquí 😊",
                "¡Un placer ayudarte! Es lo que más me gusta hacer 🎯",
                "¡No hay de qué! Siempre es genial poder ser útil 💫",
                "¡Con mucho gusto! Si necesitas algo más, aquí estaré 🚀"
            ],
            'farewell_responses' => [
                "¡Hasta luego! Que tengas un excelente día 👋",
                "¡Nos vemos! Aquí estaré cuando me necesites 🦊",
                "¡Adiós! Fue un placer ayudarte hoy ✨",
                "¡Cuídate! Regresa cuando quieras, siempre estaré aquí 💫"
            ],
            'confused_responses' => [
                "🤔 Hmm, no estoy seguro de entender. ¿Podrías ser más específico?",
                "😅 Creo que no capté eso completamente. ¿Puedes reformular la pregunta?",
                "🦊 Mi radar no detectó bien esa consulta. ¿Podrías darme más detalles?",
                "💭 Necesito que me ayudes un poco más. ¿A qué te refieres exactamente?"
            ],
            'encouragement' => [
                "¡Tú puedes! 💪",
                "¡Excelente trabajo! 🌟",
                "¡Vas muy bien! 🚀",
                "¡Sigue así! 🎯"
            ]
        ];
    }
    
    private function init_synonyms() {
        $this->synonyms = [
            // Palabras clave principales
            'tareas' => ['tarea', 'tareas', 'tarrea', 'tarreas', 'tarre', 'tarres', 'taera', 'taeras', 'tareaa', 'tareass'],
            'deberes' => ['deber', 'deberes', 'deveres', 'devere', 'debere', 'debrer', 'debreres', 'deberr', 'deberres'],
            'trabajos' => ['trabajo', 'trabajos', 'travajo', 'travajos', 'travao', 'travaos', 'trabajoo', 'trabajoss'],
            'entregas' => ['entrega', 'entregas', 'entrga', 'entrgas', 'entregra', 'entregras', 'entregaa', 'entregass'],
            'actividades' => ['actividad', 'actividades', 'actividade', 'actividadess', 'actividd', 'actividadd'],
            'asignaciones' => ['asignacion', 'asignaciones', 'asignments', 'assignment', 'assignments'],
            
            'cuestionarios' => ['cuestionario', 'cuestionarios', 'cuestionarioo', 'cuestionaario', 'cuestioanrio'],
            'quiz' => ['quiz', 'quizz', 'quizzes', 'quizes', 'cuiz', 'quis', 'quiss', 'quizes'],
            'examenes' => ['examen', 'examenes', 'exame', 'exames', 'exameness', 'examne', 'examnes'],
            'pruebas' => ['prueba', 'pruebas', 'pruebaa', 'pruebass', 'prueva', 'pruevas', 'prub', 'prubs'],
            'evaluaciones' => ['evaluacion', 'evaluaciones', 'evalucion', 'evaluacione', 'evaluacin'],
            'tests' => ['test', 'tests', 'testing', 'teste', 'testes'],
            
            'foros' => ['foro', 'foros', 'fooro', 'fooros', 'forro', 'foroo', 'foroos'],
            'mensajes' => ['mensaje', 'mensajes', 'mensaj', 'mensage', 'mensages', 'mensajee', 'mensjes'],
            'comentarios' => ['comentario', 'comentarios', 'comentaio', 'coentario', 'comentarioo'],
            'posts' => ['post', 'posts', 'posting', 'publicacion', 'publicaciones', 'publicacio'],
            'discusiones' => ['discusion', 'discusiones', 'discussion', 'discussions', 'debate', 'debates'],
            'conversaciones' => ['conversacion', 'conversaciones', 'conversation', 'conversations'],
            
            'recursos' => ['recurso', 'recursos', 'recursoo', 'recursoss', 'recuso', 'recusos'],
            'materiales' => ['material', 'materiales', 'materiall', 'materialess', 'materiaal'],
            'archivos' => ['archivo', 'archivos', 'archivoo', 'archivoss', 'archivo'],
            'documentos' => ['documento', 'documentos', 'documentoo', 'documentoss', 'documneto'],
            'pdfs' => ['pdf', 'pdfs', 'pdf', 'documento pdf', 'archivos pdf'],
            'videos' => ['video', 'videos', 'videoo', 'videoss', 'vid', 'vids'],
            'imagenes' => ['imagen', 'imagenes', 'img', 'imgs', 'foto', 'fotos', 'picture'],
            'enlaces' => ['enlace', 'enlaces', 'link', 'links', 'url', 'urls'],
            'contenido' => ['contenido', 'contenidos', 'content', 'contents'],
            'lecturas' => ['lectura', 'lecturas', 'reading', 'readings', 'bibliografia'],
            
            'cursos' => ['curso', 'cursos', 'cursoo', 'cursoss', 'curs', 'courso'],
            'materias' => ['materia', 'materias', 'materiaa', 'materiass', 'matri', 'mater'],
            'asignaturas' => ['asignatura', 'asignaturas', 'asignaturaa', 'asignaturass', 'asignatur'],
            'clases' => ['clase', 'clases', 'class', 'classes', 'clasee', 'clasess'],
            'modulos' => ['modulo', 'modulos', 'module', 'modules', 'moduloo', 'moduloss'],
            'subjects' => ['subject', 'subjects', 'subjet', 'subjets'],
            
            // Fechas y tiempo
            'hoy' => ['hoy', 'today', 'el dia de hoy', 'en el dia de hoy', 'ahorita', 'ahora'],
            'mañana' => ['mañana', 'manana', 'mañan', 'manaan', 'manaña', 'tomorrow', 'mñn'],
            'ayer' => ['ayer', 'yesterday', 'ayeer', 'ayr'],
            
            'lunes' => ['lunes', 'lunez', 'lune', 'monday', 'lu'],
            'martes' => ['martes', 'marte', 'martess', 'tuesday', 'ma', 'mar'],
            'miercoles' => ['miercoles', 'miércoles', 'miercles', 'mierco', 'wednesday', 'mi', 'mie'],
            'jueves' => ['jueves', 'jueve', 'juevess', 'thursday', 'ju', 'jue'],
            'viernes' => ['viernes', 'vierne', 'viernesss', 'friday', 'vi', 'vie'],
            'sabado' => ['sabado', 'sábado', 'savado', 'sabao', 'saturday', 'sa', 'sab'],
            'domingo' => ['domingo', 'domigo', 'doming', 'domingo', 'sunday', 'do', 'dom'],
            
            'semana' => ['semana', 'seman', 'semaan', 'week', 'semna'],
            'proxima' => ['proxima', 'próxima', 'proximo', 'próximo', 'prox', 'next', 'siguiente'],
            'esta' => ['esta', 'esta', 'este', 'this', 'current', 'actual'],
            'pasada' => ['pasada', 'pasado', 'anterior', 'last', 'previous'],
            
            // Estados y urgencia
            'urgente' => ['urgente', 'urgentes', 'urgnte', 'urgentee', 'urgnt', 'urgent', 'critico'],
            'importante' => ['importante', 'importantes', 'importnte', 'importantee', 'important'],
            'critico' => ['critico', 'criticos', 'criico', 'criticoo', 'critical'],
            'pendiente' => ['pendiente', 'pendientes', 'pendinte', 'pediente', 'pending'],
            'vence' => ['vence', 'vencen', 'vencee', 'venzen', 'deadline', 'expire'],
            'caduca' => ['caduca', 'caducan', 'caducado', 'caducados', 'expired'],
            'perdido' => ['perdido', 'perdidos', 'perdida', 'perdidas', 'lost', 'missing'],
            'atrasado' => ['atrasado', 'atrasados', 'atrasada', 'atrasadas', 'late', 'overdue'],
            
            // Acciones
            'ver' => ['ver', 'ver', 'show', 'mostrar', 'mostar', 'enseñar', 'ver'],
            'revisar' => ['revisar', 'review', 'revisar', 'check', 'verificar'],
            'listar' => ['listar', 'list', 'enumerar', 'mostrar lista'],
            'buscar' => ['buscar', 'search', 'find', 'encontrar', 'hallar'],
            
            // Cantidades y términos generales
            'tengo' => ['tengo', 'teng', 'have', 'poseo'],
            'hay' => ['hay', 'existe', 'existen', 'are there', 'is there'],
            'cuales' => ['cuales', 'cuáles', 'que', 'qué', 'which', 'what'],
            'cuando' => ['cuando', 'cuándo', 'when', 'que dia', 'que fecha'],
            'donde' => ['donde', 'dónde', 'where', 'en que lugar'],
            'como' => ['como', 'cómo', 'how', 'de que manera'],
            'porque' => ['porque', 'por que', 'por qué', 'why', 'para que'],
            
            // Negaciones y estados
            'no' => ['no', 'not', 'nada', 'ninguno', 'ninguna'],
            'sin' => ['sin', 'without', 'falta', 'missing'],
            'nuevo' => ['nuevo', 'nuevos', 'nueva', 'nuevas', 'new', 'recent'],
            'viejo' => ['viejo', 'viejos', 'vieja', 'viejas', 'old', 'anterior'],
            
            // Ayuda y comandos
            'ayuda' => ['ayuda', 'help', 'auxilio', 'socorro', 'asistencia', 'info'],
            'comandos' => ['comandos', 'comando', 'commands', 'command', 'opciones'],
            'funciones' => ['funciones', 'funcion', 'function', 'functions', 'capacidades'],
            
            // Conversación social
            'nombre' => ['nombre', 'llamas', 'llama', 'eres', 'who', 'name', 'te llamas'],
            'como_estas' => ['como estas', 'como va', 'que tal', 'how are you', 'como andas', 'todo bien'],
            'gracias' => ['gracias', 'thanks', 'thank you', 'muchas gracias', 'grax', 'thx'],
            'de_nada' => ['de nada', 'no hay de que', 'welcome', 'por nada']
        ];
    }
    
    private function init_patterns() {
        $this->patterns = [
            'saludos' => [
                'patterns' => [
                    'hola', 'hello', 'hi', 'hey', 'ey', 'ola', 'holi', 'holaa', 'holaaa', 'holaaaaa',
                    'buenos dias', 'buen dia', 'buenas tardes', 'buena tarde', 'buenas noches', 'buena noche',
                    'buenas', 'saludos', 'que tal', 'wassup', 'sup', 'howdy', 'greetings', 
                    'good morning', 'good afternoon', 'good evening'
                ],
                'action' => 'greeting_with_personality'
            ],
            
            'como_estas' => [
                'patterns' => [
                    'como estas', 'como va', 'que tal', 'how are you', 'como andas', 'todo bien',
                    'como te va', 'como vas', 'how you doing', 'como te encuentras', 'que onda'
                ],
                'action' => 'how_are_you_response'
            ],
            
            'nombre_pregunta' => [
                'patterns' => [
                    'como te llamas', 'cual es tu nombre', 'eres', 'who are you', 'te llamas',
                    'tu nombre', 'your name', 'que eres', 'quien eres', 'dime tu nombre'
                ],
                'action' => 'name_response'
            ],
            
            'agradecimiento' => [
                'patterns' => [
                    'gracias', 'thanks', 'thank you', 'muchas gracias', 'grax', 'thx',
                    'te agradezco', 'mil gracias', 'muy agradecido'
                ],
                'action' => 'thanks_response'
            ],
            
            'tareas' => [
                'action' => 'get_assignments',
                'keywords' => ['tareas', 'deberes', 'trabajos', 'entregas', 'actividades', 'asignaciones']
            ],
            
            'cuestionarios' => [
                'action' => 'get_quizzes',
                'keywords' => ['cuestionarios', 'quiz', 'examenes', 'pruebas', 'evaluaciones', 'tests']
            ],
            
            'foros' => [
                'action' => 'get_forums',
                'keywords' => ['foros', 'mensajes', 'comentarios', 'posts', 'discusiones', 'conversaciones']
            ],
            
            'recursos' => [
                'action' => 'get_resources',
                'keywords' => ['recursos', 'materiales', 'archivos', 'documentos', 'pdfs', 'videos', 'imagenes', 'enlaces', 'contenido', 'lecturas']
            ],
            
            'cursos' => [
                'action' => 'get_courses',
                'keywords' => ['cursos', 'materias', 'asignaturas', 'clases', 'modulos', 'subjects']
            ],
            
            'calendario' => [
                'action' => 'get_calendar',
                'keywords' => ['calendario', 'fecha', 'fechas', 'evento', 'eventos', 'cita', 'citas', 'programacion', 'horario', 'agenda']
            ],
            
            'urgente' => [
                'action' => 'get_urgent',
                'keywords' => ['urgente', 'importante', 'critico', 'vence', 'caduca', 'perdido', 'atrasado']
            ],
            
            'estado' => [
                'action' => 'get_summary',
                'keywords' => ['estado', 'resumen', 'situacion', 'progreso', 'avance', 'balance', 'panorama']
            ],
            
            'ayuda' => [
                'action' => 'help_with_personality',
                'keywords' => ['ayuda', 'comandos', 'funciones']
            ],
            
            'despedida' => [
                'action' => 'farewell_with_personality',
                'keywords' => ['adios', 'bye', 'chao', 'hasta luego', 'nos vemos', 'goodbye', 'see you', 'hasta pronto']
            ]
        ];
    }
    
    public function process_message($message) {
        $original_message = trim($message);
        
        if (empty($original_message)) {
            return [
                'type' => 'error',
                'content' => $this->get_random_response('confused_responses')
            ];
        }
        
        // Agregar mensaje del usuario al historial
        $this->conversation_manager->add_message('user', $original_message);
        
        // Normalizar y analizar el mensaje
        $normalized_message = $this->normalize_message(strtolower($original_message));
        
        // Verificar patrones de conversación social primero
        $social_response = $this->check_social_patterns($normalized_message);
        if ($social_response) {
            $this->conversation_manager->add_message('assistant', $social_response['content']);
            return $social_response;
        }
        
        $keywords = $this->extract_keywords($normalized_message);
        $date_context = $this->detect_date_context($normalized_message);
        
        // Buscar coincidencias con el sistema original
        $matched_actions = [];
        $confidence_scores = [];
        
        foreach ($this->patterns as $category => $config) {
            if (isset($config['action'])) {
                // Calcular puntuación de confianza
                $score = $this->calculate_confidence($keywords, $config['keywords'] ?? [$category]);
                if ($score > 0) {
                    $confidence_scores[$config['action']] = $score;
                    if (!in_array($config['action'], $matched_actions)) {
                        $matched_actions[] = $config['action'];
                    }
                }
            }
        }
        
        // Si no encontramos coincidencias claras, usar IA para respuesta general
        if (empty($matched_actions)) {
            return $this->handle_with_ai($original_message, $keywords, $date_context);
        }
        
        // Ordenar acciones por confianza
        if (count($matched_actions) > 1) {
            usort($matched_actions, function($a, $b) use ($confidence_scores) {
                return ($confidence_scores[$b] ?? 0) - ($confidence_scores[$a] ?? 0);
            });
            
            // Si hay múltiples acciones con alta confianza, combinar
            if (count($matched_actions) > 1 && ($confidence_scores[$matched_actions[0]] ?? 0) > 0.7) {
                return $this->get_combined_results($matched_actions, $date_context);
            }
        }
        
        // Ejecutar la acción con mayor confianza
        $response = $this->execute_action($matched_actions[0], $date_context, $normalized_message);
        
        // Agregar respuesta al historial
        $this->conversation_manager->add_message('assistant', $response['content']);
        
        return $response;
    }
    
    private function check_social_patterns($message) {
        // Verificar saludos
        foreach ($this->patterns['saludos']['patterns'] as $pattern) {
            if (strpos($message, $pattern) !== false) {
                return [
                    'type' => 'greeting',
                    'content' => $this->get_random_response('greeting_responses')
                ];
            }
        }
        
        // Verificar "¿cómo estás?"
        foreach ($this->patterns['como_estas']['patterns'] as $pattern) {
            if (strpos($message, $pattern) !== false) {
                return [
                    'type' => 'conversation',
                    'content' => $this->get_random_response('how_are_you_responses')
                ];
            }
        }
        
        // Verificar pregunta por nombre
        foreach ($this->patterns['nombre_pregunta']['patterns'] as $pattern) {
            if (strpos($message, $pattern) !== false) {
                return [
                    'type' => 'name',
                    'content' => $this->get_random_response('name_responses')
                ];
            }
        }
        
        // Verificar agradecimientos
        foreach ($this->patterns['agradecimiento']['patterns'] as $pattern) {
            if (strpos($message, $pattern) !== false) {
                return [
                    'type' => 'thanks',
                    'content' => $this->get_random_response('thanks_responses')
                ];
            }
        }
        
        // Verificar despedidas
        foreach ($this->patterns['despedida']['keywords'] as $pattern) {
            if (strpos($message, $pattern) !== false) {
                return [
                    'type' => 'farewell',
                    'content' => $this->get_random_response('farewell_responses')
                ];
            }
        }
        
        return null;
    }
    
    private function get_random_response($response_type) {
        if (isset($this->personality[$response_type])) {
            $responses = $this->personality[$response_type];
            return $responses[array_rand($responses)];
        }
        return "¡Hola! Soy FoxyAI, ¿en qué puedo ayudarte? 🦊";
    }
    
    private function handle_with_ai($message, $keywords, $date_context) {
        // Obtener contexto del usuario
        $context = $this->conversation_manager->get_user_context();
        $user_name = $this->conversation_manager->get_user_name();
        
        // Agregar personalidad al contexto
        $context['assistant_name'] = $this->personality['name'];
        $context['personality'] = $this->personality['personality_traits'];
        
        // Intentar obtener datos relevantes basados en palabras clave
        $enhanced_context = $context;
        
        // Si mencionó tareas, agregar datos de tareas
        if (array_intersect(['tareas', 'deberes', 'trabajos', 'entregas', 'actividades', 'asignaciones'], $keywords)) {
            $enhanced_context['assignments_data'] = $this->get_assignments_data();
        }
        
        // Si mencionó cuestionarios, agregar datos de quizzes
        if (array_intersect(['cuestionarios', 'quiz', 'examenes', 'pruebas', 'evaluaciones', 'tests'], $keywords)) {
            $enhanced_context['quizzes_data'] = $this->get_quizzes_data();
        }
        
        // Si mencionó foros, agregar datos de foros
        if (array_intersect(['foros', 'mensajes', 'comentarios', 'posts', 'discusiones'], $keywords)) {
            $enhanced_context['forums_data'] = $this->get_forums_data();
        }
        
        // Si mencionó urgencia, agregar datos urgentes
        if (array_intersect(['urgente', 'importante', 'critico', 'vence', 'caduca'], $keywords)) {
            $enhanced_context['urgent_data'] = $this->get_urgent_data();
        }
        
        // Si mencionó resumen, agregar datos generales
        if (array_intersect(['estado', 'resumen', 'situacion', 'progreso', 'balance'], $keywords)) {
            $enhanced_context['summary_data'] = $this->get_summary_data();
        }
        
        // Usar IA para generar respuesta con personalidad
        $ai_response = $this->ai_service->get_ai_response($message, $enhanced_context, $user_name);
        
        return [
            'type' => 'ai_response',
            'content' => $ai_response['content']
        ];
    }
    
    // Resto de métodos del código original...
    private function normalize_message($message) {
        // Remover caracteres especiales y normalizar espacios
        $message = preg_replace('/[^\w\sáéíóúñü]/i', ' ', $message);
        $message = preg_replace('/\s+/', ' ', $message);
        return trim($message);
    }
    
    private function extract_keywords($message) {
        $words = explode(' ', $message);
        $keywords = [];
        
        foreach ($words as $word) {
            $word = trim($word);
            if (strlen($word) < 2) continue;
            
            // Buscar en sinónimos
            foreach ($this->synonyms as $base_word => $variations) {
                if (in_array($word, $variations)) {
                    $keywords[] = $base_word;
                    break;
                }
            }
            
            // Agregar palabra original si no se encontró sinónimo
            if (!in_array($word, $keywords)) {
                // Buscar coincidencias parciales para palabras largas
                if (strlen($word) > 4) {
                    foreach ($this->synonyms as $base_word => $variations) {
                        foreach ($variations as $variation) {
                            if (levenshtein($word, $variation) <= 2) {
                                $keywords[] = $base_word;
                                break 2;
                            }
                        }
                    }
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
            'lunes' => 1, 'martes' => 2, 'miercoles' => 3, 'miércoles' => 3,
            'jueves' => 4, 'viernes' => 5, 'sabado' => 6, 'sábado' => 6, 'domingo' => 0
        ];
        
        foreach ($days as $day => $num) {
            if (strpos($message, $day) !== false) {
                $context['specific_date'] = $num;
                break;
            }
        }
        
        // Detectar tiempo relativo
        if (strpos($message, 'hoy') !== false) {
            $context['relative_time'] = 'today';
        } else if (strpos($message, 'mañana') !== false || strpos($message, 'manana') !== false) {
            $context['relative_time'] = 'tomorrow';
        } else if (strpos($message, 'ayer') !== false) {
            $context['relative_time'] = 'yesterday';
        } else if (strpos($message, 'esta semana') !== false) {
            $context['relative_time'] = 'this_week';
        } else if (strpos($message, 'proxima semana') !== false || strpos($message, 'próxima semana') !== false) {
            $context['relative_time'] = 'next_week';
        }
        
        // Detectar urgencia
        if (strpos($message, 'urgente') !== false || strpos($message, 'vence') !== false || strpos($message, 'importante') !== false) {
            $context['urgency'] = 'high';
        } else if (strpos($message, 'vencido') !== false || strpos($message, 'atrasado') !== false) {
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
            case 'get_calendar':
                return $this->get_calendar($date_context);
            case 'get_urgent':
                return $this->get_urgent();
            case 'get_summary':
                return $this->get_summary();
            default:
                return [
                    'type' => 'error', 
                    'content' => $this->get_random_response('confused_responses')
                ];
        }
    }
    
    private function handle_help_with_personality($message) {
        $help_content = "🦊 ¡Hola! Soy **FoxyAI**, tu asistente inteligente de Moodle. Estoy aquí para ayudarte con todo lo que necesites.\n\n";
        
        $help_content .= "🎯 **¿Qué puedo hacer por ti?**\n\n";
        $help_content .= "📝 **Gestión de Tareas:**\n";
        $help_content .= "• \"¿Qué tareas tengo?\"\n";
        $help_content .= "• \"Tareas para mañana\"\n";
        $help_content .= "• \"Actividades urgentes\"\n\n";
        
        $help_content .= "🧠 **Cuestionarios y Exámenes:**\n";
        $help_content .= "• \"Mis cuestionarios\"\n";
        $help_content .= "• \"Exámenes de esta semana\"\n";
        $help_content .= "• \"Pruebas pendientes\"\n\n";
        
        $help_content .= "💬 **Foros y Comunicación:**\n";
        $help_content .= "• \"Actividad en foros\"\n";
        $help_content .= "• \"Mensajes nuevos\"\n";
        $help_content .= "• \"Discusiones recientes\"\n\n";
        
        $help_content .= "📚 **Recursos y Materiales:**\n";
        $help_content .= "• \"Mis recursos\"\n";
        $help_content .= "• \"Archivos disponibles\"\n";
        $help_content .= "• \"Materiales del curso\"\n\n";
        
        $help_content .= "📅 **Calendario y Planificación:**\n";
        $help_content .= "• \"Mi calendario\"\n";
        $help_content .= "• \"Eventos próximos\"\n";
        $help_content .= "• \"Resumen general\"\n\n";
        
        $help_content .= "💡 **También puedes:**\n";
        $help_content .= "• Preguntarme cómo estoy\n";
        $help_content .= "• Simplemente saludarme\n";
        $help_content .= "• Pedirme ayuda específica\n";
        $help_content .= "• Usar lenguaje natural\n\n";
        
        $help_content .= "🚀 **Ejemplos de preguntas:**\n";
        $help_content .= "• \"Hola FoxyAI, ¿cómo estás?\"\n";
        $help_content .= "• \"¿Tengo algo urgente para hoy?\"\n";
        $help_content .= "• \"Muéstrame las tareas del lunes\"\n";
        $help_content .= "• \"¿Hay foros nuevos?\"\n\n";
        
        $help_content .= "✨ ¡Estoy aquí 24/7 para hacer tu experiencia en Moodle más fácil y productiva!";
        
        return [
            'type' => 'help',
            'content' => $help_content
        ];
    }
    
    // Continúo con los métodos de obtención de datos...
    
    private function get_combined_results($actions, $date_context = null) {
        $results = [];
        $total_count = 0;
        
        foreach ($actions as $action) {
            $result = $this->execute_action($action, $date_context);
            if ($result['type'] !== 'error' && isset($result['count']) && $result['count'] > 0) {
                $results[] = $result;
                $total_count += $result['count'];
            }
        }
        
        if (empty($results)) {
            $context_text = $this->get_context_text($date_context);
            $encouragement = $this->get_random_response('encouragement');
            return [
                'type' => 'success',
                'content' => "🦊 ¡Perfecto! No tienes actividades pendientes{$context_text}. {$encouragement} 🎉"
            ];
        }
        
        $context_text = $this->get_context_text($date_context);
        $combined_content = "🦊 **FoxyAI - RESUMEN COMBINADO{$context_text}** ({$total_count} elementos)\n\n";
        
        foreach ($results as $result) {
            $combined_content .= $result['content'] . "\n" . str_repeat("─", 50) . "\n\n";
        }
        
        return [
            'type' => 'combined',
            'content' => $combined_content,
            'count' => $total_count
        ];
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
                case 'overdue': return ' VENCIDAS/PERDIDAS';
            }
        }
        
        return '';
    }
    
    // Métodos para obtener datos de Moodle (mantienen la funcionalidad original)
    private function get_assignments_data() {
        try {
            $sql = "SELECT a.id, a.name, a.intro, a.duedate, c.fullname AS course_name,
                           CASE 
                               WHEN a.duedate < ? THEN 'overdue'
                               WHEN a.duedate < ? THEN 'critical'
                               WHEN a.duedate < ? THEN 'high'
                               ELSE 'normal'
                           END as priority
                    FROM {assign} a
                    JOIN {course} c ON c.id = a.course
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND a.duedate > ?
                    ORDER BY a.duedate ASC
                    LIMIT 15";
            
            return $this->db->get_records_sql($sql, [
                time(), time() + (24 * 60 * 60), time() + (3 * 24 * 60 * 60),
                $this->userid, time() - (7 * 24 * 60 * 60)
            ]) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function get_quizzes_data() {
        try {
            $sql = "SELECT q.id, q.name, q.intro, q.timeclose, c.fullname AS course_name
                    FROM {quiz} q
                    JOIN {course} c ON c.id = q.course
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND (q.timeclose = 0 OR q.timeclose > ?)
                    ORDER BY q.timeclose ASC
                    LIMIT 15";
            
            return $this->db->get_records_sql($sql, [$this->userid, time()]) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function get_forums_data() {
        try {
            $sql = "SELECT f.id, f.name, c.fullname AS course_name,
                           COUNT(fp.id) as recent_posts
                    FROM {forum} f
                    JOIN {course} c ON c.id = f.course
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    LEFT JOIN {forum_discussions} fd ON fd.forum = f.id
                    LEFT JOIN {forum_posts} fp ON fp.discussion = fd.id AND fp.created > ?
                    WHERE ue.userid = ?
                    GROUP BY f.id, f.name, c.fullname
                    HAVING COUNT(fp.id) > 0
                    ORDER BY recent_posts DESC
                    LIMIT 10";
            
            return $this->db->get_records_sql($sql, [time() - (7 * 24 * 60 * 60), $this->userid]) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function get_urgent_data() {
        try {
            $three_days = time() + (3 * 24 * 60 * 60);
            
            $sql = "SELECT a.id, a.name, a.duedate, c.fullname AS course_name, 'assignment' as type
                    FROM {assign} a
                    JOIN {course} c ON c.id = a.course
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND a.duedate BETWEEN ? AND ?
                    UNION
                    SELECT q.id, q.name, q.timeclose as duedate, c.fullname AS course_name, 'quiz' as type
                    FROM {quiz} q
                    JOIN {course} c ON c.id = q.course
                    JOIN {enrol} e ON e.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND q.timeclose BETWEEN ? AND ?
                    ORDER BY duedate ASC";
            
            return $this->db->get_records_sql($sql, [
                $this->userid, time(), $three_days,
                $this->userid, time(), $three_days
            ]) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function get_summary_data() {
        $assignments = $this->get_assignments_data();
        $quizzes = $this->get_quizzes_data();
        $urgent = $this->get_urgent_data();
        
        return [
            'assignments' => $assignments,
            'quizzes' => $quizzes,
            'urgent' => $urgent,
            'total_items' => count($assignments) + count($quizzes)
        ];
    }
    
    // Métodos del sistema original para consultas específicas (continuando...)
    private function get_assignments($date_context = null) {
        $where_conditions = ["ue.userid = ?"];
        $params = [$this->userid];
        
        // Aplicar filtros de fecha según el contexto
        if ($date_context) {
            $date_filter = $this->build_date_filter($date_context);
            if ($date_filter) {
                $where_conditions[] = $date_filter['condition'];
                $params = array_merge($params, $date_filter['params']);
            }
        } else {
            // Por defecto, solo futuras
            $where_conditions[] = "a.duedate > ?";
            $params[] = time();
        }
        
        $sql = "SELECT a.id, a.name, a.intro, a.duedate, c.fullname AS course_name, c.id AS course_id,
                       CASE 
                           WHEN a.duedate < ? THEN 'overdue'
                           WHEN a.duedate < ? THEN 'critical'
                           WHEN a.duedate < ? THEN 'high'
                           WHEN a.duedate < ? THEN 'medium'
                           ELSE 'low'
                       END as priority
                FROM {assign} a
                JOIN {course} c ON c.id = a.course
                JOIN {enrol} e ON e.courseid = c.id
                JOIN {user_enrolments} ue ON ue.enrolid = e.id
                WHERE " . implode(" AND ", $where_conditions) . "
                ORDER BY a.duedate ASC
                LIMIT 25";
        
        // Agregar parámetros para las prioridades
        $priority_params = [
            time(), // overdue
            time() + (24 * 60 * 60), // critical (1 día)
            time() + (3 * 24 * 60 * 60), // high (3 días)
            time() + (7 * 24 * 60 * 60)  // medium (1 semana)
        ];
        
        $all_params = array_merge($priority_params, $params);
        $assignments = $this->db->get_records_sql($sql, $all_params);
        
        if (empty($assignments)) {
            $context_text = $this->get_context_text($date_context);
            $encouragement = $this->get_random_response('encouragement');
            return [
                'type' => 'success',
                'content' => "🦊 ¡Genial! No tienes tareas pendientes{$context_text}. {$encouragement} 🎉",
                'count' => 0
            ];
        }
        
        $context_text = $this->get_context_text($date_context);
        $content = "🦊 **FoxyAI - Tareas Pendientes{$context_text}** (" . count($assignments) . "):\n\n";
        
        // Agrupar por prioridad
        $grouped = [];
        foreach ($assignments as $assignment) {
            $grouped[$assignment->priority][] = $assignment;
        }
        
        $priority_order = ['overdue', 'critical', 'high', 'medium', 'low'];
        $priority_icons = [
            'overdue' => '💀',
            'critical' => '🔥',
            'high' => '⚡',
            'medium' => '⚠️',
            'low' => '📋'
        ];
        $priority_names = [
            'overdue' => 'VENCIDAS',
            'critical' => 'CRÍTICAS',
            'high' => 'URGENTES',
            'medium' => 'IMPORTANTES',
            'low' => 'NORMALES'
        ];
        
        foreach ($priority_order as $priority) {
            if (isset($grouped[$priority])) {
                $icon = $priority_icons[$priority];
                $name = $priority_names[$priority];
                $content .= "{$icon} **{$name}** (" . count($grouped[$priority]) . "):\n";
                
                foreach ($grouped[$priority] as $assignment) {
                    $due_date = date('d/m/Y H:i', $assignment->duedate);
                    $time_left = $this->calculate_time_left($assignment->duedate);
                    
                    $content .= "• **{$assignment->name}**\n";
                    $content .= "  📚 Curso: {$assignment->course_name}\n";
                    $content .= "  📅 Vence: {$due_date}\n";
                    $content .= "  ⏰ {$time_left}\n";
                    $content .= "  🔗 [Ver tarea](/mod/assign/view.php?id={$assignment->id})\n\n";
                }
                $content .= "\n";
            }
        }
        
        // Agregar mensaje motivacional
        $encouragement = $this->get_random_response('encouragement');
        $content .= "💪 {$encouragement} Organiza tu tiempo y ¡todo saldrá perfecto!";
        
        return [
            'type' => 'assignments',
            'content' => $content,
            'count' => count($assignments)
        ];
    }
    
    private function get_quizzes($date_context = null) {
        $where_conditions = ["ue.userid = ?"];
        $params = [$this->userid];
        
        if ($date_context) {
            $date_filter = $this->build_date_filter($date_context, 'q.timeclose');
            if ($date_filter) {
                $where_conditions[] = $date_filter['condition'];
                $params = array_merge($params, $date_filter['params']);
            }
        } else {
            $where_conditions[] = "(q.timeclose = 0 OR q.timeclose > ?)";
            $params[] = time();
        }
        
        $sql = "SELECT q.id, q.name, q.intro, q.timeclose, c.fullname AS course_name, c.id AS course_id,
                       CASE 
                           WHEN q.timeclose > 0 AND q.timeclose < ? THEN 'overdue'
                           WHEN q.timeclose > 0 AND q.timeclose < ? THEN 'critical'
                           WHEN q.timeclose > 0 AND q.timeclose < ? THEN 'high'
                           WHEN q.timeclose > 0 AND q.timeclose < ? THEN 'medium'
                           ELSE 'low'
                       END as priority
                FROM {quiz} q
                JOIN {course} c ON c.id = q.course
                JOIN {enrol} e ON e.courseid = c.id
                JOIN {user_enrolments} ue ON ue.enrolid = e.id
                WHERE " . implode(" AND ", $where_conditions) . "
                ORDER BY q.timeclose ASC
                LIMIT 25";
        
        $priority_params = [
            time(),
            time() + (24 * 60 * 60),
            time() + (3 * 24 * 60 * 60),
            time() + (7 * 24 * 60 * 60)
        ];
        
        $all_params = array_merge($priority_params, $params);
        $quizzes = $this->db->get_records_sql($sql, $all_params);
        
        if (empty($quizzes)) {
            $context_text = $this->get_context_text($date_context);
            return [
                'type' => 'success',
                'content' => "🦊 ¡Perfecto! No tienes cuestionarios pendientes{$context_text}. 😊",
                'count' => 0
            ];
        }
        
        $context_text = $this->get_context_text($date_context);
        $content = "🦊 **FoxyAI - Cuestionarios Disponibles{$context_text}** (" . count($quizzes) . "):\n\n";
        
        // Agrupar por prioridad
        $grouped = [];
        foreach ($quizzes as $quiz) {
            $grouped[$quiz->priority][] = $quiz;
        }
        
        $priority_order = ['overdue', 'critical', 'high', 'medium', 'low'];
        $priority_icons = [
            'overdue' => '💀',
            'critical' => '🔥',
            'high' => '⚡',
            'medium' => '⚠️',
            'low' => '📋'
        ];
        
        foreach ($priority_order as $priority) {
            if (isset($grouped[$priority])) {
                $icon = $priority_icons[$priority];
                $content .= "{$icon} **" . strtoupper($priority) . "** (" . count($grouped[$priority]) . "):\n";
                
                foreach ($grouped[$priority] as $quiz) {
                    $content .= "• **{$quiz->name}**\n";
                    $content .= "  📚 Curso: {$quiz->course_name}\n";
                    
                    if ($quiz->timeclose > 0) {
                        $close_date = date('d/m/Y H:i', $quiz->timeclose);
                        $time_left = $this->calculate_time_left($quiz->timeclose);
                        $content .= "  📅 Cierra: {$close_date}\n";
                        $content .= "  ⏰ {$time_left}\n";
                    } else {
                        $content .= "  📅 Sin fecha límite\n";
                    }
                    
                    $content .= "  🔗 [Hacer quiz](/mod/quiz/view.php?id={$quiz->id})\n\n";
                }
                $content .= "\n";
            }
        }
        
        return [
            'type' => 'quizzes',
            'content' => $content,
            'count' => count($quizzes)
        ];
    }
    
    private function get_forums($date_context = null) {
        $where_conditions = ["ue.userid = ?"];
        $params = [$this->userid];
        
        // Filtro de tiempo para mensajes recientes
        $time_filter = time() - (7 * 24 * 60 * 60); // última semana por defecto
        
        if ($date_context && $date_context['relative_time']) {
            switch ($date_context['relative_time']) {
                case 'today':
                    $time_filter = strtotime('today');
                    break;
                case 'tomorrow':
                    $time_filter = strtotime('tomorrow');
                    break;
                case 'this_week':
                    $time_filter = strtotime('monday this week');
                    break;
                case 'next_week':
                    $time_filter = strtotime('monday next week');
                    break;
            }
        }
        
        $where_conditions[] = "fp.created > ?";
        $params[] = $time_filter;
        
        $sql = "SELECT f.id, f.name, f.intro, c.fullname AS course_name, c.id AS course_id,
                       COUNT(fp.id) as unread_posts,
                       MAX(fp.created) as last_post_time
                FROM {forum} f
                JOIN {course} c ON c.id = f.course
                JOIN {enrol} e ON e.courseid = c.id
                JOIN {user_enrolments} ue ON ue.enrolid = e.id
                LEFT JOIN {forum_discussions} fd ON fd.forum = f.id
                LEFT JOIN {forum_posts} fp ON fp.discussion = fd.id
                WHERE " . implode(" AND ", $where_conditions) . "
                GROUP BY f.id, f.name, f.intro, c.fullname, c.id
                HAVING COUNT(fp.id) > 0
                ORDER BY unread_posts DESC, last_post_time DESC
                LIMIT 20";
        
        $forums = $this->db->get_records_sql($sql, $params);
        
        if (empty($forums)) {
            $context_text = $this->get_context_text($date_context);
            return [
                'type' => 'success',
                'content' => "🦊 No hay actividad reciente en foros{$context_text}. 😌",
                'count' => 0
            ];
        }
        
        $context_text = $this->get_context_text($date_context);
        $content = "🦊 **FoxyAI - Actividad en Foros{$context_text}** (" . count($forums) . "):\n\n";
        
        foreach ($forums as $forum) {
            $last_post = date('d/m/Y H:i', $forum->last_post_time);
            $content .= "• **{$forum->name}**\n";
            $content .= "  📚 Curso: {$forum->course_name}\n";
            $content .= "  📊 Mensajes: {$forum->unread_posts}\n";
            $content .= "  ⏰ Último: {$last_post}\n";
            $content .= "  🔗 [Ver foro](/mod/forum/view.php?id={$forum->id})\n\n";
        }
        
        return [
            'type' => 'forums',
            'content' => $content,
            'count' => count($forums)
        ];
    }
    
    private function get_resources($date_context = null) {
        $where_conditions = ["ue.userid = ?"];
        $params = [$this->userid];
        
        $sql = "SELECT r.id, r.name, r.intro, c.fullname AS course_name, c.id AS course_id,
                       'resource' as type, r.timemodified
                FROM {resource} r
                JOIN {course} c ON c.id = r.course
                JOIN {enrol} e ON e.courseid = c.id
                JOIN {user_enrolments} ue ON ue.enrolid = e.id
                WHERE " . implode(" AND ", $where_conditions) . "
                
                UNION
                
                SELECT u.id, u.name, u.intro, c.fullname AS course_name, c.id AS course_id,
                       'url' as type, u.timemodified
                FROM {url} u
                JOIN {course} c ON c.id = u.course
                JOIN {enrol} e ON e.courseid = c.id
                JOIN {user_enrolments} ue ON ue.enrolid = e.id
                WHERE " . implode(" AND ", $where_conditions) . "
                
                ORDER BY timemodified DESC
                LIMIT 25";
        
        $all_params = array_merge($params, $params); // Para ambas consultas
        $resources = $this->db->get_records_sql($sql, $all_params);
        
        if (empty($resources)) {
            return [
                'type' => 'success',
                'content' => '🦊 No hay recursos adicionales disponibles. 📚',
                'count' => 0
            ];
        }
        
        $content = '🦊 **FoxyAI - Recursos Disponibles** (' . count($resources) . '):\n\n';
        
        // Agrupar por curso
        $grouped = [];
        foreach ($resources as $resource) {
            $grouped[$resource->course_name][] = $resource;
        }
        
        foreach ($grouped as $course => $course_resources) {
            $content .= "📚 **{$course}** (" . count($course_resources) . "):\n";
            
            foreach ($course_resources as $resource) {
                $type_icon = $resource->type === 'resource' ? '📄' : '🔗';
                $modified = date('d/m/Y', $resource->timemodified);
                
                $content .= "  • {$type_icon} **{$resource->name}**\n";
                $content .= "    📅 Modificado: {$modified}\n";
                $content .= "    🔗 [Ver recurso](/mod/{$resource->type}/view.php?id={$resource->id})\n\n";
            }
            $content .= "\n";
        }
        
        return [
            'type' => 'resources',
            'content' => $content,
            'count' => count($resources)
        ];
    }
    
    private function get_courses() {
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
                'content' => '🦊 No tienes cursos registrados actualmente.',
                'count' => 0
            ];
        }
        
        $content = '🦊 **FoxyAI - Mis Cursos** (' . count($courses) . '):\n\n';
        
        foreach ($courses as $course) {
            $enrollment_date = date('d/m/Y', $course->timestart);
            $content .= "• **{$course->fullname}**\n";
            $content .= "  📝 Código: {$course->shortname}\n";
            $content .= "  📅 Inscrito: {$enrollment_date}\n";
            $content .= "  📋 Tareas pendientes: {$course->assignment_count}\n";
            $content .= "  🧠 Cuestionarios: {$course->quiz_count}\n";
            $content .= "  🔗 [Ver curso](/course/view.php?id={$course->id})\n\n";
        }
        
        return [
            'type' => 'courses',
            'content' => $content,
            'count' => count($courses)
        ];
    }
    
    private function get_calendar($date_context = null) {
        $where_conditions = [];
        $params = [$this->userid, $this->userid];
        
        if ($date_context) {
            $date_filter = $this->build_date_filter($date_context, 'e.timestart');
            if ($date_filter) {
                $where_conditions[] = $date_filter['condition'];
                $params = array_merge($params, $date_filter['params']);
            }
        } else {
            $where_conditions[] = "e.timestart > ?";
            $params[] = time();
        }
        
        $where_clause = empty($where_conditions) ? "" : "AND " . implode(" AND ", $where_conditions);
        
        $sql = "SELECT e.id, e.name, e.timestart, e.timeduration, c.fullname AS course,
                       CASE 
                           WHEN e.timestart < ? THEN 'overdue'
                           WHEN e.timestart < ? THEN 'critical'
                           WHEN e.timestart < ? THEN 'high'
                           ELSE 'normal'
                       END as priority
                FROM {event} e
                LEFT JOIN {course} c ON c.id = e.courseid
                WHERE (e.userid = ? OR e.courseid IN (
                    SELECT DISTINCT c.id FROM {course} c
                    JOIN {enrol} en ON en.courseid = c.id
                    JOIN {user_enrolments} ue ON ue.enrolid = en.id
                    WHERE ue.userid = ?
                ))
                {$where_clause}
                ORDER BY e.timestart ASC
                LIMIT 15";
        
        $priority_params = [
            time(),
            time() + (24 * 60 * 60),
            time() + (3 * 24 * 60 * 60)
        ];
        
        $all_params = array_merge($priority_params, $params);
        $events = $this->db->get_records_sql($sql, $all_params);
        
        if (empty($events)) {
            $context_text = $this->get_context_text($date_context);
            return [
                'type' => 'success',
                'content' => "🦊 No tienes eventos próximos{$context_text}. 😊",
                'count' => 0
            ];
        }
        
        $context_text = $this->get_context_text($date_context);
        $content = "🦊 **FoxyAI - Próximos Eventos{$context_text}** (" . count($events) . "):\n\n";
        
        foreach ($events as $event) {
            $date = date('d/m/Y H:i', $event->timestart);
            $course_info = $event->course ? " ({$event->course})" : '';
            $time_left = $this->calculate_time_left($event->timestart);
            
            $priority_icon = $event->priority === 'critical' ? '🔥' : 
                           ($event->priority === 'high' ? '⚡' : '📅');
            
            $content .= "• {$priority_icon} **{$event->name}**{$course_info}\n";
            $content .= "  📅 {$date}\n";
            $content .= "  ⏰ {$time_left}\n\n";
        }
        
        return [
            'type' => 'calendar',
            'content' => $content,
            'count' => count($events)
        ];
    }
    
    private function get_urgent() {
        $urgent_items = [];
        
        // Tareas urgentes (próximas 3 días)
        $sql = "SELECT a.id, a.name, a.duedate, c.fullname AS course_name, 'assignment' as type,
                       CASE 
                           WHEN a.duedate < ? THEN 'overdue'
                           WHEN a.duedate < ? THEN 'critical'
                           ELSE 'high'
                       END as priority
                FROM {assign} a
                JOIN {course} c ON c.id = a.course
                JOIN {enrol} e ON e.courseid = c.id
                JOIN {user_enrolments} ue ON ue.enrolid = e.id
                WHERE ue.userid = ? AND a.duedate BETWEEN ? AND ?
                ORDER BY a.duedate ASC";
        
        $three_days = time() + (3 * 24 * 60 * 60);
        $urgent_assignments = $this->db->get_records_sql($sql, [
            time(), time() + (24 * 60 * 60), $this->userid, time() - (24 * 60 * 60), $three_days
        ]);
        
        foreach ($urgent_assignments as $item) {
            $urgent_items[] = $item;
        }
        
        // Quizzes urgentes
        $sql = "SELECT q.id, q.name, q.timeclose as duedate, c.fullname AS course_name, 'quiz' as type,
                       CASE 
                           WHEN q.timeclose < ? THEN 'overdue'
                           WHEN q.timeclose < ? THEN 'critical'
                           ELSE 'high'
                       END as priority
                FROM {quiz} q
                JOIN {course} c ON c.id = q.course
                JOIN {enrol} e ON e.courseid = c.id
                JOIN {user_enrolments} ue ON ue.enrolid = e.id
                WHERE ue.userid = ? AND q.timeclose BETWEEN ? AND ?
                ORDER BY q.timeclose ASC";
        
        $urgent_quizzes = $this->db->get_records_sql($sql, [
            time(), time() + (24 * 60 * 60), $this->userid, time() - (24 * 60 * 60), $three_days
        ]);
        
        foreach ($urgent_quizzes as $item) {
            $urgent_items[] = $item;
        }
        
        if (empty($urgent_items)) {
            $encouragement = $this->get_random_response('encouragement');
            return [
                'type' => 'success',
                'content' => "🦊 ¡Excelente! No tienes actividades urgentes en los próximos 3 días. {$encouragement} 🎉",
                'count' => 0
            ];
        }
        
        $content = '🦊 **FoxyAI - ACTIVIDADES URGENTES** (' . count($urgent_items) . '):\n\n';
        
        // Agrupar por prioridad
        $grouped = [];
        foreach ($urgent_items as $item) {
            $grouped[$item->priority][] = $item;
        }
        
        $priority_order = ['overdue', 'critical', 'high'];
        $priority_icons = [
            'overdue' => '💀',
            'critical' => '🔥',
            'high' => '⚡'
        ];
        $priority_names = [
            'overdue' => 'VENCIDAS',
            'critical' => 'CRÍTICAS (24h)',
            'high' => 'URGENTES (3 días)'
        ];
        
        foreach ($priority_order as $priority) {
            if (isset($grouped[$priority])) {
                $icon = $priority_icons[$priority];
                $name = $priority_names[$priority];
                $content .= "{$icon} **{$name}** (" . count($grouped[$priority]) . "):\n";
                
                foreach ($grouped[$priority] as $item) {
                    $due_date = date('d/m/Y H:i', $item->duedate);
                    $time_left = $this->calculate_time_left($item->duedate);
                    $type_emoji = $item->type === 'assignment' ? '📝' : '🧠';
                    
                    $content .= "• {$type_emoji} **{$item->name}**\n";
                    $content .= "  📚 Curso: {$item->course_name}\n";
                    $content .= "  📅 Vence: {$due_date}\n";
                    $content .= "  ⚡ {$time_left}\n\n";
                }
                $content .= "\n";
            }
        }
        
        return [
            'type' => 'urgent',
            'content' => $content,
            'count' => count($urgent_items)
        ];
    }
    
    private function get_summary() {
        $summary = [];
        
        // Contar tareas por prioridad
        $sql = "SELECT 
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
        
        $assignment_stats = $this->db->get_record_sql($sql, [
            $now, $now, $one_day, $one_day, $three_days, $three_days, $this->userid
        ]);
        
        // Contar quizzes
        $quiz_count = $this->db->count_records_sql(
            "SELECT COUNT(*) FROM {quiz} q
             JOIN {enrol} e ON e.courseid = q.course
             JOIN {user_enrolments} ue ON ue.enrolid = e.id
             WHERE ue.userid = ? AND (q.timeclose = 0 OR q.timeclose > ?)",
            [$this->userid, time()]
        );
        
        // Contar cursos
        $courses_count = $this->db->count_records_sql(
            "SELECT COUNT(*) FROM {course} c
             JOIN {enrol} e ON e.courseid = c.id
             JOIN {user_enrolments} ue ON ue.enrolid = e.id
             WHERE ue.userid = ? AND c.visible = 1 AND c.id > 1",
            [$this->userid]
        );
        
        $total_assignments = $assignment_stats->overdue + $assignment_stats->critical + 
                           $assignment_stats->high + $assignment_stats->normal;
        
        $content = "🦊 **FoxyAI - RESUMEN GENERAL**\n\n";
        $content .= "🎓 Cursos activos: **{$courses_count}**\n\n";
        
        $content .= "📝 **Tareas** (Total: **{$total_assignments}**):\n";
        if ($assignment_stats->overdue > 0) {
            $content .= "  💀 Vencidas: **{$assignment_stats->overdue}**\n";
        }
        if ($assignment_stats->critical > 0) {
            $content .= "  🔥 Críticas (24h): **{$assignment_stats->critical}**\n";
        }
        if ($assignment_stats->high > 0) {
            $content .= "  ⚡ Urgentes (3 días): **{$assignment_stats->high}**\n";
        }
        if ($assignment_stats->normal > 0) {
            $content .= "  📋 Normales: **{$assignment_stats->normal}**\n";
        }
        
        $content .= "\n🧠 Cuestionarios disponibles: **{$quiz_count}**\n\n";
        
        // Recomendaciones inteligentes con personalidad
        if ($assignment_stats->overdue > 0) {
            $content .= "🚨 **¡ATENCIÓN!** Tienes tareas vencidas que requieren acción inmediata.\n";
            $content .= "💡 Escribe \"tareas vencidas\" para verlas.\n\n";
        } else if ($assignment_stats->critical > 0) {
            $content .= "⚠️ **¡IMPORTANTE!** Tienes tareas que vencen en las próximas 24 horas.\n";
            $content .= "💡 Escribe \"tareas críticas\" para priorizarlas.\n\n";
        } else if ($assignment_stats->high > 0) {
            $content .= "📌 Tienes tareas que vencen en los próximos 3 días.\n";
            $content .= "💡 Escribe \"tareas urgentes\" para organizarte.\n\n";
        } else if ($total_assignments > 0) {
            $content .= "✅ ¡Buen trabajo! Tus tareas están bajo control.\n";
            $content .= "💡 Escribe \"tareas para la próxima semana\" para planificar.\n\n";
        } else {
            $encouragement = $this->get_random_response('encouragement');
            $content .= "🎉 ¡Fantástico! Estás al día con todas tus actividades. {$encouragement}\n\n";
        }
        
        $content .= "💬 **Comandos útiles**:\n";
        $content .= "• \"¿Qué tengo para mañana?\"\n";
        $content .= "• \"Foros de esta semana\"\n";
        $content .= "• \"Actividades urgentes\"\n";
        $content .= "• \"Resumen del lunes\"\n\n";
        
        $content .= "🦊 ¡Siempre estoy aquí para ayudarte! Pregúntame lo que necesites.";
        
        return [
            'type' => 'summary',
            'content' => $content,
            'count' => $total_assignments + $quiz_count
        ];
    }
    
    private function build_date_filter($date_context, $date_field = 'a.duedate') {
        if (!$date_context) return null;
        
        $condition = "";
        $params = [];
        
        if ($date_context['urgency'] === 'overdue') {
            $condition = "{$date_field} < ?";
            $params[] = time();
        } else if ($date_context['relative_time']) {
            switch ($date_context['relative_time']) {
                case 'today':
                    $start = strtotime('today');
                    $end = strtotime('tomorrow') - 1;
                    $condition = "{$date_field} BETWEEN ? AND ?";
                    $params = [$start, $end];
                    break;
                    
                case 'tomorrow':
                    $start = strtotime('tomorrow');
                    $end = strtotime('+2 days') - 1;
                    $condition = "{$date_field} BETWEEN ? AND ?";
                    $params = [$start, $end];
                    break;
                    
                case 'this_week':
                    $start = strtotime('monday this week');
                    $end = strtotime('sunday this week') + 86399;
                    $condition = "{$date_field} BETWEEN ? AND ?";
                    $params = [$start, $end];
                    break;
                    
                case 'next_week':
                    $start = strtotime('monday next week');
                    $end = strtotime('sunday next week') + 86399;
                    $condition = "{$date_field} BETWEEN ? AND ?";
                    $params = [$start, $end];
                    break;
            }
        } else if ($date_context['specific_date'] !== null) {
            // Buscar el próximo día de la semana especificado
            $target_day = $date_context['specific_date'];
            $current_day = date('w');
            
            if ($target_day <= $current_day) {
                $days_ahead = 7 - ($current_day - $target_day);
            } else {
                $days_ahead = $target_day - $current_day;
            }
            
            $target_date = strtotime("+{$days_ahead} days");
            $start = strtotime('midnight', $target_date);
            $end = $start + 86399;
            
            $condition = "{$date_field} BETWEEN ? AND ?";
            $params = [$start, $end];
        }
        
        if ($condition) {
            return [
                'condition' => $condition,
                'params' => $params
            ];
        }
        
        return null;
    }
    
    private function calculate_time_left($timestamp) {
        $diff = $timestamp - time();
        
        if ($diff < 0) {
            $days = abs(floor($diff / 86400));
            $hours = abs(floor(($diff % 86400) / 3600));
            if ($days > 0) {
                return "💀 Vencido hace {$days} días";
            } else {
                return "💀 Vencido hace {$hours} horas";
            }
        } else if ($diff < 3600) {
            $minutes = floor($diff / 60);
            return "🔥 {$minutes} minutos";
        } else if ($diff < 86400) {
            $hours = floor($diff / 3600);
            return "⚡ {$hours} horas";
        } else if ($diff < 604800) {
            $days = floor($diff / 86400);
            return "📅 {$days} días";
        } else {
            $weeks = floor($diff / 604800);
            return "📆 {$weeks} semanas";
        }
    }
    
    public function get_quick_actions() {
        return [
            '🦊 ¡Hola FoxyAI! ¿Cómo estás?',
            '📝 ¿Qué tareas tengo pendientes?',
            '🧠 Mis cuestionarios disponibles',
            '💬 Actividad reciente en foros',
            '⚡ ¿Hay algo urgente?',
            '📊 Dame un resumen general'
        ];
    }
    
    public function clear_conversation() {
        $this->conversation_manager->clear_conversation();
    }
}