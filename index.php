<?php
/**
 * Chillo AI - Chatbot Inteligente
 * Página principal del asistente
 * 
 * @package    local_chatbot
 * @author Yohel Alexander Mena Cedillo
 * @copyright 2025 Instituto Tecnológico Traversari
 * @email yohelitoalex79@gmail.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_login();

$PAGE->set_url('/local/chatbot/index.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_title('Chillo AI - Asistente Inteligente');
$PAGE->set_pagelayout('standard');

// Cargar CSS y JS
$PAGE->requires->css('/local/chatbot/styles/new_chatbot.css');
$PAGE->requires->css('/local/chatbot/styles/chat_interface.css');
$PAGE->requires->js('/local/chatbot/js/chatbot_interface.js');

echo $OUTPUT->header();

// Efectos de fondo
echo '<div class="cyberpunk-overlay"></div>';
echo '<div class="grid-background"></div>';

// Contenedor principal
echo '<div class="chatbot-container">';
echo '<div class="hologram-effect"></div>';

// Header con Chillo AI
echo '<div class="chatbot-header">
        <div class="robot-container">
            <img src="'.$CFG->wwwroot.'/local/chatbot/pix/chillo.png" alt="Chillo AI" class="robot-avatar" />
            <div class="pulse-ring"></div>
            <div class="pulse-ring-2"></div>
        </div>
        <div class="header-text">
            <h1 class="neon-text">🐓 CHILLO AI</h1>
            <div class="subtitle">Asistente Inteligente Institucional</div>
            <div class="status-indicator">
                <span class="status-dot"></span>
                <span class="status-text">EN LÍNEA</span>
            </div>
        </div>
      </div>';

// Contenedor de respuestas AI
echo '<div class="ai-response-container">';
echo '</div>'; // Se llenará con JavaScript

// Panel de control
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
            <button class="cyber-button" style="border-color: #10b981; color: #10b981;" onclick="window.open(\'/my/\', \'_blank\')">
                <span class="button-icon">🏠</span>
                <span class="button-text">DASHBOARD</span>
                <div class="button-glow"></div>
            </button>
        </div>
      </div>';

// Información del sistema
echo '<div class="system-info">
        <div class="info-line">
            <span class="info-label">Usuario:</span>
            <span class="info-value">' . fullname($USER) . '</span>
        </div>
        <div class="info-line">
            <span class="info-label">Email:</span>
            <span class="info-value">' . $USER->email . '</span>
        </div>
        <div class="info-line">
            <span class="info-label">Última conexión:</span>
            <span class="info-value">' . userdate(time(), '%d %B %Y, %H:%M') . '</span>
        </div>
        <div class="info-line">
            <span class="info-label">Estado del sistema:</span>
            <span class="info-value success">🐓 OPERATIVO</span>
        </div>
        <div class="info-line">
            <span class="info-label">Versión:</span>
            <span class="info-value">Chillo AI v2.0.0</span>
        </div>
      </div>';

// Mensaje de bienvenida especial
echo '<div class="welcome-banner" style="
    background: linear-gradient(135deg, rgba(255, 107, 53, 0.1) 0%, rgba(30, 64, 175, 0.1) 100%);
    border: 2px solid rgba(255, 107, 53, 0.3);
    border-radius: 20px;
    padding: 25px;
    margin-top: 20px;
    text-align: center;
">
    <h2 style="color: var(--chillo-primary); font-family: \'Orbitron\', monospace; margin-bottom: 15px;">
        🐓 ¡Bienvenido a Chillo AI!
    </h2>
    <p style="color: var(--text-secondary); line-height: 1.6; font-size: 1.1rem;">
        Tu asistente inteligente del Instituto Tecnológico Traversari.<br>
        Estoy aquí para ayudarte con tus tareas, cuestionarios, foros y mucho más.<br>
        <strong style="color: var(--chillo-accent);">¡Pregúntame lo que necesites!</strong>
    </p>
    <div style="margin-top: 20px; display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
        <span class="feature-badge" style="
            background: rgba(255, 107, 53, 0.15);
            border: 1px solid var(--chillo-primary);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
        ">🌍 Multiidioma</span>
        <span class="feature-badge" style="
            background: rgba(30, 64, 175, 0.15);
            border: 1px solid var(--chillo-secondary);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
        ">🧠 IA Avanzada</span>
        <span class="feature-badge" style="
            background: rgba(0, 180, 216, 0.15);
            border: 1px solid var(--chillo-accent);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
        ">⚡ Respuestas Rápidas</span>
        <span class="feature-badge" style="
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid var(--chillo-success);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
        ">📚 Ayuda Académica</span>
    </div>
</div>';

echo '</div>'; // chatbot-container

echo $OUTPUT->footer();
?>