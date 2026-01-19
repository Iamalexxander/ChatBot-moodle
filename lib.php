<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Chillo AI - Chatbot Inteligente para Moodle
 * 
 * Este plugin añade un asistente virtual inteligente (Chillo AI)
 * que ayuda a los estudiantes con sus actividades académicas.
 * 
 * @package    local_chatbot
 * @copyright  2025 Instituto Tecnológico Traversari
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Extender la navegación para incluir el chatbot flotante
 * 
 * @param global_navigation $navigation
 */
function local_chatbot_extend_navigation(global_navigation $navigation) {
    global $PAGE, $USER, $CFG;
    
    // Solo mostrar si el usuario está logueado y no es invitado
    if (!isloggedin() || isguestuser()) {
        return;
    }
    
    // EXCLUIR completamente la página del chatbot para evitar recursión
    if ($PAGE->url && (
        $PAGE->url->get_path() === '/local/chatbot/index.php' ||
        strpos($PAGE->url->get_path(), '/local/chatbot/') !== false
    )) {
        return;
    }
    
    // También verificar por el pagelayout o contexto específico del chatbot
    if (strpos($PAGE->pagetype, 'local-chatbot') === 0) {
        return;
    }
    
    // Lista de páginas donde mostrar Chillo AI
    $allowed_pages = [
        'my-index',              // Dashboard principal
        'course-view-',          // Vista de cursos
        'mod-',                  // Módulos (tareas, foros, etc.)
        'grade-',                // Calificaciones
        'calendar-',             // Calendario
        'user-profile',          // Perfil de usuario
        'site-index',            // Página principal del sitio
        'dashboard',             // Dashboard alternativo
        'blocks-',               // Bloques
        'message-',              // Mensajes
        'badges-'                // Insignias
    ];
    
    $current_page = $PAGE->pagetype;
    $show_button = false;
    
    foreach ($allowed_pages as $allowed) {
        if (strpos($current_page, $allowed) === 0) {
            $show_button = true;
            break;
        }
    }
    
    // También mostrar en dashboard y área personal
    if ($PAGE->pagelayout === 'mydashboard' || 
        $PAGE->pagelayout === 'standard' || 
        $PAGE->pagelayout === 'course') {
        $show_button = true;
    }
    
    if ($show_button) {
        // Cargar CSS con alta prioridad
        $PAGE->requires->css('/local/chatbot/styles/floating_chatbot.css');
        
        // Cargar JavaScript sin defer para ejecución inmediata
        $PAGE->requires->js('/local/chatbot/js/floating_chatbot.js', false);
        
        // Agregar variables JavaScript necesarias
        $PAGE->requires->js_init_code("
            window.MOODLE_BASE_URL = '" . $CFG->wwwroot . "';
            window.CHILLO_AI_ENABLED = true;
            window.CHILLO_AI_VERSION = '2.0.0';
            console.log('Chillo AI loaded for page: " . addslashes($current_page) . "');
        ");
    }
}

/**
 * Hook antes del footer para inyectar meta tags y estilos inline
 * 
 * @return string HTML content
 */
function local_chatbot_before_footer() {
    global $PAGE, $USER, $CFG;
    
    // Solo mostrar si el usuario está logueado
    if (!isloggedin() || isguestuser()) {
        return '';
    }
    
    // EXCLUIR completamente la página del chatbot
    if ($PAGE->url && (
        $PAGE->url->get_path() === '/local/chatbot/index.php' ||
        strpos($PAGE->url->get_path(), '/local/chatbot/') !== false
    )) {
        return '';
    }
    
    // También verificar por el pagelayout
    if (strpos($PAGE->pagetype, 'local-chatbot') === 0) {
        return '';
    }
    
    // Lista de páginas donde mostrar el botón
    $allowed_pages = [
        'my-index',
        'course-view-',
        'mod-',
        'grade-',
        'calendar-',
        'user-profile',
        'site-index',
        'dashboard',
        'blocks-',
        'message-',
        'badges-'
    ];
    
    $current_page = $PAGE->pagetype;
    $show_button = false;
    
    foreach ($allowed_pages as $allowed) {
        if (strpos($current_page, $allowed) === 0) {
            $show_button = true;
            break;
        }
    }
    
    if ($PAGE->pagelayout === 'mydashboard' || 
        $PAGE->pagelayout === 'standard' || 
        $PAGE->pagelayout === 'course') {
        $show_button = true;
    }
    
    if (!$show_button) {
        return '';
    }
    
    // Agregar meta tag con la URL base y CSS inline para asegurar visibilidad
    return '
    <meta name="moodle-base" content="' . $CFG->wwwroot . '">
    <meta name="chillo-ai-version" content="2.0.0">
    
    <!-- Chillo AI - Estilos de emergencia para asegurar visibilidad -->
    <style>
    /* Asegurar visibilidad del chatbot */
    #floating-chatbot-container {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        position: fixed !important;
        bottom: 25px !important;
        right: 25px !important;
        z-index: 9999999 !important;
    }
    
    .floating-chatbot-button {
        display: flex !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    /* Preloader para chillo.png */
    .chatbot-icon-img,
    .chatbot-avatar-img {
        image-rendering: -webkit-optimize-contrast;
        image-rendering: crisp-edges;
    }
    </style>
    
    <!-- Chillo AI - Scripts de inicialización -->
    <script>
    // Asegurar que Chillo AI se inicialice correctamente
    document.addEventListener("DOMContentLoaded", function() {
        console.log("DOM loaded - Chillo AI should initialize");
        
        // Verificar si el chatbot está visible
        setTimeout(function() {
            var container = document.getElementById("floating-chatbot-container");
            if (container) {
                console.log("✅ Chillo AI container found");
                
                // Precargar imagen de robot
                var robotImg = new Image();
                robotImg.src = "' . $CFG->wwwroot . '/local/chatbot/pix/chillo.png";
                robotImg.onload = function() {
                    console.log("✅ chillo.png loaded successfully");
                };
                robotImg.onerror = function() {
                    console.error("❌ Failed to load chillo.png");
                };
            } else {
                console.warn("⚠️ Chillo AI container not found");
            }
        }, 1000);
    });
    
    // Debug helper global
    window.chilloAIDebug = function() {
        console.log("=== CHILLO AI DEBUG ===");
        console.log("Base URL:", "' . $CFG->wwwroot . '");
        console.log("Current page:", "' . addslashes($current_page) . '");
        console.log("User ID:", ' . $USER->id . ');
        console.log("Container exists:", !!document.getElementById("floating-chatbot-container"));
        console.log("Button exists:", !!document.getElementById("floating-chatbot-btn"));
        
        if (typeof window.debugChilloAI === "function") {
            window.debugChilloAI();
        }
    };
    </script>';
}

/**
 * Hook antes de enviar headers HTTP
 */
function local_chatbot_before_http_headers() {
    global $PAGE, $CFG;
    
    // Agregar la URL base como variable JavaScript global
    if (isloggedin() && !isguestuser()) {
        $PAGE->requires->js_init_code("
            window.MOODLE_BASE_URL = '" . $CFG->wwwroot . "';
            window.CHILLO_AI_DEBUG = " . (debugging() ? 'true' : 'false') . ";
        ");
    }
}

/**
 * Servir archivos del plugin
 * 
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function local_chatbot_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {
    // Verificar contexto
    if ($context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }
    
    // Verificar login
    require_login();
    
    // Servir archivo
    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = "/$context->id/local_chatbot/$filearea/$relativepath";
    
    $file = $fs->get_file_by_hash(sha1($fullpath));
    
    if (!$file || $file->is_directory()) {
        return false;
    }
    
    send_stored_file($file, 86400, 0, $forcedownload, $options);
}

/**
 * Invalida caché cuando se crea un curso.
 */
function local_chatbot_invalidate_course_cache(\core\event\course_created $event) {
    \core_cache\helper::purge_by_event('changesincourse');
}

/**
 * Invalida caché cuando se crea o actualiza un enrolment.
 */
function local_chatbot_invalidate_enrolment_cache($event) {  // Cubre tanto created como updated
    \core_cache\helper::purge_by_event('changesincourseenrolments');
}

/**
 * Invalida caché cuando se crea un módulo en un curso.
 */
function local_chatbot_invalidate_module_cache(\core\event\course_module_created $event) {
    \core_cache\helper::purge_by_event('changesincourse');
    \core_cache\helper::purge_by_event('changesincompletion');
}