document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-like-form]');

    if (!form) return;
    event.preventDefault();

    const button = form.querySelector('button');

    if (button.disabled) return;
    button.disabled = true;

    try {
        const { data } = await window.axios.post(form.action, {}, { headers: { Accept: 'application/json' } });

        button.setAttribute('aria-pressed', String(data.liked));
        button.querySelector('i').className = `pi ${data.liked ? 'pi-thumbs-up-fill' : 'pi-thumbs-up'}`;
        button.querySelector('[data-like-count]').textContent = data.count;
    } catch {
        document.querySelector('.zad')?.ZadUI?.toast(form.dataset.likeError, { severity: 'danger' });
    } finally {
        button.disabled = false;
    }
});
