// floating_chatbot.js - Chillo AI Floating Chatbot
(function () {
    'use strict';

    let chatPopup = null;
    let isPopupOpen = false;
    let isInitialized = false;
    let baseUrl = '';
    let userName = 'Usuario';

    /* ===================================
       OBTENER URL BASE
    =================================== */
    function getMoodleBaseUrl() {
        if (typeof M !== 'undefined' && M.cfg && M.cfg.wwwroot)
            return M.cfg.wwwroot;
        if (window.MOODLE_BASE_URL)
            return window.MOODLE_BASE_URL;
        
        const metaTag = document.querySelector('meta[name="moodle-base"]');
        if (metaTag) return metaTag.getAttribute('content');
        
        return window.location.origin;
    }

    /* ===================================
       FORMATEO DE MENSAJES
    =================================== */
    function formatMessageContent(content) {
        if (!content) return '';
        
        return String(content)
            // Markdown bold
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            // Markdown italic
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            // Links
            .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" class="message-link" rel="noopener noreferrer">$1 ↗</a>')
            // Line breaks
            .replace(/\n/g, '<br>');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /* ===================================
       AGREGAR MENSAJES AL DOM
    =================================== */
    function addUserMessage(text) {
        console.log('📤 Adding user message:', text);
        
        const messages = document.getElementById("chatbot-popup-messages");
        if (!messages) {
            console.error('❌ Messages container not found!');
            return;
        }

        const msg = document.createElement("div");
        msg.className = "chatbot-message chatbot-message-user";

        const timeStr = new Date().toLocaleTimeString("es-ES", { 
            hour: "2-digit", 
            minute: "2-digit" 
        });

        msg.innerHTML = `
            <div class="chatbot-message-content">
                <div class="chatbot-message-text">${escapeHtml(text)}</div>
                <div class="chatbot-message-time">${timeStr}</div>
            </div>
        `;

        messages.appendChild(msg);
        
        setTimeout(() => {
            msg.classList.add('chatbot-message-animate');
        }, 10);

        messages.scrollTop = messages.scrollHeight;

        sendMessageToBackend(text);
    }

    function addBotMessage(text, type = 'text') {
        console.log('🐓 Adding Chillo AI message:', text);
        
        const messages = document.getElementById("chatbot-popup-messages");
        if (!messages) {
            console.error('❌ Messages container not found!');
            return;
        }

        const botMsg = document.createElement("div");
        botMsg.className = "chatbot-message chatbot-message-bot";

        const timeStr = new Date().toLocaleTimeString("es-ES", { 
            hour: "2-digit", 
            minute: "2-digit" 
        });

        // Usar imagen de chillo.png en lugar de emoji
        const robotAvatar = `<img src="${baseUrl}/local/chatbot/pix/chillo.png" alt="Chillo AI" class="chatbot-avatar-img" />`;

        botMsg.innerHTML = `
            <div class="chatbot-message-avatar">${robotAvatar}</div>
            <div class="chatbot-message-content">
                <div class="chatbot-message-text">
                    ${formatMessageContent(text)}
                </div>
                <div class="chatbot-message-time">${timeStr}</div>
            </div>
        `;

        messages.appendChild(botMsg);
        
        setTimeout(() => {
            botMsg.classList.add('chatbot-message-animate');
        }, 10);

        messages.scrollTop = messages.scrollHeight;
    }

    /* ===================================
       INDICADORES DE ESCRITURA
    =================================== */
    function showTypingIndicator() {
        const typing = document.getElementById("chatbot-popup-typing");
        if (typing) {
            typing.style.display = "flex";
            
            const messages = document.getElementById("chatbot-popup-messages");
            if (messages) {
                messages.scrollTop = messages.scrollHeight;
            }
        }
    }

    function hideTypingIndicator() {
        const typing = document.getElementById("chatbot-popup-typing");
        if (typing) {
            typing.style.display = "none";
        }
    }

    /* ===================================
       COMUNICACIÓN CON EL BACKEND
    =================================== */
    async function sendMessageToBackend(text) {
        showTypingIndicator();

        try {
            console.log('🌐 Sending to backend:', text);
            
            const response = await fetch(`${baseUrl}/local/chatbot/ajax/chat_handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=send_message&message=${encodeURIComponent(text)}`
            });

            console.log('📡 Response status:', response.status);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            console.log('📥 Response data:', data);

            hideTypingIndicator();

            if (data.success) {
                const content = data.response?.content || data.response || 'Sin respuesta';
                addBotMessage(content, data.response?.type || 'text');
            } else {
                addBotMessage('❌ ' + (data.error || 'No se pudo procesar el mensaje'), 'error');
            }
        } catch (error) {
            hideTypingIndicator();
            console.error('❌ Error sending message:', error);
            addBotMessage('❌ Error de conexión. Por favor, verifica tu internet e inténtalo de nuevo.', 'error');
        }
    }

    async function loadUserInfo() {
        try {
            const response = await fetch(`${baseUrl}/local/chatbot/ajax/chat_handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_user_info'
            });
            
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.user) {
                    userName = data.user.name || 'Usuario';
                }
            }
        } catch (error) {
            console.error('Error loading user info:', error);
        }
    }

    /* ===================================
       EVENTOS DEL POPUP
    =================================== */
    function bindChatPopupEvents() {
        if (!chatPopup) {
            console.error('❌ Cannot bind events: chatPopup is null');
            return;
        }

        console.log('🔗 Binding popup events...');

        const closeBtn = chatPopup.querySelector('.chatbot-popup-close');
        const minimizeBtn = chatPopup.querySelector('.chatbot-popup-minimize');
        const overlay = chatPopup.querySelector('.chatbot-popup-overlay');
        const sendBtn = chatPopup.querySelector('#chatbot-popup-send');
        const textarea = chatPopup.querySelector('#chatbot-popup-textarea');
        const quickButtons = chatPopup.querySelectorAll('.chatbot-quick-btn');

        // Cerrar
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                console.log('🔴 Close button clicked');
                hideChatPopup();
            });
        }
        
        if (overlay) {
            overlay.addEventListener('click', () => {
                console.log('🔴 Overlay clicked');
                hideChatPopup();
            });
        }

        // Minimizar
        if (minimizeBtn) {
            minimizeBtn.addEventListener('click', () => {
                console.log('➖ Minimize clicked');
                chatPopup.classList.toggle('chatbot-popup-minimized');
            });
        }

        // Enviar mensaje
        if (sendBtn) {
            sendBtn.addEventListener('click', () => {
                console.log('📤 Send button clicked');
                const message = textarea.value.trim();
                if (message !== '') {
                    addUserMessage(message);
                    textarea.value = '';
                    textarea.style.height = 'auto';
                }
            });
        }

        // Enter para enviar
        if (textarea) {
            textarea.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    console.log('⌨️ Enter pressed');
                    const message = textarea.value.trim();
                    if (message !== '') {
                        addUserMessage(message);
                        textarea.value = '';
                        textarea.style.height = 'auto';
                    }
                }
            });

            // Auto-resize
            textarea.addEventListener('input', () => {
                textarea.style.height = 'auto';
                textarea.style.height = Math.min(textarea.scrollHeight, 120) + 'px';
            });
        }

        // Acciones rápidas
        quickButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const text = btn.getAttribute('data-action');
                console.log('⚡ Quick action:', text);
                addUserMessage(text);
            });
        });

        console.log('✅ Events bound successfully');
    }

    /* ===================================
       CREAR POPUP
    =================================== */
    function createChatPopup() {
        if (chatPopup) {
            console.log('⚠️ Popup already exists');
            return;
        }

        console.log('🏗️ Creating popup...');

        chatPopup = document.createElement('div');
        chatPopup.id = 'chatbot-popup';
        chatPopup.className = 'chatbot-popup chatbot-popup-hidden';

        const timeStr = new Date().toLocaleTimeString('es-ES', {
            hour: '2-digit', 
            minute: '2-digit'
        });

        // Usar imagen de chillo.png
        const robotAvatar = `<img src="${baseUrl}/local/chatbot/pix/chillo.png" alt="Chillo AI" class="chatbot-avatar-img" />`;

        chatPopup.innerHTML = `
            <div class="chatbot-popup-overlay"></div>
            <div class="chatbot-popup-container">

                <div class="chatbot-popup-header">
                    <div class="chatbot-popup-title">
                        <div class="chatbot-popup-avatar">
                            ${robotAvatar}
                        </div>
                        <div class="chatbot-popup-info">
                            <h3>🐓 Chillo AI</h3>
                            <span class="chatbot-status">🟢 En línea</span>
                        </div>
                    </div>

                    <div class="chatbot-popup-actions">
                        <button class="chatbot-popup-minimize" title="Minimizar">−</button>
                        <button class="chatbot-popup-close" title="Cerrar">×</button>
                    </div>
                </div>

                <div class="chatbot-popup-messages" id="chatbot-popup-messages">
                    <div class="chatbot-message chatbot-message-bot chatbot-message-animate">
                        <div class="chatbot-message-avatar">${robotAvatar}</div>
                        <div class="chatbot-message-content">
                            <div class="chatbot-message-text">
                                ¡Quiquiriquí! 🐓<br><br>
                                Soy <strong>Chillo AI</strong>, tu asistente inteligente del Instituto Tecnológico.<br><br>
                                ¿En qué puedo ayudarte hoy con tus actividades académicas?
                            </div>
                            <div class="chatbot-message-time">${timeStr}</div>
                        </div>
                    </div>
                </div>

                <div class="chatbot-popup-quick-actions" id="chatbot-popup-quick-actions">
                    <button class="chatbot-quick-btn" data-action="📝 ¿Qué tareas tengo pendientes?">📝 Tareas</button>
                    <button class="chatbot-quick-btn" data-action="🧠 Mis cuestionarios disponibles">🧠 Quizzes</button>
                    <button class="chatbot-quick-btn" data-action="💬 Actividad en foros">💬 Foros</button>
                    <button class="chatbot-quick-btn" data-action="⚡ ¿Hay algo urgente?">⚡ Urgente</button>
                </div>

                <div class="chatbot-popup-typing" id="chatbot-popup-typing" style="display:none;">
                    <div class="chatbot-typing-dots">
                        <span></span><span></span><span></span>
                    </div>
                    <span>Chillo AI está escribiendo...</span>
                </div>

                <div class="chatbot-popup-input">
                    <textarea 
                        id="chatbot-popup-textarea" 
                        placeholder="Escribe tu mensaje..." 
                        rows="1" 
                        maxlength="2000"
                    ></textarea>
                    <button id="chatbot-popup-send" class="chatbot-send-btn" title="Enviar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z"/>
                        </svg>
                    </button>
                </div>

            </div>
        `;

        document.body.appendChild(chatPopup);
        console.log('✅ Popup added to DOM');

        setTimeout(() => {
            bindChatPopupEvents();
        }, 100);
    }

    /* ===================================
       MOSTRAR/OCULTAR POPUP
    =================================== */
    function showChatPopup() {
        if (!chatPopup) createChatPopup();

        console.log('👁️ Showing popup');

        chatPopup.classList.remove('chatbot-popup-hidden');
        chatPopup.classList.add('chatbot-popup-visible');
        isPopupOpen = true;

        const textarea = document.getElementById('chatbot-popup-textarea');
        if (textarea) {
            setTimeout(() => textarea.focus(), 200);
        }
    }

    function hideChatPopup() {
        if (!chatPopup) return;

        console.log('👁️‍🗨️ Hiding popup');

        chatPopup.classList.remove('chatbot-popup-visible');
        chatPopup.classList.add('chatbot-popup-hidden');
        isPopupOpen = false;
    }

    window.showChatPopup = showChatPopup;
    window.hideChatPopup = hideChatPopup;

    /* ===================================
       BOTÓN FLOTANTE
    =================================== */
    function createFloatingButton() {
        let existingContainer = document.getElementById('floating-chatbot-container');
        if (existingContainer) {
            console.log('⚠️ Removing existing container');
            existingContainer.remove();
        }

        console.log('🏗️ Creating floating button...');

        const chatbotContainer = document.createElement('div');
        chatbotContainer.id = 'floating-chatbot-container';

        // Usar imagen de chillo.png
        const robotImage = `<img src="${baseUrl}/local/chatbot/pix/chillo.png" alt="Chillo AI" class="chatbot-icon-img" />`;

        chatbotContainer.innerHTML = `
            <div id="floating-chatbot-btn" class="floating-chatbot-button">
                <div class="chatbot-icon">${robotImage}</div>
                <div class="chatbot-pulse-ring"></div>
                <div class="chatbot-pulse-ring-2"></div>
                <div class="chatbot-tooltip">
                    <span>Chillo AI</span>
                    <small>Tu asistente inteligente</small>
                </div>
            </div>
        `;

        document.body.appendChild(chatbotContainer);
        console.log('✅ Floating button created');

        return chatbotContainer;
    }

    /* ===================================
       INICIALIZACIÓN
    =================================== */
    async function initChatbotButton() {
        if (isInitialized) {
            console.log('⚠️ Already initialized');
            return;
        }

        console.log('🚀 Initializing Chillo AI chatbot...');

        baseUrl = getMoodleBaseUrl();
        console.log('📍 Base URL:', baseUrl);

        await loadUserInfo();

        createFloatingButton();

        const chatbotBtn = document.getElementById('floating-chatbot-btn');
        if (chatbotBtn) {
            chatbotBtn.onclick = () => {
                console.log('🖱️ Button clicked!');
                if (isPopupOpen) {
                    hideChatPopup();
                } else {
                    showChatPopup();
                }
            };

            isInitialized = true;
            console.log('✅ Chillo AI chatbot initialized successfully!');
        } else {
            console.error('❌ Failed to find button');
        }
    }

    /* ===================================
       ARRANQUE
    =================================== */
    function init() {
        console.log('🎬 Starting Chillo AI chatbot initialization...');
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initChatbotButton);
        } else {
            initChatbotButton();
        }
    }

    init();

    /* ===================================
       DEBUG HELPERS
    =================================== */
    window.debugChilloAI = function () {
        console.log('=== CHILLO AI DEBUG INFO ===');
        console.log({
            isInitialized,
            isPopupOpen,
            chatPopup: !!chatPopup,
            baseUrl,
            userName,
            popupExists: !!document.getElementById('chatbot-popup'),
            buttonExists: !!document.getElementById('floating-chatbot-btn'),
            messagesContainer: !!document.getElementById('chatbot-popup-messages')
        });
    };

    window.testChilloMessage = function(text) {
        addUserMessage(text || 'Mensaje de prueba');
    };

})();