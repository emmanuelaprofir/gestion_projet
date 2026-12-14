const chatForm = document.getElementById('chat-form');
if (chatForm) {
    const projectId = Number(chatForm.dataset.projectId);
    const userId = Number(chatForm.dataset.userId);
    const csrfToken = chatForm.dataset.csrfToken;
    const chatBox = document.getElementById('messages');
    const chatInput = document.getElementById('chat-input');
    const chatStatus = document.getElementById('chat-status');
    const sendButton = document.getElementById('send-button');
    const apiUrl = new URL('chat_api.php', window.location.href);
    let lastMessageId = Math.max(0, ...[...chatBox.querySelectorAll('[data-message-id]')]
        .map(message => Number(message.dataset.messageId)));
    let isPolling = false;
    chatBox.scrollTop = chatBox.scrollHeight;
    function addMessage(message) {
        if (Number(message.id) <= lastMessageId) return;
        document.getElementById('empty-chat')?.remove();
        const nearBottom = chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight < 80;
        const article = document.createElement('article');
        article.className = 'chat-message' + (Number(message.id_utilisateur) === userId ? ' mine' : '');
        article.dataset.messageId = message.id;
        const header = document.createElement('header');
        const author = document.createElement('strong');
        author.textContent = `${message.prenom} ${message.nom}`;
        const time = document.createElement('time');
        const date = new Date(String(message.date).replace(' ', 'T'));
        time.textContent = date.toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
        const content = document.createElement('p');
        content.textContent = message.contenu;
        header.append(author, time);
        article.append(header, content);
        chatBox.appendChild(article);
        lastMessageId = Number(message.id);
        if (nearBottom) chatBox.scrollTop = chatBox.scrollHeight;
    }
    async function pollMessages() {
        if (isPolling) return;
        isPolling = true;
        try {
            const url = new URL(apiUrl);
            url.searchParams.set('projet', projectId);
            url.searchParams.set('apres', lastMessageId);
            const response = await fetch(url, { cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Chat indisponible.');
            result.messages.forEach(addMessage);
            chatStatus.textContent = '';
        } catch (error) {
            chatStatus.textContent = error.message;
        } finally {
            isPolling = false;
        }
    }
    chatForm.addEventListener('submit', async event => {
        event.preventDefault();
        const content = chatInput.value.trim();
        if (!content) return;

        sendButton.disabled = true;
        chatStatus.textContent = '';
        try {
            const response = await fetch(apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ projet: projectId, contenu: content })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Envoi impossible.');

            chatInput.value = '';
            await pollMessages();
        } catch (error) {
            chatStatus.textContent = error.message;
        } finally {
            sendButton.disabled = false;
            chatInput.focus();
        }
    });
    window.setInterval(pollMessages, 2500);
}