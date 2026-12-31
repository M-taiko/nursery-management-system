<dialog class="app-viewer" data-viewer aria-label="{{ __('photos.viewer') }}">
    <button type="button" class="app-viewer-button app-viewer-close" data-viewer-close aria-label="{{ __('photos.close') }}"><i class="pi pi-times"></i></button>
    <button type="button" class="app-viewer-button app-viewer-previous" data-viewer-step="-1" aria-label="{{ __('photos.previous') }}"><i class="pi pi-chevron-right"></i></button>
    <figure>
        <img alt="" data-viewer-image>
        <figcaption data-viewer-caption></figcaption>
    </figure>
    <button type="button" class="app-viewer-button app-viewer-next" data-viewer-step="1" aria-label="{{ __('photos.next') }}"><i class="pi pi-chevron-left"></i></button>
</dialog>
