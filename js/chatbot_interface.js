class ChatbotInterface {
    constructor() {
        this.messagesContainer = null;
        this.messageInput = null;
        this.sendButton = null;
        this.quickActions = null;
        this.isTyping = false;
        this.baseUrl = window.MOODLE_BASE_URL || M.cfg.wwwroot;
        this.userName = 'Usuario';
        this.conversationStarted = false;
        
        this.init();
    }
    
    async init() {
        this.createChatInterface();
        this.bindEvents();
        await this.loadUserInfo();
        this.showWelcomeMessage();
        this.loadQuickActions();
    }
    
    createChatInterface() {
        const container = document.querySelector('.ai-response-container');
        if (!container) return;
        
        container.innerHTML = `
            <div class="chat-interface">
                <div class="chat-header">
                    <div class="chat-header-info">
                        <div class="ai-avatar">🤖</div>
                        <div class="ai-info">
                            <div class="ai-name">MoodleBot AI</div>
                            <div class="ai-status">
                                <span class="status-indicator online"></span>
                                Conectado
                            </div>
                        </div>
                    </div>
                    <div class="chat-actions">
                        <button id="clearChat" class="header-btn" title="Limpiar conversación">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M19,4H15.5L14.5,3H9.5L8.5,4H5V6H19M6,19A2,2 0 0,0 8,21H16A2,2 0 0,0 18,19V7H6V19Z"/>
                            </svg>
                        </button>
                    </div>
                </div>
                
                <div class="chat-messages" id="chatMessages">
                    <!-- Los mensajes aparecerán aquí -->
                </div>
                
                <div class="quick-actions" id="quickActions">
                    <!-- Acciones rápidas -->
                </div>
                
                <div class="chat-input-container">
                    <div class="typing-indicator" id="typingIndicator">
                        <div class="typing-dots">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                        <span class="typing-text">MoodleBot está escribiendo...</span>
                    </div>
                    
                    <div class="chat-input-wrapper">
                        <textarea 
                            id="messageInput" 
                            placeholder="Escribe tu mensaje aquí... 💬"
                            rows="1"
                            maxlength="1000"
                        ></textarea>
                        <button id="sendButton" class="send-button">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z" fill="currentColor"/>
                            </svg>
                        </button>
                    </div>
                    
                    <div class="input-footer">
                        <span class="character-count">0/1000</span>
                        <span class="ai-powered">⚡ Powered by Groq AI</span>
                    </div>
                </div>
            </div>
        `;
        
        this.messagesContainer = document.getElementById('chatMessages');
        this.messageInput = document.getElementById('messageInput');
        this.sendButton = document.getElementById('sendButton');
        this.quickActions = document.getElementById('quickActions');
        this.typingIndicator = document.getElementById('typingIndicator');
        this.clearChatBtn = document.getElementById('clearChat');
    }
    
    bindEvents() {
        if (!this.sendButton || !this.messageInput) return;
        
        // Enviar mensaje
        this.sendButton.addEventListener('click', () => this.sendMessage());
        
        // Enviar con Enter
        this.messageInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });
        
        // Auto-resize textarea
        this.messageInput.addEventListener('input', () => {
            this.autoResize();
            this.updateCharacterCount();
        });
        
        // Limpiar conversación
        if (this.clearChatBtn) {
            this.clearChatBtn.addEventListener('click', () => this.clearConversation());
        }
        
        // Focus en input al cargar
        setTimeout(() => {
            this.messageInput.focus();
        }, 500);
    }
    
    autoResize() {
        this.messageInput.style.height = 'auto';
        this.messageInput.style.height = Math.min(this.messageInput.scrollHeight, 120) + 'px';
    }
    
    updateCharacterCount() {
        const count = this.messageInput.value.length;
        const counter = document.querySelector('.character-count');
        if (counter) {
            counter.textContent = `${count}/1000`;
            counter.style.color = count > 900 ? '#ff3333' : 'var(--text-secondary)';
        }
    }
    
    async loadUserInfo() {
        try {
            const response = await fetch(`${this.baseUrl}/local/chatbot/ajax/chat_handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_user_info'
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.userName = data.user.name || 'Usuario';
            }
        } catch (error) {
            console.error('Error loading user info:', error);
        }
    }
    
    showWelcomeMessage() {
        const time = new Date().getHours();
        let greeting = 'Buenos días';
        
        if (time >= 12 && time < 18) {
            greeting = 'Buenas tardes';
        } else if (time >= 18) {
            greeting = 'Buenas noches';
        }
        
        const welcomeMessage = {
            type: 'bot',
            content: `¡${greeting} ${this.userName}! 👋 Soy **MoodleBot**, tu asistente AI personal.\n\n¿En qué puedo ayudarte hoy? Puedo ayudarte con:\n\n• 📝 **Tareas y asignaciones**\n• 🧠 **Cuestionarios y exámenes**\n• 💬 **Actividad en foros**\n• 📊 **Recursos y materiales**\n• 📅 **Eventos y calendario**\n• ⚡ **Actividades urgentes**\n• 📋 **Resúmenes generales**\n\n💡 Puedes escribir de forma natural, como si hablaras conmigo. ¡Intentémoslo!`,
            timestamp: Date.now(),
            isWelcome: true
        };
        
        this.addMessage(welcomeMessage);
        this.conversationStarted = true;
    }
    
    async loadQuickActions() {
        try {
            const response = await fetch(`${this.baseUrl}/local/chatbot/ajax/chat_handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_quick_actions'
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.renderQuickActions(data.actions);
            }
        } catch (error) {
            console.error('Error loading quick actions:', error);
        }
    }
    
    renderQuickActions(actions) {
        if (!this.quickActions) return;
        
        const actionsHtml = actions.map(action => 
            `<button class="quick-action-btn" data-action="${action}">${action}</button>`
        ).join('');
        
        this.quickActions.innerHTML = `
            <div class="quick-actions-header">
                <span class="quick-actions-icon">⚡</span>
                Acciones rápidas
            </div>
            <div class="quick-actions-buttons">${actionsHtml}</div>
        `;
        
        // Bind events para quick actions
        this.quickActions.querySelectorAll('.quick-action-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const action = btn.dataset.action;
                this.sendMessage(action);
            });
        });
    }
    
    async sendMessage(message = null) {
        const text = message || this.messageInput.value.trim();
        
        if (!text || this.isTyping) return;
        
        // Validar longitud
        if (text.length > 1000) {
            this.showError('El mensaje es demasiado largo (máximo 1000 caracteres)');
            return;
        }
        
        // Agregar mensaje del usuario
        this.addMessage({
            type: 'user',
            content: text,
            timestamp: Date.now()
        });
        
        // Limpiar input
        if (!message) {
            this.messageInput.value = '';
            this.autoResize();
            this.updateCharacterCount();
        }
        
        // Ocultar quick actions después del primer mensaje
        if (this.conversationStarted) {
            this.quickActions.style.display = 'none';
        }
        
        // Mostrar indicador de escritura
        this.showTypingIndicator();
        
        try {
            const response = await fetch(`${this.baseUrl}/local/chatbot/ajax/chat_handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=send_message&message=${encodeURIComponent(text)}`
            });
            
            const data = await response.json();
            
            this.hideTypingIndicator();
            
            if (data.success) {
                this.addMessage({
                    type: 'bot',
                    content: data.response.content,
                    responseType: data.response.type,
                    timestamp: data.timestamp * 1000,
                    count: data.response.count
                });
                
                // Si hay sugerencias, mostrarlas
                if (data.response.suggestions) {
                    this.showSuggestions(data.response.suggestions);
                }
            } else {
                this.showError(data.error || 'Error desconocido');
            }
        } catch (error) {
            this.hideTypingIndicator();
            console.error('Error sending message:', error);
            this.showError('Error de conexión. Verifica tu internet e inténtalo de nuevo.');
        }
    }
    
    showTypingIndicator() {
        this.isTyping = true;
        this.typingIndicator.style.display = 'flex';
        this.sendButton.disabled = true;
        this.sendButton.style.opacity = '0.5';
        this.scrollToBottom();
    }
    
    hideTypingIndicator() {
        this.isTyping = false;
        this.typingIndicator.style.display = 'none';
        this.sendButton.disabled = false;
        this.sendButton.style.opacity = '1';
    }
    
    addMessage(message) {
        if (!this.messagesContainer) return;
        
        const messageElement = document.createElement('div');
        messageElement.className = `message message-${message.type} ${message.responseType || ''}`;
        
        if (message.isWelcome) {
            messageElement.classList.add('welcome-message');
        }
        
        const time = new Date(message.timestamp).toLocaleTimeString('es-ES', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        const avatar = message.type === 'bot' ? '🤖' : '👤';
        const senderName = message.type === 'bot' ? 'MoodleBot' : this.userName;
        
        let countBadge = '';
        if (message.count && message.count > 0) {
            countBadge = `<span class="message-count">${message.count}</span>`;
        }
        
        messageElement.innerHTML = `
            <div class="message-avatar">${avatar}</div>
            <div class="message-content">
                <div class="message-header">
                    <span class="message-sender">${senderName}</span>
                    ${countBadge}
                    <span class="message-time">${time}</span>
                </div>
                <div class="message-text">${this.formatMessageContent(message.content)}</div>
            </div>
        `;
        
        this.messagesContainer.appendChild(messageElement);
        
        // Animar entrada
        requestAnimationFrame(() => {
            messageElement.classList.add('message-animate');
            this.scrollToBottom();
        });
    }
    
    formatMessageContent(content) {
        // Convertir markdown básico a HTML
        return content
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" class="message-link">$1 ↗</a>')
            .replace(/\n/g, '<br>')
            .replace(/• /g, '• '); // Preservar bullets
    }
    
    showSuggestions(suggestions) {
        const suggestionsElement = document.createElement('div');
        suggestionsElement.className = 'message message-bot suggestions';
        
        const suggestionsHtml = suggestions.map(suggestion => 
            `<button class="suggestion-btn" data-suggestion="${suggestion}">${suggestion}</button>`
        ).join('');
        
        suggestionsElement.innerHTML = `
            <div class="message-avatar">💡</div>
            <div class="message-content">
                <div class="message-header">
                    <span class="message-sender">Sugerencias</span>
                </div>
                <div class="suggestions-container">${suggestionsHtml}</div>
            </div>
        `;
        
        this.messagesContainer.appendChild(suggestionsElement);
        
        // Bind events para sugerencias
        suggestionsElement.querySelectorAll('.suggestion-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const suggestion = btn.dataset.suggestion;
                this.sendMessage(suggestion);
                suggestionsElement.remove();
            });
        });
        
        this.scrollToBottom();
    }
    
    showError(errorMessage) {
        this.addMessage({
            type: 'bot',
            content: `❌ **Error**: ${errorMessage}\n\nPuedes intentar:\n• Verificar tu conexión\n• Reformular tu pregunta\n• Escribir "ayuda" para ver comandos`,
            responseType: 'error',
            timestamp: Date.now()
        });
    }
    
    async clearConversation() {
        try {
            const response = await fetch(`${this.baseUrl}/local/chatbot/ajax/chat_handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=clear_conversation'
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Limpiar mensajes
                this.messagesContainer.innerHTML = '';
                
                // Mostrar mensaje de confirmación
                this.addMessage({
                    type: 'bot',
                    content: '🔄 **Conversación reiniciada**\n\n¡Hola de nuevo! La conversación se ha limpiado. ¿En qué puedo ayudarte ahora?',
                    timestamp: Date.now()
                });
                
                // Mostrar quick actions de nuevo
                this.quickActions.style.display = 'block';
                this.conversationStarted = false;
            }
        } catch (error) {
            console.error('Error clearing conversation:', error);
            this.showError('No se pudo limpiar la conversación');
        }
    }
    
    scrollToBottom() {
        if (this.messagesContainer) {
            setTimeout(() => {
                this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
            }, 100);
        }
    }
}

// Inicializar cuando el documento esté listo
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.ai-response-container')) {
        new ChatbotInterface();
    }
});