// On a narrow screen a list table is read as cards (see "Lists on a narrow screen" in app.css).
// Each cell needs its column's name for that, and the headings are already on the page, so they are copied
// from there instead of being repeated in every Blade view.

const isBlank = (cell) => cell.textContent.trim() === ''
    && !cell.querySelector('img, svg, i, input, select, textarea, button, a');

const labelCells = (row, headings) => {
    const cells = [...row.cells];

    // A total or an empty-list message spans columns, so no single heading names it.
    if (cells.some((cell) => cell.colSpan > 1)) {
        row.classList.add('is-summary');
        return;
    }

    cells.forEach((cell, index) => {
        if (isBlank(cell)) {
            cell.classList.add('is-blank');
        } else if (headings[index]) {
            cell.dataset.label = headings[index];
        }
    });
};

const placeOf = (table) => table.closest('.z-table-wrap') ?? table.parentElement;

const phone = window.matchMedia('(max-width: 767.98px)');
const tablet = window.matchMedia('(max-width: 1199.98px)');

// A phone always gets cards; a tablet only for a table wider than its place on the page.
const fitTable = (table) => {
    table.classList.remove('is-stacked');

    const wrap = placeOf(table);
    const stacked = phone.matches || (tablet.matches && wrap.scrollWidth > wrap.clientWidth + 1);

    table.classList.toggle('is-stacked', stacked);
};

const tablesIn = (wrap) => wrap.querySelectorAll('table.is-stackable');

// The room a table has changes with the screen, and with the sidebar as it slides open or shut.
// Only a change of width matters: turning rows into cards changes the height by itself.
const widths = new WeakMap();
const room = new ResizeObserver((entries) => entries.forEach(({ target, contentRect }) => {
    if (widths.get(target) !== contentRect.width) {
        widths.set(target, contentRect.width);
        tablesIn(target).forEach(fitTable);
    }
}));

// Text is wider or narrower once the web font arrives.
document.fonts?.ready.then(() => tablesIn(document).forEach(fitTable));

export const stackTables = (scope) => {
    scope.querySelectorAll('table.z-table').forEach((table) => {
        if (!table.tHead) {
            table.querySelectorAll('td').forEach((cell) => cell.classList.toggle('is-blank', isBlank(cell)));
            table.classList.add('is-plain-list');
            return;
        }

        const headingRows = table.tHead.rows;

        if (headingRows.length !== 1 || [...headingRows[0].cells].some((cell) => cell.colSpan > 1)) {
            return;
        }

        const headings = [...headingRows[0].cells].map((cell) => cell.textContent.trim());

        [...table.tBodies, table.tFoot].filter(Boolean).forEach((group) => {
            [...group.rows].forEach((row) => labelCells(row, headings));
        });
        table.classList.add('is-stackable');
        fitTable(table);
        room.observe(placeOf(table));
    });
};
