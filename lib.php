<?php
defined('MOODLE_INTERNAL') || die();

function local_chatbot_extend_navigation(global_navigation $navigation) {
    global $PAGE, $USER, $CFG;
    
    // Solo mostrar si el usuario está logueado
    if (!isloggedin() || isguestuser()) {
        return;
    }
    
    // EXCLUIR completamente la página del chatbot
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
    
    // Lista de páginas donde mostrar el botón
    $allowed_pages = [
        'my-index',
        'course-view-',
        'mod-',
        'grade-',
        'calendar-',
        'user-profile',
        'site-index',
        'dashboard'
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
    if ($PAGE->pagelayout === 'mydashboard' || $PAGE->pagelayout === 'standard') {
        $show_button = true;
    }
    
    if ($show_button) {
        // Cargar CSS con alta prioridad
        $PAGE->requires->css('/local/chatbot/styles/floating_chatbot.css');
        
        // Cargar JS sin defer para ejecución inmediata
        $PAGE->requires->js('/local/chatbot/js/floating_chatbot.js', false);
        
        // Agregar variables JavaScript necesarias
        $PAGE->requires->js_init_code("
            window.MOODLE_BASE_URL = '" . $CFG->wwwroot . "';
            window.CHATBOT_ENABLED = true;
            console.log('Chatbot resources loaded for page: " . $current_page . "');
        ");
    }
}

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
    
    // También verificar por el pagelayout o contexto específico del chatbot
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
        'dashboard'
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
    if ($PAGE->pagelayout === 'mydashboard' || $PAGE->pagelayout === 'standard') {
        $show_button = true;
    }
    
    if (!$show_button) {
        return '';
    }
    
    // Agregar meta tag con la URL base y CSS inline para asegurar visibilidad
    return '
    <meta name="moodle-base" content="' . $CFG->wwwroot . '">
    <style>
    /* Asegurar visibilidad del chatbot */
    #floating-chatbot-container {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        position: fixed !important;
        bottom: 30px !important;
        right: 30px !important;
        z-index: 9999999 !important;
    }
    .floating-chatbot-button {
        display: flex !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    </style>
    <script>
    // Asegurar que el chatbot se inicialice
    document.addEventListener("DOMContentLoaded", function() {
        console.log("DOM loaded, chatbot should initialize");
        if (typeof window.reinitChatbot === "function") {
            setTimeout(window.reinitChatbot, 1000);
        }
    });
    </script>';
}

function local_chatbot_before_http_headers() {
    global $PAGE, $CFG;
    
    // Agregar la URL base como variable JavaScript global
    if (isloggedin() && !isguestuser()) {
        $PAGE->requires->js_init_code("
            window.MOODLE_BASE_URL = '" . $CFG->wwwroot . "';
            window.CHATBOT_DEBUG = true;
        ");
    }
}