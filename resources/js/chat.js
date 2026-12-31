const POLL_EVERY = 8000;

const mountChat = (chat) => {
    const log = chat.querySelector('[data-chat-log]');
    const form = chat.querySelector('[data-chat-form]');

    log.scrollTop = log.scrollHeight;

    if (!form) return;

    const field = form.querySelector('textarea');
    const button = form.querySelector('button');
    const lastId = () => [...log.querySelectorAll('[data-message-id]')].at(-1)?.dataset.messageId ?? 0;

    const add = (html) => {
        const template = document.createElement('template');
        template.innerHTML = html;

        const fresh = [...template.content.querySelectorAll('[data-message-id]')]
            .filter((message) => !log.querySelector(`[data-message-id="${message.dataset.messageId}"]`));

        if (fresh.length === 0) return;

        const wasAtEnd = log.scrollHeight - log.scrollTop - log.clientHeight < 80;
        log.querySelector('[data-chat-empty]')?.remove();
        log.append(...fresh);

        if (wasAtEnd || fresh.at(-1).classList.contains('is-mine')) log.scrollTop = log.scrollHeight;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (field.value.trim() === '' || button.disabled) return;

        button.disabled = true;

        try {
            const { data } = await window.axios.post(form.action, { body: field.value, after: lastId() }, { headers: { Accept: 'application/json' } });
            field.value = '';
            grow();
            add(data.html);
        } catch (error) {
            document.querySelector('.zad')?.ZadUI?.toast(
                error.response?.data?.errors?.body?.[0] ?? chat.dataset.chatError,
                { severity: 'danger' },
            );
        } finally {
            button.disabled = false;
            field.focus();
        }
    });

    const grow = () => {
        field.style.height = 'auto';
        field.style.height = `${Math.min(field.scrollHeight + 2, 140)}px`;
    };

    field.addEventListener('input', grow);
    grow();

    field.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && window.matchMedia('(pointer: fine)').matches) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    const poll = async () => {
        if (document.hidden) return;

        try {
            const { data } = await window.axios.get(chat.dataset.chatUrl, { params: { after: lastId() }, headers: { Accept: 'application/json' } });
            add(data.html);
        } catch {
        }
    };

    setInterval(poll, POLL_EVERY);
    document.addEventListener('visibilitychange', poll);
};

document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-chat]').forEach(mountChat));
