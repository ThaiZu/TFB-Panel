(() => {
    'use strict';
    const root = document.querySelector('[data-fb-assistant]');
    if (!root) return;

    const appRoot = root.dataset.root || '/panel';
    const toggle = root.querySelector('[data-fb-assistant-toggle]');
    const close = root.querySelector('[data-fb-assistant-close]');
    const panel = root.querySelector('[data-fb-assistant-panel]');
    const form = root.querySelector('[data-fb-assistant-form]');
    const input = root.querySelector('[data-fb-assistant-input]');
    const messages = root.querySelector('[data-fb-assistant-messages]');
    let pending = false;

    function searchingMessage() {
        // Prefer the current page locale over text captured in an older widget render.
        const language = String(document.documentElement.lang || 'en').toLowerCase().split(/[-_]/)[0];
        const messages = {
            pl: 'Szukam najlepszego miejsca w aplikacji…',
            en: 'Finding the right place in the app…',
            fr: 'Je cherche la bonne rubrique dans l’application…',
            nl: 'Ik zoek de juiste plek in de app…'
        };
        return messages[language] || messages.en;
    }


    function setOpen(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) setTimeout(() => input.focus(), 30);
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    }

    function appendMessage(text, type = 'bot', links = []) {
        const item = document.createElement('div');
        item.className = 'fb-assistant-message fb-assistant-message-' + type;
        item.innerHTML = '<p>' + escapeHtml(text) + '</p>';
        if (links.length) {
            const list = document.createElement('div');
            list.className = 'fb-assistant-links';
            links.forEach(link => {
                const url = String(link.url || '').startsWith('http') ? link.url : appRoot + link.url;
                const anchor = document.createElement('a');
                anchor.href = url;
                anchor.className = 'fb-assistant-link';
                anchor.innerHTML = '<strong>' + escapeHtml(link.label || url) + '</strong><small>' + escapeHtml((link.section || '') + (link.description ? ' · ' + link.description : '')) + '</small>';
                list.appendChild(anchor);
            });
            item.appendChild(list);
        }
        messages.appendChild(item);
        messages.scrollTop = messages.scrollHeight;
        return item;
    }

    async function ask(question) {
        pending = true;
        form.classList.add('is-loading');
        const loading = appendMessage(searchingMessage(), 'bot');
        try {
            const response = await fetch(appRoot + '/ajax/assistant/ask', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                credentials: 'same-origin',
                body: JSON.stringify({question})
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) throw new Error(payload.message || root.dataset.fetchError);
            const data = payload.data || {};
            loading.remove();
            appendMessage(data.answer || root.dataset.noAnswer, 'bot', data.links || []);
        } catch (error) {
            loading.remove();
            appendMessage(error.message || root.dataset.unavailable, 'bot');
        } finally {
            pending = false;
            form.classList.remove('is-loading');
        }
    }

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (pending) return;
        const question = input.value.trim();
        if (!question) return;
        appendMessage(question, 'user');
        input.value = '';
        ask(question);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
})();
