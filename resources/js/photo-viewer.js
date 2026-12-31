const mountViewer = (viewer) => {
    const image = viewer.querySelector('[data-viewer-image]');
    const caption = viewer.querySelector('[data-viewer-caption]');
    const steps = [...viewer.querySelectorAll('[data-viewer-step]')];
    let photos = [];
    let index = 0;

    const show = (next) => {
        index = (next + photos.length) % photos.length;
        image.src = photos[index].href;
        image.alt = photos[index].dataset.caption;
        caption.textContent = photos[index].dataset.caption;
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-photo]');

        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;

        event.preventDefault();
        photos = [...link.closest('[data-gallery]').querySelectorAll('[data-photo]')];
        steps.forEach((step) => { step.hidden = photos.length < 2; });
        show(photos.indexOf(link));
        viewer.showModal();
    });

    steps.forEach((step) => step.addEventListener('click', () => show(index + Number(step.dataset.viewerStep))));
    viewer.querySelector('[data-viewer-close]').addEventListener('click', () => viewer.close());

    viewer.addEventListener('click', (event) => {
        if (event.target === viewer || event.target.tagName === 'FIGURE') viewer.close();
    });

    viewer.addEventListener('keydown', (event) => {
        const direction = document.documentElement.dir === 'rtl' ? -1 : 1;

        if (photos.length > 1 && event.key === 'ArrowRight') show(index + direction);
        if (photos.length > 1 && event.key === 'ArrowLeft') show(index - direction);
    });
};

document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-viewer]').forEach(mountViewer));
