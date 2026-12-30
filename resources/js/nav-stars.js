// Quick access stars. The kit flips the star's look the moment it is clicked; which pages are
// kept is the server's answer (the session), so every copy of the menu and the next page load
// agree. Once the server confirms, the menu is drawn again from the updated model, with the
// sections the person had opened left as they were.

const readHandOpened = (root) => {
    const state = { modules: new Set(), sections: new Set(), quick: false };
    const menu = root.querySelector('[data-zad-nav-slot="z-nav-static"]');

    if (!menu) {
        return state;
    }

    state.quick = menu.querySelector('.z-nav-quick-header')?.getAttribute('aria-expanded') === 'true';

    menu.querySelectorAll('.z-nav-accordion > .z-nav-module.is-open').forEach((module) => {
        const label = module.querySelector('.z-nav-module-title .z-nav-label')?.textContent.trim();
        const sectionPrefix = label ? `${label}|` : '';

        if (label) {
            state.modules.add(label);
        }

        module.querySelectorAll('.z-nav-section > .z-nav-heading-toggle[aria-expanded="true"]').forEach((toggle) => {
            state.sections.add(sectionPrefix + toggle.querySelector('.z-nav-heading-text')?.textContent.trim());
        });
    });

    return state;
};

const markStarred = (model, href, on) => model.modules.map((module) => {
    const mark = (page) => (page.href === href ? { ...page, fav: on } : page);
    const loose = module.loose.map(mark);
    const sections = module.sections.map((section) => ({ ...section, items: section.items.map(mark) }));

    return { ...module, loose, sections };
});

// The starred pages as the sidebar orders them, so Quick access keeps the menu's own sequence.
const starredPages = (model) => model.modules.flatMap((module) => [
    ...module.loose,
    ...module.sections.flatMap((section) => section.items),
]).filter((page) => page.fav);

export const withStarredPage = (model, href, on, handOpened) => {
    const modules = markStarred(model, href, on).map((module) => ({
        ...module,
        open: module.open || handOpened.modules.has(module.label) || [...module.loose, ...module.sections.flatMap((section) => section.items)].some((page) => page.href === href),
        sections: module.sections.map((section) => ({
            ...section,
            open: section.open || handOpened.sections.has(`${module.label}|${section.label}`),
        })),
    }));
    const items = starredPages({ modules }).map((page) => ({ label: page.label, icon: page.icon, href: page.href, fav: true, active: page.active }));

    return {
        ...model,
        modules,
        quick: {
            ...model.quick,
            // A page just starred is shown where it landed.
            open: handOpened.quick || on,
            items,
        },
    };
};

// The kit draws the Quick access row as a folding header but never wires its click. Every copy of
// the menu (sidebar, drawer, sheet) folds together, so a redraw finds the same state in each.
export const mountQuickAccess = (root) => {
    root.addEventListener('click', (event) => {
        const clicked = event.target.closest('.z-nav-quick-header');

        if (!clicked) {
            return;
        }

        const open = clicked.getAttribute('aria-expanded') !== 'true';

        root.querySelectorAll('.z-nav-quick-header').forEach((header) => {
            header.setAttribute('aria-expanded', String(open));
            header.nextElementSibling?.classList.toggle('is-open', open);
        });
    });
};

export const mountNavStars = (root, starUrl, currentModel, redraw) => {
    // Runs after the kit's own click handler on the same root, which has already toggled the star.
    root.addEventListener('click', (event) => {
        const star = event.target.closest('.z-nav-star');

        if (!star) {
            return;
        }

        const href = star.closest('.z-nav-row')?.querySelector('a.z-nav-link')?.getAttribute('href');
        const on = star.classList.contains('is-on');

        if (!href) {
            return;
        }

        const handOpened = readHandOpened(root);

        fetch(starUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
            },
            body: JSON.stringify({ href, on }),
        })
            .then((response) => (response.ok ? response : response.json().then((body) => Promise.reject(body))))
            .then(() => redraw(withStarredPage(currentModel(), href, on, handOpened)))
            .catch((body) => {
                // Refused: the menu goes back to what the server knows.
                redraw(currentModel());
                root.ZadUI?.toast(body?.errors?.href?.[0] ?? body?.message ?? 'تعذر حفظ الوصول السريع', { summary: 'خطأ', severity: 'danger' });
            });
    });
};
