// Application entry: Alpine for page behaviour, ZadUI (loaded statically in
// the layout) owns the shell, kit and charts.

import './bootstrap';
import '../css/app.css';

import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';

Alpine.plugin(persist);

// Zad dialogs. The kit styles them; opening, closing, focus and the Tab loop live here.
// Delegated, so it survives every Blade re-render.
const DIALOG_FOCUSABLE = [
    'a[href]',
    'button:not([disabled])',
    'input:not([type=hidden]):not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

const dialogOpeners = new WeakMap();

const closeDialog = (mask) => {
    if (!mask || !mask.classList.contains('is-open')) return;
    mask.classList.remove('is-open');
    dialogOpeners.get(mask)?.focus();
};

const openDialog = (opener) => {
    const mask = document.getElementById(opener.dataset.zadDialogOpen);

    if (!mask) return;
    mask.classList.add('is-open');
    dialogOpeners.set(mask, opener);

    // Focus lands in the dialog once it is displayed, and returns to its trigger on close.
    setTimeout(() => {
        const box = mask.querySelector('.z-dialog');
        const first = mask.querySelector('[autofocus]')
            || mask.querySelector('input:not([type=hidden]), select, textarea')
            || mask.querySelector(DIALOG_FOCUSABLE);

        if (first) {
            first.focus();
        } else if (box) {
            box.setAttribute('tabindex', '-1');
            box.focus();
        }
    }, 30);
};

document.addEventListener('click', (event) => {
    const closer = event.target.closest('[data-zad-dialog-close]');

    if (closer) {
        closeDialog(closer.closest('.z-dialog-mask'));
        return;
    }

    if (event.target.classList?.contains('z-dialog-mask')) {
        closeDialog(event.target);
        return;
    }

    // [data-zad-dialog-open="id"] opens the named dialog.
    const opener = event.target.closest('[data-zad-dialog-open]');

    if (opener) openDialog(opener);
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.z-dialog-mask.is-open').forEach(closeDialog);
        return;
    }

    // Tab and Shift+Tab stay inside an open dialog.
    if (event.key !== 'Tab') return;
    const mask = event.target.closest?.('.z-dialog-mask.is-open');

    if (!mask) return;
    const items = [...mask.querySelectorAll(DIALOG_FOCUSABLE)].filter((element) => element.offsetParent !== null);
    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

// Icon-only controls carry a Zad tooltip; screen readers need the same text
// as the accessible name, and newly rendered rows get it too.
const nameTooltipControls = (scope) => {
    scope.querySelectorAll('[data-zad-tooltip]:not([aria-label]):not([title])').forEach((element) => {
        element.setAttribute('aria-label', element.dataset.zadTooltip);
    });
};

nameTooltipControls(document);

document.addEventListener('DOMContentLoaded', () => nameTooltipControls(document));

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

// Teacher pickers: choosing a classroom in the form reloads the page with that classroom's children.
document.addEventListener('change', (event) => {
    const picker = event.target.closest('[data-classroom-picker]');
    const filterForm = document.querySelector('[data-children-filter]');

    if (!picker || !filterForm) return;
    filterForm.querySelector('[name=classroom_id]').value = picker.value;
    filterForm.requestSubmit();
});

// File pickers show what was chosen next to the button.
document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-file-input]');

    if (!input) return;
    const files = [...input.files];
    const output = input.closest('.app-file')?.querySelector('[data-file-name]');

    if (!output) return;
    output.textContent = files.length > 0
        ? files.map((file) => file.name).join('، ')
        : (input.multiple ? 'لم تُختر ملفات' : 'لم يُختر ملف');
});

// Flash messages become Zad toasts instead of page-top banners.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash]').forEach((element) => {
        const ui = document.querySelector('.zad')?.ZadUI;
        const message = element.dataset.flash || element.textContent.trim();

        // A "تم" title above a message that already opens with "تم …" says it twice.
        const summary = element.dataset.flashSummary;
        const title = message.startsWith(summary + ' ') ? undefined : summary;

        if (ui && message) {
            ui.toast(message, {
                summary: title,
                severity: element.dataset.flashSeverity || 'info',
            });
        }
    });
});

window.Alpine = Alpine;
Alpine.start();
