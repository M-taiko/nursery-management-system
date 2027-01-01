const KEY = 'opened-notifications';

const opened = () => JSON.parse(sessionStorage.getItem(KEY) ?? '[]');

const clearMarks = () => {
    const ids = new Set(opened());
    const cleared = new Set();

    document.querySelectorAll('[data-notification]').forEach((element) => {
        if (!ids.has(element.dataset.notification)) return;

        element.classList.remove('app-row-unread');
        element.querySelectorAll('[data-unread-mark]').forEach((mark) => {
            mark.remove();
            cleared.add(element.dataset.notification);
        });
    });

    const count = document.querySelector('.z-bell-badge > span');

    // "99+" stays as it is: taking a few away still leaves more than can be shown.
    if (!count || cleared.size === 0 || Number.isNaN(Number(count.textContent))) return;

    const left = Number(count.textContent) - cleared.size;

    if (left > 0) count.textContent = left;
    else count.parentElement.remove();
};

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-notification]');

    if (link) {
        sessionStorage.setItem(KEY, JSON.stringify([...new Set([...opened(), link.dataset.notification])].slice(-100)));
    }
});

window.addEventListener('pageshow', clearMarks);
