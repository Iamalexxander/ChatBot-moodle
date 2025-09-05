<?php
require_once('../../config.php');
require_login();

$PAGE->set_url('/local/chatbot/index.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_title('AI Chatbot - Asistente Inteligente');
$PAGE->set_pagelayout('standard');

// Cargar CSS y JS
$PAGE->requires->css('/local/chatbot/styles/new_chatbot.css');
$PAGE->requires->css('/local/chatbot/styles/chat_interface.css');
$PAGE->requires->js('/local/chatbot/js/chatbot_interface.js');

echo $OUTPUT->header();

echo '<div class="cyberpunk-overlay"></div>';
echo '<div class="grid-background"></div>';

echo '<div class="chatbot-container">';
echo '<div class="hologram-effect"></div>';

echo '<div class="chatbot-header">
        <div class="robot-container">
            <img src="'.$CFG->wwwroot.'/local/chatbot/pix/robot.png" alt="AI Assistant" class="robot-avatar" />
            <div class="pulse-ring"></div>
            <div class="pulse-ring-2"></div>
        </div>
        <div class="header-text">
            <h1 class="neon-text">🤖 AI CHATBOT</h1>
            <div class="subtitle">Asistente Inteligente Conversacional</div>
            <div class="status-indicator">
                <span class="status-dot"></span>
                <span class="status-text">ONLINE</span>
            </div>
        </div>
      </div>';

echo '<div class="ai-response-container">';
echo '</div>'; // Se llenará con JavaScript

// PANEL DE CONTROL
echo '<div class="control-panel">
        <div class="panel-header">🎛️ CENTRO DE CONTROL</div>
        <div class="control-buttons">
            <button class="cyber-button primary" onclick="location.reload()">
                <span class="button-icon">🔄</span>
                <span class="button-text">REINICIAR CHAT</span>
                <div class="button-glow"></div>
            </button>
            <button class="cyber-button secondary" onclick="window.open(\'/calendar/view.php\', \'_blank\')">
                <span class="button-icon">📅</span>
                <span class="button-text">CALENDARIO</span>
                <div class="button-glow"></div>
            </button>
            <button class="cyber-button tertiary" onclick="window.open(\'/course/\', \'_blank\')">
                <span class="button-icon">🎓</span>
                <span class="button-text">MIS CURSOS</span>
                <div class="button-glow"></div>
            </button>
        </div>
      </div>';

echo '<div class="system-info">
        <div class="info-line">
            <span class="info-label">Usuario:</span>
            <span class="info-value">' . fullname($USER) . '</span>
        </div>
        <div class="info-line">
            <span class="info-label">Última conexión:</span>
            <span class="info-value">' . date('d/m/Y H:i:s') . '</span>
        </div>
        <div class="info-line">
            <span class="info-label">Estado del sistema:</span>
            <span class="info-value success">OPERATIVO</span>
        </div>
      </div>';

echo '</div>'; // chatbot-container

echo $OUTPUT->footer();
?>