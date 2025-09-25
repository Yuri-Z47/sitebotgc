document.addEventListener('DOMContentLoaded', () => {
    const chatBox = document.getElementById('chat-box');
    const userInput = document.getElementById('user-input');
    const sendBtn = document.getElementById('send-btn');

    // Função para adicionar uma mensagem no chat
    function addMessage(text, sender) {
        const messageElement = document.createElement('div');
        messageElement.classList.add('message', sender === 'user' ? 'user-message' : 'bot-message');
        messageElement.innerHTML = text;
        chatBox.appendChild(messageElement);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // Função para simular o "digitando..."
    function showTypingIndicator() {
        const typingDiv = document.createElement('div');
        typingDiv.id = 'typing-indicator';
        typingDiv.classList.add('bot-message');
        typingDiv.innerHTML = '<span>TattooBot digitando<span class="loading-dot"></span><span class="loading-dot"></span><span class="loading-dot"></span></span>';
        chatBox.appendChild(typingDiv);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // Função para remover o "digitando..."
    function hideTypingIndicator() {
        const typingDiv = document.getElementById('typing-indicator');
        if (typingDiv) {
            typingDiv.remove();
        }
    }

    // Função para enviar a mensagem para a API (o arquivo PHP)
    async function sendMessage() {
        const message = userInput.value.trim();
        if (message === '') return;

        addMessage(message, 'user');
        userInput.value = '';
        showTypingIndicator();

        try {
            const response = await fetch('api_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ message: message })
            });

            if (!response.ok) {
                throw new Error('Erro na resposta da API');
            }

            const data = await response.json();
            hideTypingIndicator();
            
            // Formata a resposta para exibir quebras de linha
            const formattedText = data.text.replace(/\n/g, '<br>');
            addMessage(formattedText, 'bot');
        } catch (error) {
            hideTypingIndicator();
            addMessage("Ops! 😅 Parece que tivemos um pequeno problema técnico. Tente novamente em alguns segundos ou entre em contato diretamente com nossa tatuadora pelos canais que compartilhei!", 'bot');
        }
    }

    // Evento para o botão de envio
    sendBtn.addEventListener('click', sendMessage);

    // Evento para a tecla 'Enter'
    userInput.addEventListener('keypress', (event) => {
        if (event.key === 'Enter') {
            sendMessage();
        }
    });

    // Mensagem de saudação inicial do bot
    addMessage("Olá! 👋 Sou o TattooBot, seu assistente virtual para dúvidas sobre tatuagem. Como posso ajudá-lo hoje?", 'bot');
});
