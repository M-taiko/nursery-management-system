// Application entry: Alpine for page behaviour, ZadUI (loaded statically in
// the layout) owns the shell, kit, dialogs and charts.

import './bootstrap';
import '../css/app.css';

import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';
import { mountNavStars, mountQuickAccess } from './nav-stars';
import { stackTables } from './responsive-tables';
import './invoice-share';
import './guardian-credentials';
import './notifications';
import './chat';
import './likes';
import './photo-viewer';
import './photo-drop';
import './app-shell';

Alpine.plugin(persist);

// The layout hands over the shell once the kit is mounted: the star beside each sidebar page
// Delegated, so it survives every Blade re-render.
window.mountAppShell = (root, { navModel, starUrl }) => {
    let model = navModel;
    const redraw = (next) => {
        model = next;
        ZadRender.nav(root, model);
    };

    mountNavStars(root, starUrl, () => model, redraw);
    mountQuickAccess(root);
};

// Icon-only controls carry a Zad tooltip; screen readers need the same text
// as the accessible name, and newly rendered rows get it too.
const nameTooltipControls = (scope) => {
    scope.querySelectorAll('[data-zad-tooltip]:not([aria-label]):not([title])').forEach((element) => {
        element.setAttribute('aria-label', element.dataset.zadTooltip);
    });
};

stackTables(document);
nameTooltipControls(document);

document.addEventListener('DOMContentLoaded', () => nameTooltipControls(document));

// A dialog's mask must be a direct child of the root: inside a sticky, animated or scrolling
// part of the page it is held under the menu and the top bar. Blade renders each dialog beside
// its trigger, so on load every mask is moved up to the root.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('.zad');

    document.querySelectorAll('.z-dialog-mask').forEach((mask) => {
        if (mask.parentElement !== root) {
            root.append(mask);
        }
    });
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

// Pickup people on the new-child form: a row is cloned from the template and numbered after the
// last row already on the page. Rows the user removed leave gaps, and the server keys each row
// by that number, so the typed form comes back unchanged after a failed submit.
const nextPickupIndex = (card) => {
    const indices = [...card.querySelectorAll('.app-pickup-fields')]
        .map((row) => Number(row.querySelector('[name]').getAttribute('name').match(/\[(\d+)\]/)?.[1]));

    return (indices.length > 0 ? Math.max(...indices) : -1) + 1;
};

const addPickupRow = (card) => {
    const template = card.querySelector('[data-pickup-template]');
    const row = template.content.firstElementChild.cloneNode(true);

    row.querySelectorAll('[name], [id], [for]').forEach((element) => {
        ['name', 'id', 'for'].forEach((attribute) => {
            const value = element.getAttribute(attribute);

            if (value?.includes('__INDEX__')) {
                element.setAttribute(attribute, value.replaceAll('__INDEX__', nextPickupIndex(card)));
            }
        });
    });

    card.insertBefore(row, template);
    row.querySelector('input')?.focus();
};

document.addEventListener('click', (event) => {
    const adder = event.target.closest('[data-pickup-add]');

    if (adder) {
        addPickupRow(adder.closest('[data-pickup-rows]'));
        return;
    }

    const remover = event.target.closest('[data-pickup-remove]');

    if (!remover) return;

    const card = remover.closest('[data-pickup-rows]');
    remover.closest('.app-pickup-fields').remove();

    // Keyboard users lose their place once the last row is gone; hand focus to the way back in.
    if (!card.querySelector('.app-pickup-fields')) {
        card.querySelector('[data-pickup-add]').focus();
    }
});

// A second click while a form is being saved must not save it twice. Forms handled by their own
// script (chat, likes) cancel the event first and are left alone.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (event.defaultPrevented || form.method === 'get') return;

    if (form.dataset.saving) {
        event.preventDefault();
        return;
    }

    form.dataset.saving = '1';
});

// Coming back with the browser's Back button finds the form ready again.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-saving]').forEach((form) => delete form.dataset.saving);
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
