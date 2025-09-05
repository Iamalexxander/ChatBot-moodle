// floating_chatbot.js
(function() {
    'use strict';
    
    let chatPopup = null;
    let isPopupOpen = false;
    let isInitialized = false;
    let initAttempts = 0;
    const maxInitAttempts = 10;
    
    // Función para obtener la URL base de Moodle
    function getMoodleBaseUrl() {
        if (typeof M !== 'undefined' && M.cfg && M.cfg.wwwroot) {
            return M.cfg.wwwroot;
        }
        
        if (window.MOODLE_BASE_URL) {
            return window.MOODLE_BASE_URL;
        }
        
        const currentUrl = window.location.href;
        const moodleMatch = currentUrl.match(/(.*\/moodle)/);
        if (moodleMatch) {
            return moodleMatch[1];
        }
        
        const metaTag = document.querySelector('meta[name="moodle-base"]');
        if (metaTag) {
            return metaTag.getAttribute('content');
        }
        
        const pathArray = window.location.pathname.split('/');
        const moodleIndex = pathArray.indexOf('moodle');
        if (moodleIndex !== -1) {
            return window.location.origin + '/' + pathArray.slice(1, moodleIndex + 1).join('/');
        }
        
        return window.location.origin + '/moodle';
    }
    
    // Función mejorada para crear el popup del chatbot
    function createChatPopup() {
        if (chatPopup) return;
        
        chatPopup = document.createElement('div');
        chatPopup.id = 'chatbot-popup';
        chatPopup.className = 'chatbot-popup chatbot-popup-hidden';
        
        chatPopup.innerHTML = `
            <div class="chatbot-popup-overlay"></div>
            <div class="chatbot-popup-container">
                <div class="chatbot-popup-header">
                    <div class="chatbot-popup-title">
                        <div class="chatbot-popup-avatar">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M12 2L13.09 8.26L20 9L13.09 9.74L12 16L10.91 9.74L4 9L10.91 8.26L12 2Z" fill="currentColor"/>
                                <rect x="7" y="10" width="10" height="8" rx="2" fill="currentColor" fill-opacity="0.8"/>
                                <circle cx="9.5" cy="13" r="1" fill="#000"/>
                                <circle cx="14.5" cy="13" r="1" fill="#000"/>
                                <rect x="10" y="15" width="4" height="1" rx="0.5" fill="#000"/>
                                <rect x="6" y="18" width="2" height="3" rx="1" fill="currentColor"/>
                                <rect x="16" y="18" width="2" height="3" rx="1" fill="currentColor"/>
                            </svg>
                        </div>
                        <div class="chatbot-popup-info">
                            <h3>🤖 AI Assistant</h3>
                            <span class="chatbot-status">🟢 En línea y listo</span>
                        </div>
                    </div>
                    <div class="chatbot-popup-actions">
                        <button class="chatbot-popup-minimize" title="Minimizar">−</button>
                        <button class="chatbot-popup-close" title="Cerrar">×</button>
                    </div>
                </div>
                
                <div class="chatbot-popup-messages" id="chatbot-popup-messages">
                    <div class="chatbot-message chatbot-message-bot chatbot-message-animate">
                        <div class="chatbot-message-avatar">🤖</div>
                        <div class="chatbot-message-content">
                            <div class="chatbot-message-text">¡Hola! 👋 Soy tu asistente AI personal.<br><br>¿En qué puedo ayudarte hoy? Puedes preguntarme sobre:<br><br>📝 <strong>Tus tareas pendientes</strong><br>🧠 <strong>Cuestionarios disponibles</strong><br>💬 <strong>Mensajes en foros</strong><br>⚡ <strong>Actividades urgentes</strong></div>
                            <div class="chatbot-message-time">${new Date().toLocaleTimeString('es-ES', {hour: '2-digit', minute: '2-digit'})}</div>
                        </div>
                    </div>
                </div>
                
                <div class="chatbot-popup-quick-actions" id="chatbot-popup-quick-actions">
                    <button class="chatbot-quick-btn" data-action="📝 Ver mis tareas pendientes">📝 Tareas</button>
                    <button class="chatbot-quick-btn" data-action="🧠 Revisar cuestionarios disponibles">🧠 Quiz</button>
                    <button class="chatbot-quick-btn" data-action="💬 Ver mensajes en foros">💬 Foros</button>
                    <button class="chatbot-quick-btn" data-action="⚡ Mostrar actividades urgentes">⚡ Urgente</button>
                </div>
                
                <div class="chatbot-popup-typing" id="chatbot-popup-typing" style="display: none;">
                    <div class="chatbot-typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <span>AI está escribiendo...</span>
                </div>
                
                <div class="chatbot-popup-input">
                    <textarea id="chatbot-popup-textarea" placeholder="Escribe tu pregunta..." rows="1"></textarea>
                    <button id="chatbot-popup-send" class="chatbot-send-btn" title="Enviar mensaje">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                            <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z" fill="currentColor"/>
                        </svg>
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(chatPopup);
        
        // Agregar event listeners
        bindChatPopupEvents();
    }
    
    // [Resto de las funciones permanecen iguales...]
    
    // Función mejorada para crear el botón flotante
    function createFloatingButton() {
        // Verificar si ya existe
        let existingContainer = document.getElementById('floating-chatbot-container');
        if (existingContainer) {
            console.log('Chatbot container already exists, updating...');
            existingContainer.remove();
        }
        
        const chatbotContainer = document.createElement('div');
        chatbotContainer.id = 'floating-chatbot-container';
        chatbotContainer.style.cssText = `
            position: fixed !important;
            bottom: 30px !important;
            right: 30px !important;
            z-index: 9999999 !important;
            pointer-events: none;
            font-family: 'Rajdhani', sans-serif;
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        `;
        
        chatbotContainer.innerHTML = `
            <div id="floating-chatbot-btn" class="floating-chatbot-button" style="
                opacity: 1 !important;
                visibility: visible !important;
                display: flex !important;
                position: relative !important;
                width: 80px !important;
                height: 80px !important;
                background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%) !important;
                border-radius: 50% !important;
                cursor: pointer !important;
                align-items: center !important;
                justify-content: center !important;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3), 0 0 0 4px #00d4ff, inset 0 0 20px rgba(255, 255, 255, 0.1) !important;
                transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1) !important;
                pointer-events: all !important;
                overflow: visible !important;
                border: none !important;
            ">
                <div class="chatbot-pulse-ring"></div>
                <div class="chatbot-pulse-ring-2"></div>
                <div class="chatbot-icon" style="
                    position: relative;
                    z-index: 2;
                    color: #00d4ff;
                    transition: all 0.3s ease;
                    width: 40px;
                    height: 40px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background: rgba(0, 212, 255, 0.1);
                    border-radius: 50%;
                    border: 2px solid #00d4ff;
                ">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="robot-svg" style="
                        color: #00d4ff !important;
                        filter: drop-shadow(0 0 8px currentColor) !important;
                        animation: robotFloat 3s ease-in-out infinite !important;
                    ">
                        <path d="M12 2L13.09 8.26L20 9L13.09 9.74L12 16L10.91 9.74L4 9L10.91 8.26L12 2Z" fill="currentColor"/>
                        <rect x="7" y="10" width="10" height="8" rx="2" fill="currentColor" fill-opacity="0.8"/>
                        <circle cx="9.5" cy="13" r="1" fill="#000"/>
                        <circle cx="14.5" cy="13" r="1" fill="#000"/>
                        <rect x="10" y="15" width="4" height="1" rx="0.5" fill="#000"/>
                        <rect x="6" y="18" width="2" height="3" rx="1" fill="currentColor"/>
                        <rect x="16" y="18" width="2" height="3" rx="1" fill="currentColor"/>
                    </svg>
                </div>
                <div class="chatbot-tooltip">
                    <span>🤖 AI Assistant</span>
                    <small>Haz clic para chatear</small>
                </div>
            </div>
            
            <div id="chatbot-notification" class="chatbot-notification" style="display: none;">
                <div class="notification-content">
                    <span class="notification-icon">🚨</span>
                    <span class="notification-text">Tienes actividades pendientes</span>
                </div>
            </div>
        `;
        
        document.body.appendChild(chatbotContainer);
        console.log('Chatbot container created and added to body');
        
        return chatbotContainer;
    }
    
    // Función principal mejorada para inicializar el botón
    function initChatbotButton() {
        // Verificar si ya está inicializado
        if (isInitialized) {
            console.log('Chatbot already initialized');
            return;
        }
        
        initAttempts++;
        console.log(`Chatbot initialization attempt ${initAttempts}`);
        
        // Verificar si estamos en la página del chatbot
        if (window.location.pathname.includes('/local/chatbot/index.php')) {
            console.log('Skipping chatbot on chatbot page');
            return;
        }
        
        try {
            // Crear el contenedor del botón flotante
            const chatbotContainer = createFloatingButton();
            const chatbotBtn = document.getElementById('floating-chatbot-btn');
            
            if (!chatbotBtn) {
                console.error('Failed to create chatbot button');
                if (initAttempts < maxInitAttempts) {
                    setTimeout(initChatbotButton, 1000);
                }
                return;
            }
            
            // Agregar event listeners
            chatbotBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Chatbot button clicked!');
                
                if (isPopupOpen) {
                    hideChatPopup();
                } else {
                    showChatPopup();
                }
                
                // Ocultar notificación
                const notification = document.getElementById('chatbot-notification');
                if (notification && notification.style.display !== 'none') {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateY(20px)';
                    setTimeout(() => {
                        notification.style.display = 'none';
                    }, 300);
                }
            });
            
            // Hover effects mejorados
            chatbotBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.1) translateY(-5px)';
                this.classList.add('chatbot-hover-active');
            });
            
            chatbotBtn.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1) translateY(0)';
                this.classList.remove('chatbot-hover-active');
            });
            
            // Efecto de click
            chatbotBtn.addEventListener('mousedown', function() {
                this.style.transform = 'scale(1.05) translateY(-2px)';
            });
            
            chatbotBtn.addEventListener('mouseup', function() {
                this.style.transform = 'scale(1.1) translateY(-5px)';
            });
            
            // Mostrar notificación después de 5 segundos
            const notification = document.getElementById('chatbot-notification');
            if (notification) {
                setTimeout(function() {
                    notification.style.display = 'block';
                    setTimeout(() => {
                        notification.style.opacity = '1';
                        notification.style.transform = 'translateY(0)';
                    }, 100);
                    
                    // Ocultar automáticamente después de 15 segundos
                    setTimeout(function() {
                        if (notification.style.opacity !== '0') {
                            notification.style.opacity = '0';
                            notification.style.transform = 'translateY(20px)';
                            setTimeout(() => {
                                notification.style.display = 'none';
                            }, 300);
                        }
                    }, 15000);
                }, 5000);
            }
            
            // Forzar visibilidad
            setTimeout(() => {
                if (chatbotBtn) {
                    chatbotBtn.style.opacity = '1';
                    chatbotBtn.style.visibility = 'visible';
                    chatbotBtn.style.display = 'flex';
                    chatbotContainer.style.opacity = '1';
                    chatbotContainer.style.visibility = 'visible';
                    chatbotContainer.style.display = 'block';
                }
            }, 500);
            
            isInitialized = true;
            console.log('Chatbot initialized successfully!');
            
        } catch (error) {
            console.error('Error initializing chatbot:', error);
            if (initAttempts < maxInitAttempts) {
                setTimeout(initChatbotButton, 2000);
            }
        }
    }
    
    // [Resto de funciones del popup permanecen iguales...]
    // Aquí van todas las funciones del popup que ya tienes...
    
    // Función mejorada de inicialización
    function init() {
        // Verificar que no estemos en la página del chatbot
        if (window.location.pathname.includes('/local/chatbot/index.php')) {
            return;
        }
        
        console.log('Starting chatbot initialization...');
        
        // Múltiples puntos de inicialización para asegurar que se cargue
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initChatbotButton);
        } else {
            initChatbotButton();
        }
        
        // Backup: intentar después de 2 segundos
        setTimeout(initChatbotButton, 2000);
        
        // Backup: intentar después de 5 segundos
        setTimeout(initChatbotButton, 5000);
    }
    
    // Ejecutar inmediatamente
    init();
    
    // También intentar inicializar después de que la página esté completamente cargada
    window.addEventListener('load', function() {
        setTimeout(initChatbotButton, 1000);
    });
    
    // Función global para debug
    window.debugChatbot = function() {
        console.log('isInitialized:', isInitialized);
        console.log('isPopupOpen:', isPopupOpen);
        console.log('chatPopup:', chatPopup);
        console.log('Button exists:', !!document.getElementById('floating-chatbot-btn'));
        console.log('Container exists:', !!document.getElementById('floating-chatbot-container'));
        console.log('InitAttempts:', initAttempts);
    };
    
    // Función para forzar reinicialización
    window.reinitChatbot = function() {
        isInitialized = false;
        initAttempts = 0;
        initChatbotButton();
    };
    
})();