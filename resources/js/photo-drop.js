document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-drop-input]');

    if (!input) return;

    const previews = input.closest('[data-drop]').querySelector('[data-drop-previews]');

    previews.querySelectorAll('img, video').forEach((media) => URL.revokeObjectURL(media.src));
    previews.replaceChildren(...[...input.files].map((file) => {
        const media = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');

        media.src = URL.createObjectURL(file);
        media.title = file.name;

        return media;
    }));
});

const markDrop = (event, over) => event.target.closest?.('[data-drop-input]')?.parentElement.classList.toggle('is-over', over);

document.addEventListener('dragenter', (event) => markDrop(event, true));
document.addEventListener('dragleave', (event) => markDrop(event, false));
document.addEventListener('drop', (event) => markDrop(event, false));
