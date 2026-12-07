// Application entry: Alpine for page behaviour, ZadUI (loaded statically in
// the layout) owns the shell, kit and charts.

import './bootstrap';
import '../css/app.css';

import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';

Alpine.plugin(persist);

// Close any open Zad dialog whose close trigger was clicked, or when the mask
// itself is clicked. Delegated, so it survives every Blade re-render.
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-zad-dialog-close]');

    if (trigger) {
        trigger.closest('.z-dialog-mask')?.classList.remove('is-open');
        return;
    }

    if (event.target.classList?.contains('z-dialog-mask')) {
        event.target.classList.remove('is-open');
    }
});

// [data-zad-dialog-open="id"] opens the named dialog.
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-zad-dialog-open]');

    if (opener) {
        document.getElementById(opener.dataset.zadDialogOpen)?.classList.add('is-open');
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.z-dialog-mask.is-open').forEach((mask) => mask.classList.remove('is-open'));
    }
});

// Closing a topbar tab also drops it from the server-side tab list.
document.addEventListener('click', (event) => {
    const close = event.target.closest('[data-zad-tab-close]');

    if (close && close.dataset.tabKey) {
        fetch(`/tabs/${close.dataset.tabKey}/close`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
            },
        }).catch(() => {});
    }
});

// Flash messages become Zad toasts instead of page-top banners.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash]').forEach((element) => {
        const ui = document.querySelector('.zad')?.ZadUI;
        const message = element.dataset.flash || element.textContent.trim();

        if (ui && message) {
            ui.toast(message, {
                summary: element.dataset.flashSummary,
                severity: element.dataset.flashSeverity || 'info',
            });
        }
    });
});

window.Alpine = Alpine;
Alpine.start();
